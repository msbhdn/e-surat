<?php

use App\Actions\Letter\CreateComposeLetterAction;
use App\Models\ArchiveLoan;
use App\Models\ArchiveRecord;
use App\Models\Letter;
use App\Models\LetterActivity;
use App\Models\LetterRecipient;
use App\Models\Memo;
use App\Models\Position;
use App\Models\RefKdKlasifikasi;
use App\Models\StorageBox;
use App\Models\StorageLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

function archiveE2eUserAt(Position $position, string ...$permissions): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->positions()->attach($position->id, ['is_active' => true]);

    foreach ($permissions as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission));
    }

    return $user;
}

it('runs the closed letter through archive loan, overdue, return, and disposal', function () {
    $registrarPosition = Position::create(['name' => 'Sekretaris', 'is_active' => true]);
    $recipientPosition = Position::create(['name' => 'Kepala Bagian Umum', 'is_active' => true]);
    $targetPosition = Position::create(['name' => 'Inspektur', 'is_active' => true]);

    $registrar = archiveE2eUserAt($registrarPosition);
    $archivist = archiveE2eUserAt(
        $recipientPosition,
        'primary.index',
        'undangan.index',
        'sent.index',
        'memo.close',
        'arsip.index',
        'arsip.show',
        'arsip.edit',
        'arsip.store',
        'arsip.update',
        'arsip.delete'
    );

    RefKdKlasifikasi::create([
        'kode' => '005',
        'nama' => 'Perencanaan',
        'is_active' => true,
        'retention_years' => 5,
        'retention_action' => 'destroy',
    ]);

    $letter = app(CreateComposeLetterAction::class)->handle($registrar, $registrarPosition, [
        'pengirim' => 'Dinas Pendidikan',
        'nomor' => '005/1234/2026',
        'tglSuratStr' => '2026-11-01',
        'tglDiterimaStr' => '2026-11-02',
        'perihal' => 'Surat uji arsip end to end',
        'kategori' => '1',
        'security_classification' => 'B',
        'received_via' => 'email',
        'agenda' => '005',
        'agendaTahun' => now()->year,
        'catatan' => 'Mohon ditindaklanjuti',
        'penerima' => [
            ['id' => $recipientPosition->id],
        ],
    ]);

    $recipient = LetterRecipient::query()->where('letter_id', $letter->id)->sole();

    $sourceMemo = Memo::create([
        'letter_id' => $letter->id,
        'letter_recipient_id' => $recipient->id,
        'from_user_id' => $registrar->id,
        'from_position_id' => $targetPosition->id,
        'to_position_id' => $recipientPosition->id,
        'received_at' => now(),
    ]);

    $this->actingAs($archivist)
        ->post(route('memo.store.close'), [
            'memo_id' => $sourceMemo->id,
            'catatan' => 'Selesai ditindaklanjuti.',
        ])
        ->assertRedirect(route('memo.index'));

    $letter->refresh();
    $record = ArchiveRecord::query()->where('letter_id', $letter->id)->sole();

    expect($letter->status)->toBe('close')
        ->and($record->classification_code)->toBe('005')
        ->and($record->classification_name)->toBe('Perencanaan')
        ->and($record->retention_years)->toBe(5)
        ->and($record->retention_action)->toBe('destroy')
        ->and($record->retention_until?->toDateString())->toBe(now()->addYears(5)->toDateString())
        ->and($record->closed_by)->toBe($archivist->id);

    $this->actingAs($archivist)
        ->get(route('inbox.primary.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('primary.data', 0));

    $this->actingAs($archivist)
        ->get(route('inbox.undangan.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('undangan.data', 0));

    $this->actingAs($archivist)
        ->get(route('sent.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('sent.data', 0));

    $this->actingAs($archivist)
        ->get(route('arsip.records'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('archives.data', 1)
            ->where('archives.data.0.letter.letter_id', $letter->letter_id)
            ->where('archives.data.0.retention_until', $record->retention_until?->toDateString())
        );

    $listOnly = archiveE2eUserAt($recipientPosition, 'arsip.index');

    $this->actingAs($listOnly)
        ->get(route('arsip.show', $letter->letter_id))
        ->assertForbidden();

    $this->actingAs($archivist)
        ->get(route('arsip.show', $letter->letter_id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('archive/Show')
            ->where('archive.lifecycle_status', 'active')
        );

    $this->actingAs($archivist)
        ->post(route('arsip.loan.store', $letter->letter_id), [
            'borrower_id' => $archivist->id,
            'due_at' => now()->addDays(3)->toDateString(),
            'purpose' => 'Pemeriksaan',
        ])
        ->assertRedirect();

    expect($record->fresh()->lifecycleStatus())->toBe('loaned');

    $loan = ArchiveLoan::query()->sole();

    $this->travel(10)->days();

    expect($record->fresh()->lifecycleStatus())->toBe('overdue');

    $this->actingAs($archivist)
        ->patch(route('arsip.loan.return', [$letter->letter_id, $loan->id]))
        ->assertRedirect();

    expect($record->fresh()->lifecycleStatus())->toBe('active');

    $this->travel(6)->years();

    $this->actingAs($archivist)
        ->post(route('arsip.dispose', $letter->letter_id), [
            'note' => 'Musnah sesuai jadwal retensi.',
        ])
        ->assertRedirect();

    $record->refresh();

    expect($record->lifecycleStatus())->toBe('disposed')
        ->and($record->disposed_at)->not->toBeNull()
        ->and($record->disposed_by)->toBe($archivist->id)
        ->and($record->disposal_note)->toBe('Musnah sesuai jadwal retensi.')
        ->and(Letter::query()->count())->toBe(1)
        ->and(ArchiveRecord::query()->count())->toBe(1);

    $actions = LetterActivity::query()
        ->where('letter_id', $letter->id)
        ->pluck('action')
        ->all();

    expect($actions)->toContain('register_incoming')
        ->and($actions)->toContain('close_letter')
        ->and($actions)->toContain('archive_loan_issued')
        ->and($actions)->toContain('archive_loan_returned')
        ->and($actions)->toContain('archive_disposed');

    $this->actingAs($archivist)
        ->get(route('arsip.show', $letter->letter_id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('archive.lifecycle_status', 'disposed')
            ->where('archive.disposal_note', 'Musnah sesuai jadwal retensi.')
        );

    $location = StorageLocation::create(['name' => 'Ruang Arsip']);
    $box = StorageBox::create(['storage_location_id' => $location->id, 'code' => 'BOX-99']);

    $this->actingAs($archivist)
        ->patch(route('arsip.metadata.update', $letter->letter_id), ['storage_box_id' => $box->id])
        ->assertSessionHasErrors('archive');

    expect($record->fresh()->storage_box_id)->toBeNull();
});
