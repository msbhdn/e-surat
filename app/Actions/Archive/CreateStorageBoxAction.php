<?php

namespace App\Actions\Archive;

use App\Models\StorageBox;
use App\Models\StorageLocation;

class CreateStorageBoxAction
{
    public function handle(StorageLocation $location, string $code): StorageBox
    {
        return $location->boxes()->create(['code' => $code]);
    }
}
