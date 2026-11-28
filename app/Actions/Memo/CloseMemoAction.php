<?php

namespace App\Actions\Memo;

use App\Actions\Archive\RegisterArchiveRecordAction;
use App\Events\InboxItemCreated;
use App\Models\Letter;
use App\Models\LetterRecipient;
use App\Models\Memo;
use App\Models\Position;
use App\Models\User;
use App\Services\InboxCountsCache;
use App\Services\LetterActivityService;
use Illuminate\Support\Facades\DB;

class CloseMemoAction
{
    public function __construct(
        private readonly RegisterArchiveRecordAction $registerArchiveRecord
    ) {}

    /**
     * Buat nota dinas penutupan, tutup surat, dan daftarkan arsipnya.
     */
    public function handle(
        User $user,
        Position $currentPosition,
        Memo $sourceMemo,
        string $note
    ): Memo {
        return DB::transaction(function () use ($user, $currentPosition, $sourceMemo, $note): Memo {
            $memo = Memo::query()
                ->whereKey($sourceMemo->id)
                ->lockForUpdate()
                ->firstOrFail();

            $letter = Letter::query()
                ->whereKey($memo->letter_id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $letter->status === 'open',
                403,
                'Surat sudah ditutup.'
            );

            abort_if(
                (bool) $memo->is_cc,
                403,
                'Nota dinas tembusan tidak dapat menutup surat.'
            );

            abort_unless(
                (int) $memo->to_position_id === (int) $currentPosition->id,
                403,
                'Anda tidak memiliki akses ke nota dinas ini.'
            );

            $recipientExists = LetterRecipient::query()
                ->whereKey($memo->letter_recipient_id)
                ->where('letter_id', $letter->id)
                ->exists();

            abort_unless($recipientExists, 403, 'Penerima nota dinas tidak sesuai dengan surat.');

            $closingMemo = Memo::create([
                'letter_id' => $letter->id,
                'letter_recipient_id' => $memo->letter_recipient_id,
                'from_user_id' => $user->id,
                'from_position_id' => $currentPosition->id,
                // Penutupan dikembalikan ke jabatan pengirim nota sumber.
                'to_position_id' => $memo->from_position_id,
                'instruction' => $note !== '' ? $note : null,
                'received_at' => now(),
            ]);

            $letter->update(['status' => 'close']);

            $this->registerArchiveRecord->handle($letter, $user, now());

            LetterActivityService::log(
                $letter->id,
                'close_letter',
                'Menutup surat',
                ['memo_id' => $closingMemo->id],
                $user->id
            );

            // Nota dinas penutupan tetap dihitung sebagai nota dinas baru.
            InboxItemCreated::dispatch($closingMemo);

            // Hapus cache badge seluruh posisi penerima surat dan tujuan memo
            // penutupan agar badge tidak menghitung surat yang sudah ditutup.
            $recipientPositions = LetterRecipient::query()
                ->where('letter_id', $letter->id)
                ->pluck('to_position_id')
                ->all();

            InboxCountsCache::forgetPositions([...$recipientPositions, $closingMemo->to_position_id]);

            return $closingMemo;
        });
    }
}
