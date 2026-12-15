<?php

namespace App\Actions\Archive;

use App\Models\StorageLocation;

class CreateStorageLocationAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): StorageLocation
    {
        return StorageLocation::create($data);
    }
}
