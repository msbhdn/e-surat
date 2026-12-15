<?php

namespace App\Actions\Archive;

use App\Models\ArchiveLoan;
use App\Models\ArchiveRecord;
use App\Models\User;
use App\Services\LetterActivityService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IssueArchiveLoanAction
{
    public function handle(
        ArchiveRecord $record,
        int $borrowerId,
        CarbonInterface $dueAt,
        ?string $purpose,
        User $actor
    ): ArchiveLoan {
        return DB::transaction(function () use ($record, $borrowerId, $dueAt, $purpose, $actor): ArchiveLoan {
            $locked = ArchiveRecord::query()
                ->whereKey($record->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->disposed_at !== null) {
                throw ValidationException::withMessages([
                    'archive' => 'Arsip yang sudah dimusnahkan tidak dapat dipinjamkan.',
                ]);
            }

            $hasOpenLoan = ArchiveLoan::query()
                ->where('archive_record_id', $locked->id)
                ->whereNull('returned_at')
                ->exists();

            if ($hasOpenLoan) {
                throw ValidationException::withMessages([
                    'archive' => 'Arsip masih dipinjam. Kembalikan pinjaman sebelumnya terlebih dahulu.',
                ]);
            }

            $loan = ArchiveLoan::create([
                'archive_record_id' => $locked->id,
                'borrower_id' => $borrowerId,
                'issued_by_user_id' => $actor->id,
                'borrowed_at' => now(),
                'due_at' => $dueAt->toDateString(),
                'purpose' => $purpose,
            ]);

            LetterActivityService::log(
                $locked->letter_id,
                'archive_loan_issued',
                'Meminjamkan arsip',
                [
                    'loan_id' => $loan->id,
                    'borrower_id' => $borrowerId,
                    'due_at' => $loan->due_at->toDateString(),
                ],
                $actor->id
            );

            return $loan;
        });
    }
}
