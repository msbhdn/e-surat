<?php

namespace App\Actions\Archive;

use App\Models\ArchiveLoan;
use App\Models\ArchiveRecord;
use App\Models\User;
use App\Services\LetterActivityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnArchiveLoanAction
{
    public function handle(ArchiveRecord $record, ArchiveLoan $loan, User $actor): ArchiveLoan
    {
        return DB::transaction(function () use ($record, $loan, $actor): ArchiveLoan {
            $locked = ArchiveRecord::query()
                ->whereKey($record->id)
                ->lockForUpdate()
                ->firstOrFail();

            $target = ArchiveLoan::query()
                ->whereKey($loan->id)
                ->where('archive_record_id', $locked->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($target->returned_at !== null) {
                throw ValidationException::withMessages([
                    'archive' => 'Pinjaman arsip ini sudah dikembalikan.',
                ]);
            }

            $returnedAt = now();

            $target->update([
                'returned_at' => $returnedAt,
                'returned_by_user_id' => $actor->id,
            ]);

            LetterActivityService::log(
                $locked->letter_id,
                'archive_loan_returned',
                'Mengembalikan pinjaman arsip',
                [
                    'loan_id' => $target->id,
                    'returned_at' => $returnedAt->toIso8601String(),
                ],
                $actor->id
            );

            return $target;
        });
    }
}
