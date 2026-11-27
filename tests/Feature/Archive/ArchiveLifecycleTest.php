<?php

use App\Models\ArchiveRecord;
use App\Models\Letter;
use App\Models\LetterActivity;
use App\Models\LetterRecipient;
use App\Models\Memo;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

function archiveCloseUserAt(Position $position, string ...$permissions): User
{
    $user = User::factory()->create();
    $user->positions()->attach($position->id, ['is_active' => true]);

    foreach ($permissions as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission));
    }

    return $user;
}

/**
 * @return array{0: Letter, 1: LetterRecipient}
 */
function archiveCloseLetter(User $creator, Position $from, Position $to): array
{
    $letter = Letter::create([
        'letter_id' => (string) Str::ulid(),
        'sender' => 'Dinas Pendidikan',
        'number' => '005/1234/2026',
        'date' => '2026-11-01',
        'receipt_date' => '2026-11-02',
        'subject' => 'Surat untuk ditutup',
        'category' => '1',
        'security_classification' => 'B',
        'received_via' => 'physical',
        'agenda' => '1/005/2026',
        'type' => 'in',
        'status' => 'open',
        'created_by' => $creator->id,
    ]);

    $recipient = LetterRecipient::create([
        'letter_id' => $letter->id,
        'from_user_id' => $creator->id,
        'from_position_id' => $from->id,
        'to_position_id' => $to->id,
        'received_at' => now(),
    ]);

    return [$letter, $recipient];
}

function archiveSourceMemo(Letter $letter, LetterRecipient $recipient, Position $from, Position $to): Memo
{
    return Memo::create([
        'letter_id' => $letter->id,
        'letter_recipient_id' => $recipient->id,
        'from_user_id' => $letter->created_by,
        'from_position_id' => $from->id,
        'to_position_id' => $to->id,
        'instruction' => 'Mohon ditindaklanjuti',
        'received_at' => now(),
    ]);
}

it('closes the letter and registers the archive record for an authorized recipient', function () {
    $registrar = User::factory()->create();
    $senderPosition = Position::create(['name' => 'Sekretaris', 'is_active' => true]);
    $recipientPosition = Position::create(['name' => 'Kepala Bagian Umum', 'is_active' => true]);
    $targetPosition = Position::create(['name' => 'Inspektur', 'is_active' => true]);

    [$letter, $recipient] = archiveCloseLetter($registrar, $senderPosition, $recipientPosition);
    $actor = archiveCloseUserAt($recipientPosition, 'memo.close');
    $sourceMemo = archiveSourceMemo($letter, $recipient, $targetPosition, $recipientPosition);

    $this->actingAs($actor)
        ->post(route('memo.store.close'), [
            'memo_id' => $sourceMemo->id,
            'catatan' => 'Surat ditindaklanjuti sampai selesai.',
        ])
        ->assertRedirect(route('memo.index'));

    $closingMemo = Memo::query()->whereKeyNot($sourceMemo->id)->sole();

    expect($closingMemo->letter_id)->toBe($letter->id)
        ->and($closingMemo->letter_recipient_id)->toBe($recipient->id)
        ->and($closingMemo->from_position_id)->toBe($recipientPosition->id)
        ->and($closingMemo->from_user_id)->toBe($actor->id)
        ->and($closingMemo->to_position_id)->toBe($targetPosition->id)
        ->and($closingMemo->instruction)->toBe('Surat ditindaklanjuti sampai selesai.')
        ->and($letter->fresh()->status)->toBe('close');

    $record = $letter->fresh()->archiveRecord;

    expect($record)->not->toBeNull()
        ->and($record->closed_at)->not->toBeNull()
        ->and($record->closed_by)->toBe($actor->id)
        ->and($record->classification_code)->toBe('005');

    $activity = LetterActivity::query()
        ->where('letter_id', $letter->id)
        ->where('action', 'close_letter')
        ->sole();

    expect($activity->user_id)->toBe($actor->id);
});

it('rejects a direct close from a user outside the recipient chain', function () {
    $registrar = User::factory()->create();
    $senderPosition = Position::create(['name' => 'Sekretaris', 'is_active' => true]);
    $recipientPosition = Position::create(['name' => 'Kepala Bagian Umum', 'is_active' => true]);
    $outsiderPosition = Position::create(['name' => 'Bendahara', 'is_active' => true]);

    [$letter, $recipient] = archiveCloseLetter($registrar, $senderPosition, $recipientPosition);
    $outsider = archiveCloseUserAt($outsiderPosition, 'memo.close');
    $sourceMemo = archiveSourceMemo($letter, $recipient, $recipientPosition, $senderPosition);

    $this->actingAs($outsider)
        ->post(route('memo.store.close'), [
            'memo_id' => $sourceMemo->id,
            'catatan' => 'Percobaan penutupan tidak sah.',
        ])
        ->assertForbidden();

    expect(Memo::query()->count())->toBe(1)
        ->and($letter->fresh()->status)->toBe('open')
        ->and(ArchiveRecord::query()->count())->toBe(0);
});

it('rejects a close when the memo recipient belongs to another letter', function () {
    $registrar = User::factory()->create();
    $senderPosition = Position::create(['name' => 'Sekretaris', 'is_active' => true]);
    $recipientPosition = Position::create(['name' => 'Kepala Bagian Umum', 'is_active' => true]);
    $targetPosition = Position::create(['name' => 'Inspektur', 'is_active' => true]);

    [$letter] = archiveCloseLetter($registrar, $senderPosition, $recipientPosition);
    [, $foreignRecipient] = archiveCloseLetter($registrar, $senderPosition, $recipientPosition);
    $actor = archiveCloseUserAt($recipientPosition, 'memo.close');

    $memo = Memo::create([
        'letter_id' => $letter->id,
        'letter_recipient_id' => $foreignRecipient->id,
        'from_user_id' => $registrar->id,
        'from_position_id' => $targetPosition->id,
        'to_position_id' => $recipientPosition->id,
        'received_at' => now(),
    ]);

    $this->actingAs($actor)
        ->post(route('memo.store.close'), [
            'memo_id' => $memo->id,
            'catatan' => 'Percobaan silang.',
        ])
        ->assertForbidden();

    expect($letter->fresh()->status)->toBe('open')
        ->and(Memo::query()->count())->toBe(1)
        ->and(ArchiveRecord::query()->count())->toBe(0);
});

it('rejects a CC memo as the close source', function () {
    $registrar = User::factory()->create();
    $senderPosition = Position::create(['name' => 'Sekretaris', 'is_active' => true]);
    $recipientPosition = Position::create(['name' => 'Kepala Bagian Umum', 'is_active' => true]);
    $targetPosition = Position::create(['name' => 'Inspektur', 'is_active' => true]);

    [$letter, $recipient] = archiveCloseLetter($registrar, $senderPosition, $recipientPosition);
    $actor = archiveCloseUserAt($recipientPosition, 'memo.close');

    $memo = archiveSourceMemo($letter, $recipient, $targetPosition, $recipientPosition);
    $memo->update(['is_cc' => true]);

    $this->actingAs($actor)
        ->post(route('memo.store.close'), [
            'memo_id' => $memo->id,
            'catatan' => 'Percobaan tembusan.',
        ])
        ->assertForbidden();

    expect($letter->fresh()->status)->toBe('open')
        ->and(Memo::query()->count())->toBe(1)
        ->and(ArchiveRecord::query()->count())->toBe(0);
});

it('clears the inbox badge for every recipient position when a letter closes', function () {
    $registrar = User::factory()->create();
    $senderPosition = Position::create(['name' => 'Sekretaris', 'is_active' => true]);
    $recipientPosition = Position::create(['name' => 'Kepala Bagian Umum', 'is_active' => true]);
    $otherPosition = Position::create(['name' => 'Kepala Bagian Teknis', 'is_active' => true]);
    $targetPosition = Position::create(['name' => 'Inspektur', 'is_active' => true]);

    [$letter, $recipient] = archiveCloseLetter($registrar, $senderPosition, $recipientPosition);

    LetterRecipient::create([
        'letter_id' => $letter->id,
        'from_user_id' => $registrar->id,
        'from_position_id' => $senderPosition->id,
        'to_position_id' => $otherPosition->id,
        'received_at' => now(),
    ]);

    $otherUser = archiveCloseUserAt($otherPosition);
    $actor = archiveCloseUserAt($recipientPosition, 'memo.close');
    $sourceMemo = archiveSourceMemo($letter, $recipient, $targetPosition, $recipientPosition);

    $this->actingAs($otherUser)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('inbox.primary', 1));

    $this->actingAs($actor)
        ->post(route('memo.store.close'), [
            'memo_id' => $sourceMemo->id,
            'catatan' => 'Selesai.',
        ])
        ->assertRedirect(route('memo.index'));

    $this->actingAs($otherUser)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('inbox.primary', 0));
});

it('rejects a mismatched letter and a second close without duplicate archive records', function () {
    $registrar = User::factory()->create();
    $senderPosition = Position::create(['name' => 'Sekretaris', 'is_active' => true]);
    $recipientPosition = Position::create(['name' => 'Kepala Bagian Umum', 'is_active' => true]);
    $targetPosition = Position::create(['name' => 'Inspektur', 'is_active' => true]);

    [$letter, $recipient] = archiveCloseLetter($registrar, $senderPosition, $recipientPosition);
    [$otherLetter] = archiveCloseLetter($registrar, $senderPosition, $recipientPosition);
    $actor = archiveCloseUserAt($recipientPosition, 'memo.close');
    $sourceMemo = archiveSourceMemo($letter, $recipient, $targetPosition, $recipientPosition);

    $this->actingAs($actor)
        ->get(route('memo.create.close', [
            'memo' => $sourceMemo->id,
            'letter_id' => $otherLetter->letter_id,
        ]))
        ->assertNotFound();

    $this->actingAs($actor)
        ->post(route('memo.store.close'), [
            'memo_id' => $sourceMemo->id,
            'catatan' => 'Penutupan pertama.',
        ])
        ->assertRedirect(route('memo.index'));

    $this->actingAs($actor)
        ->post(route('memo.store.close'), [
            'memo_id' => $sourceMemo->id,
            'catatan' => 'Penutupan kedua.',
        ])
        ->assertNotFound();

    expect(ArchiveRecord::query()->where('letter_id', $letter->id)->count())->toBe(1)
        ->and(Memo::query()->where('letter_id', $letter->id)->count())->toBe(2);
});
