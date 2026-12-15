<?php

namespace App\Actions\Archive;

use App\Models\StorageBox;
use App\Models\StorageLocation;
use Illuminate\Support\Facades\DB;

class UpdateStorageBoxAction
{
    public function handle(StorageBox $box, StorageLocation $location, string $code): StorageBox
    {
        return DB::transaction(function () use ($box, $location, $code): StorageBox {
            $locked = StorageBox::query()->whereKey($box->id)->lockForUpdate()->firstOrFail();
            $target = StorageLocation::query()->whereKey($location->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'storage_location_id' => $target->id,
                'code' => $code,
            ]);

            return $locked;
        });
    }
}
