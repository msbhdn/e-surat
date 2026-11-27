<?php

namespace App\Actions\Archive;

use App\Models\ArchiveRecord;
use App\Models\User;
use App\Services\LetterActivityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateArchiveRecordAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(ArchiveRecord $record, array $data, User $actor): ArchiveRecord
    {
        return DB::transaction(function () use ($record, $data, $actor): ArchiveRecord {
            $locked = ArchiveRecord::query()
                ->whereKey($record->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->disposed_at !== null) {
                throw ValidationException::withMessages([
                    'archive' => 'Arsip yang sudah dimusnahkan tidak dapat diubah.',
                ]);
            }

            $old = [
                'storage_location' => $locked->storage_location,
                'box_number' => $locked->box_number,
            ];

            $new = [
                'storage_location' => array_key_exists('storage_location', $data)
                    ? $data['storage_location']
                    : $locked->storage_location,
                'box_number' => array_key_exists('box_number', $data)
                    ? $data['box_number']
                    : $locked->box_number,
            ];

            $locked->update($new);

            if ($locked->wasChanged()) {
                LetterActivityService::log(
                    $locked->letter_id,
                    'archive_metadata_updated',
                    'Memperbarui metadata arsip',
                    ['old' => $old, 'new' => $new],
                    $actor->id
                );
            }

            return $locked;
        });
    }
}
