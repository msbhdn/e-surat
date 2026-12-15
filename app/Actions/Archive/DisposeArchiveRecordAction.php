<?php

namespace App\Actions\Archive;

use App\Models\ArchiveLoan;
use App\Models\ArchiveRecord;
use App\Models\User;
use App\Services\LetterActivityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DisposeArchiveRecordAction
{
    public function handle(ArchiveRecord $record, string $note, User $actor): ArchiveRecord
    {
        return DB::transaction(function () use ($record, $note, $actor): ArchiveRecord {
            $locked = ArchiveRecord::query()
                ->whereKey($record->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->disposed_at !== null) {
                throw ValidationException::withMessages([
                    'archive' => 'Arsip ini sudah dimusnahkan.',
                ]);
            }

            $hasOpenLoan = ArchiveLoan::query()
                ->where('archive_record_id', $locked->id)
                ->whereNull('returned_at')
                ->exists();

            if ($hasOpenLoan) {
                throw ValidationException::withMessages([
                    'archive' => 'Arsip masih dipinjam dan tidak dapat dimusnahkan.',
                ]);
            }

            if ($locked->retention_action === 'permanent') {
                throw ValidationException::withMessages([
                    'archive' => 'Arsip dengan retensi permanen tidak dapat dimusnahkan.',
                ]);
            }

            if ($locked->retention_until === null) {
                throw ValidationException::withMessages([
                    'archive' => 'Tanggal retensi arsip belum ditetapkan.',
                ]);
            }

            if (today()->lt($locked->retention_until)) {
                throw ValidationException::withMessages([
                    'archive' => 'Arsip belum mencapai tanggal retensi.',
                ]);
            }

            $locked->update([
                'disposed_at' => now(),
                'disposed_by' => $actor->id,
                'disposal_note' => $note,
            ]);

            LetterActivityService::log(
                $locked->letter_id,
                'archive_disposed',
                'Memusnahkan arsip',
                [
                    'retention_until' => $locked->retention_until->toDateString(),
                    'disposal_note' => $note,
                ],
                $actor->id
            );

            return $locked;
        });
    }
}
