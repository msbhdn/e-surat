<?php

namespace App\Actions\Archive;

use App\Models\StorageLocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteStorageLocationAction
{
    public function handle(StorageLocation $location): void
    {
        DB::transaction(function () use ($location): void {
            $locked = StorageLocation::query()->whereKey($location->id)->lockForUpdate()->firstOrFail();

            if ($locked->boxes()->exists()) {
                throw ValidationException::withMessages([
                    'storage_location' => 'Lokasi masih memiliki box/ordner.',
                ]);
            }

            $locked->delete();
        });
    }
}
