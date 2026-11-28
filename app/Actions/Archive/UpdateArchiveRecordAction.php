<?php

namespace App\Actions\Archive;

use App\Models\ArchiveRecord;
use App\Models\StorageBox;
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

            $oldBox = $locked->storageBox;
            $boxId = array_key_exists('storage_box_id', $data)
                ? $data['storage_box_id']
                : $locked->storage_box_id;

            $newBox = $boxId === null
                ? null
                : StorageBox::query()
                    ->with('location:id,name')
                    ->whereKey($boxId)
                    ->lockForUpdate()
                    ->first();

            if ($boxId !== null && $newBox === null) {
                throw ValidationException::withMessages([
                    'storage_box_id' => 'Box arsip tidak ditemukan.',
                ]);
            }

            $locked->update(['storage_box_id' => $boxId]);

            if ($locked->wasChanged()) {
                LetterActivityService::log(
                    $locked->letter_id,
                    'archive_storage_moved',
                    'Memindahkan arsip ke box penyimpanan',
                    [
                        'old' => [
                            'storage_box_id' => $oldBox?->id,
                            'box' => $oldBox?->code,
                            'location' => $oldBox?->location?->name,
                        ],
                        'new' => [
                            'storage_box_id' => $newBox?->id,
                            'box' => $newBox?->code,
                            'location' => $newBox?->location?->name,
                        ],
                    ],
                    $actor->id
                );
            }

            return $locked;
        });
    }
}
