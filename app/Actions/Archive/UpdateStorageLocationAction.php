<?php

namespace App\Actions\Archive;

use App\Models\StorageLocation;

class UpdateStorageLocationAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(StorageLocation $location, array $data): StorageLocation
    {
        $location->update($data);

        return $location;
    }
}
