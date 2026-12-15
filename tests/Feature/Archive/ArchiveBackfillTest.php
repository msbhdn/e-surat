<?php

use App\Actions\Archive\RegisterArchiveRecordAction;
use App\Models\ArchiveRecord;
use App\Models\Letter;
use App\Models\LetterActivity;
use App\Models\RefKdKlasifikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $attributes
 */
function legacyArchiveLetter(User $creator, array $attributes = []): Letter
{
    return Letter::create(array_merge([
        'letter_id' => (string) Str::ulid(),
        'sender' => 'Dinas Arsip Daerah',
        'number' => '001/ARS/2026',
        'date' => '2026-01-05',
        'receipt_date' => '2026-01-06',
        'subject' => 'Surat Legacy',
        'category' => '1',
        'security_classification' => 'B',
        'received_via' => 'physical',
        'agenda' => '12/005/2026',
        'type' => 'in',
        'status' => 'close',
        'created_by' => $creator->id,
    ], $attributes));
}

it('backfills closed letters of both directions and ignores open letters', function () {
    $creator = User::factory()->create();
    $incoming = legacyArchiveLetter($creator, ['agenda' => '12/005/2026']);
    $outgoing = legacyArchiveLetter($creator, ['agenda' => '4/007/2026', 'type' => 'out']);
    $open = legacyArchiveLetter($creator, ['agenda' => '12/008/2026', 'status' => 'open']);

    $this->artisan('archive:backfill')->assertSuccessful();

    expect(ArchiveRecord::query()->where('letter_id', $incoming->id)->count())->toBe(1)
        ->and(ArchiveRecord::query()->where('letter_id', $outgoing->id)->count())->toBe(1)
        ->and(ArchiveRecord::query()->where('letter_id', $open->id)->count())->toBe(0);
});

it('is idempotent when the backfill runs twice', function () {
    $creator = User::factory()->create();
    $letter = legacyArchiveLetter($creator);

    $this->artisan('archive:backfill')->assertSuccessful();
    $this->artisan('archive:backfill')->assertSuccessful();

    expect(ArchiveRecord::query()->where('letter_id', $letter->id)->count())->toBe(1);
});

it('creates a record with null classification and retention for an invalid agenda', function () {
    $creator = User::factory()->create();
    $letter = legacyArchiveLetter($creator, ['agenda' => 'tanpa-kode']);

    $this->artisan('archive:backfill')->assertSuccessful();

    $record = ArchiveRecord::query()->where('letter_id', $letter->id)->sole();

    expect($record->classification_code)->toBeNull()
        ->and($record->classification_name)->toBeNull()
        ->and($record->retention_years)->toBeNull()
        ->and($record->retention_until)->toBeNull()
        ->and($record->closed_at)->toBeNull()
        ->and($record->closed_by)->toBeNull()
        ->and(LetterActivity::query()->count())->toBe(0);
});

it('reports a dry run without writing records', function () {
    $creator = User::factory()->create();
    legacyArchiveLetter($creator, ['agenda' => '12/005/2026']);
    legacyArchiveLetter($creator, ['agenda' => 'tanpa-kode']);

    $this->artisan('archive:backfill', ['--dry-run' => true])
        ->expectsOutputToContain('Kandidat: 2')
        ->expectsOutputToContain('Klasifikasi tidak ditemukan/tidak valid: 2')
        ->expectsOutputToContain('Akan dibuat: 2')
        ->assertSuccessful();

    expect(ArchiveRecord::query()->count())->toBe(0);
});

it('snapshots classification retention and close metadata when registering', function () {
    $actor = User::factory()->create();
    RefKdKlasifikasi::create([
        'kode' => '005',
        'nama' => 'Perencanaan',
        'is_active' => true,
        'retention_years' => 5,
        'retention_action' => 'destroy',
    ]);

    $letter = legacyArchiveLetter($actor, ['agenda' => '12/005/2026']);
    $closedAt = Carbon::parse('2026-03-01 10:00:00');

    $record = app(RegisterArchiveRecordAction::class)->handle($letter, $actor, $closedAt);

    expect($record->classification_code)->toBe('005')
        ->and($record->classification_name)->toBe('Perencanaan')
        ->and($record->retention_years)->toBe(5)
        ->and($record->retention_action)->toBe('destroy')
        ->and($record->retention_until->toDateString())->toBe('2031-03-01')
        ->and($record->closed_at->equalTo($closedAt))->toBeTrue()
        ->and($record->closed_by)->toBe($actor->id);
});
