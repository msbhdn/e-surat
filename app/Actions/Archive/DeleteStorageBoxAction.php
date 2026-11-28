<?php

namespace App\Actions\Archive;

use App\Models\StorageBox;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteStorageBoxAction
{
    public function handle(StorageBox $box): void
    {
        DB::transaction(function () use ($box): void {
            $locked = StorageBox::query()->whereKey($box->id)->lockForUpdate()->firstOrFail();

            if ($locked->records()->exists()) {
                throw ValidationException::withMessages([
                    'storage_box' => 'Box masih memiliki arsip.',
                ]);
            }

            $locked->delete();
        });
    }
}
