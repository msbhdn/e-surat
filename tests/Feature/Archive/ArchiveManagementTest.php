<?php

use App\Actions\Archive\RegisterArchiveRecordAction;
use App\Models\ArchiveLoan;
use App\Models\ArchiveRecord;
use App\Models\Letter;
use App\Models\LetterActivity;
use App\Models\StorageBox;
use App\Models\StorageLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

function archiveManageUserWith(string ...$permissions): User
{
    $user = User::factory()->create(['is_active' => true]);

    foreach ($permissions as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission));
    }

    return $user;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function archiveManageLetter(User $creator, array $attributes = []): Letter
{
    return Letter::create(array_merge([
        'letter_id' => (string) Str::ulid(),
        'sender' => 'Dinas Arsip',
        'number' => '001/ARS/2026',
        'date' => '2025-01-05',
        'receipt_date' => '2025-01-06',
        'subject' => 'Surat Arsip',
        'category' => '1',
        'security_classification' => 'B',
        'received_via' => 'physical',
        'agenda' => '12/005/2026',
        'type' => 'in',
        'status' => 'close',
        'created_by' => $creator->id,
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function archiveManageRecord(Letter $letter, array $attributes = []): ArchiveRecord
{
    $record = app(RegisterArchiveRecordAction::class)->handle($letter, null, null);

    if ($attributes !== []) {
        $record->update($attributes);
    }

    return $record->refresh();
}

function archiveManageLoan(ArchiveRecord $record, User $borrower, array $attributes = []): ArchiveLoan
{
    return ArchiveLoan::create(array_merge([
        'archive_record_id' => $record->id,
        'borrower_id' => $borrower->id,
        'borrowed_at' => now(),
        'due_at' => now()->addDays(3)->toDateString(),
    ], $attributes));
}

it('moves archive storage to a box and writes an audit row', function () {
    $actor = archiveManageUserWith('arsip.edit');
    $location = StorageLocation::create(['name' => 'Ruang Arsip Lantai 2']);
    $box = StorageBox::create(['storage_location_id' => $location->id, 'code' => 'BOX-07']);
    $record = archiveManageRecord(archiveManageLetter(User::factory()->create()));

    $this->actingAs($actor)
        ->patch(route('arsip.metadata.update', $record->letter->letter_id), [
            'storage_box_id' => $box->id,
            'disposed_at' => now()->toDateTimeString(),
        ])
        ->assertRedirect();

    $record->refresh();

    expect($record->storage_box_id)->toBe($box->id)
        ->and($record->disposed_at)->toBeNull();

    $activity = LetterActivity::query()
        ->where('letter_id', $record->letter_id)
        ->where('action', 'archive_storage_moved')
        ->sole();

    expect($activity->user_id)->toBe($actor->id)
        ->and($activity->changes['new']['box'])->toBe('BOX-07')
        ->and($activity->changes['new']['location'])->toBe('Ruang Arsip Lantai 2')
        ->and($activity->changes['old']['box'])->toBeNull();
});

it('issues one active loan and rejects duplicate, inactive, and past-due requests', function () {
    $actor = archiveManageUserWith('arsip.store');
    $borrower = User::factory()->create(['is_active' => true]);
    $inactive = User::factory()->create(['is_active' => false]);
    $record = archiveManageRecord(archiveManageLetter(User::factory()->create()));

    $payload = [
        'borrower_id' => $borrower->id,
        'due_at' => now()->addDays(2)->toDateString(),
        'purpose' => 'Pemeriksaan audit',
    ];

    $this->actingAs($actor)
        ->post(route('arsip.loan.store', $record->letter->letter_id), $payload)
        ->assertRedirect();

    $loan = ArchiveLoan::query()->sole();

    expect($loan->archive_record_id)->toBe($record->id)
        ->and($loan->borrower_id)->toBe($borrower->id)
        ->and($loan->issued_by_user_id)->toBe($actor->id)
        ->and($loan->returned_at)->toBeNull()
        ->and($record->fresh()->lifecycleStatus())->toBe('loaned');

    $activity = LetterActivity::query()->where('action', 'archive_loan_issued')->sole();
    expect($activity->user_id)->toBe($actor->id);

    $this->actingAs($actor)
        ->post(route('arsip.loan.store', $record->letter->letter_id), $payload)
        ->assertSessionHasErrors('archive');

    $this->actingAs($actor)
        ->post(route('arsip.loan.store', $record->letter->letter_id), [
            ...$payload,
            'borrower_id' => $inactive->id,
        ])
        ->assertSessionHasErrors('borrower_id');

    $this->actingAs($actor)
        ->post(route('arsip.loan.store', $record->letter->letter_id), [
            ...$payload,
            'due_at' => now()->subDay()->toDateString(),
        ])
        ->assertSessionHasErrors('due_at');

    expect(ArchiveLoan::query()->count())->toBe(1);
});

it('derives overdue and returns the loan', function () {
    $actor = archiveManageUserWith('arsip.store', 'arsip.update');
    $borrower = User::factory()->create(['is_active' => true]);
    $record = archiveManageRecord(archiveManageLetter(User::factory()->create()));

    $this->actingAs($actor)
        ->post(route('arsip.loan.store', $record->letter->letter_id), [
            'borrower_id' => $borrower->id,
            'due_at' => now()->addDay()->toDateString(),
        ])
        ->assertRedirect();

    $loan = ArchiveLoan::query()->sole();

    $this->travel(3)->days();

    expect($record->fresh()->lifecycleStatus())->toBe('overdue');

    $this->actingAs($actor)
        ->patch(route('arsip.loan.return', [$record->letter->letter_id, $loan->id]))
        ->assertRedirect();

    $loan->refresh();

    expect($loan->returned_at)->not->toBeNull()
        ->and($loan->returned_by_user_id)->toBe($actor->id)
        ->and($record->fresh()->lifecycleStatus())->toBe('active')
        ->and(LetterActivity::query()->where('action', 'archive_loan_returned')->count())->toBe(1);

    $this->actingAs($actor)
        ->patch(route('arsip.loan.return', [$record->letter->letter_id, $loan->id]))
        ->assertSessionHasErrors('archive');
});

it('does not return a loan belonging to another record', function () {
    $actor = archiveManageUserWith('arsip.update');
    $borrower = User::factory()->create(['is_active' => true]);
    $record = archiveManageRecord(archiveManageLetter(User::factory()->create()));
    $other = archiveManageRecord(archiveManageLetter(User::factory()->create()));
    $foreignLoan = archiveManageLoan($other, $borrower);

    $this->actingAs($actor)
        ->patch(route('arsip.loan.return', [$record->letter->letter_id, $foreignLoan->id]))
        ->assertNotFound();

    expect($foreignLoan->fresh()->returned_at)->toBeNull();
});

it('blocks disposal until retention and loan rules allow it', function () {
    $actor = archiveManageUserWith('arsip.delete', 'arsip.edit', 'arsip.index', 'arsip.show');
    $borrower = User::factory()->create(['is_active' => true]);
    $record = archiveManageRecord(archiveManageLetter(User::factory()->create()), [
        'retention_action' => 'permanent',
        'retention_until' => now()->subYear()->toDateString(),
    ]);

    $this->actingAs($actor)
        ->post(route('arsip.dispose', $record->letter->letter_id), [])
        ->assertSessionHasErrors('note');

    $this->actingAs($actor)
        ->post(route('arsip.dispose', $record->letter->letter_id), ['note' => 'Musnah'])
        ->assertSessionHasErrors('archive');

    $record->update(['retention_action' => 'destroy', 'retention_until' => null]);

    $this->actingAs($actor)
        ->post(route('arsip.dispose', $record->letter->letter_id), ['note' => 'Musnah'])
        ->assertSessionHasErrors('archive');

    $record->update(['retention_until' => now()->addYear()->toDateString()]);

    $this->actingAs($actor)
        ->post(route('arsip.dispose', $record->letter->letter_id), ['note' => 'Musnah'])
        ->assertSessionHasErrors('archive');

    $record->update(['retention_until' => now()->subDay()->toDateString()]);
    $loan = archiveManageLoan($record, $borrower);

    $this->actingAs($actor)
        ->post(route('arsip.dispose', $record->letter->letter_id), ['note' => 'Musnah'])
        ->assertSessionHasErrors('archive');

    $loan->update(['returned_at' => now(), 'returned_by_user_id' => $actor->id]);

    $this->actingAs($actor)
        ->post(route('arsip.dispose', $record->letter->letter_id), ['note' => 'Musnah sesuai jadwal retensi.'])
        ->assertRedirect();

    $record->refresh();

    expect($record->disposed_at)->not->toBeNull()
        ->and($record->disposed_by)->toBe($actor->id)
        ->and($record->disposal_note)->toBe('Musnah sesuai jadwal retensi.')
        ->and($record->lifecycleStatus())->toBe('disposed')
        ->and(LetterActivity::query()->where('action', 'archive_disposed')->count())->toBe(1);

    $this->actingAs($actor)
        ->post(route('arsip.dispose', $record->letter->letter_id), ['note' => 'Ulangi'])
        ->assertSessionHasErrors('archive');

    $location = StorageLocation::create(['name' => 'Ruang Kunci']);
    $box = StorageBox::create(['storage_location_id' => $location->id, 'code' => 'BOX-99']);

    $this->actingAs($actor)
        ->patch(route('arsip.metadata.update', $record->letter->letter_id), ['storage_box_id' => $box->id])
        ->assertSessionHasErrors('archive');

    expect($record->fresh()->storage_box_id)->toBeNull()
        ->and($record->fresh()->disposed_at)->not->toBeNull();

    $this->actingAs($actor)
        ->get(route('arsip.show', $record->letter->letter_id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('archive/Show')
            ->where('archive.lifecycle_status', 'disposed')
            ->where('archive.disposal_note', 'Musnah sesuai jadwal retensi.')
        );
});

it('rejects a loan on a disposed record', function () {
    $actor = archiveManageUserWith('arsip.store');
    $borrower = User::factory()->create(['is_active' => true]);
    $record = archiveManageRecord(archiveManageLetter(User::factory()->create()), [
        'disposed_at' => now(),
        'disposal_note' => 'Sudah dimusnahkan.',
    ]);

    $this->actingAs($actor)
        ->post(route('arsip.loan.store', $record->letter->letter_id), [
            'borrower_id' => $borrower->id,
            'due_at' => now()->addDay()->toDateString(),
        ])
        ->assertSessionHasErrors('archive');

    expect(ArchiveLoan::query()->count())->toBe(0);
});

it('denies every archive mutation without permission', function () {
    $outsider = User::factory()->create();
    $borrower = User::factory()->create(['is_active' => true]);
    $record = archiveManageRecord(archiveManageLetter(User::factory()->create()));
    $loan = archiveManageLoan($record, $borrower);

    $this->actingAs($outsider)
        ->patch(route('arsip.metadata.update', $record->letter->letter_id), ['storage_box_id' => 1])
        ->assertForbidden();

    $this->actingAs($outsider)
        ->post(route('arsip.loan.store', $record->letter->letter_id), [
            'borrower_id' => $borrower->id,
            'due_at' => now()->addDay()->toDateString(),
        ])
        ->assertForbidden();

    $this->actingAs($outsider)
        ->patch(route('arsip.loan.return', [$record->letter->letter_id, $loan->id]))
        ->assertForbidden();

    $this->actingAs($outsider)
        ->post(route('arsip.dispose', $record->letter->letter_id), ['note' => 'Musnah'])
        ->assertForbidden();
});
