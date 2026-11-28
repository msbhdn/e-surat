<?php

namespace App\Actions\Archive;

use App\Models\StorageBox;
use App\Models\StorageLocation;
use Illuminate\Support\Facades\DB;

class CreateStorageBoxAction
{
    public function handle(StorageLocation $location, string $code): StorageBox
    {
        return DB::transaction(function () use ($location, $code): StorageBox {
            $locked = StorageLocation::query()->whereKey($location->id)->lockForUpdate()->firstOrFail();

            return $locked->boxes()->create(['code' => $code]);
        });
    }
}
