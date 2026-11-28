<?php

namespace App\Actions\Archive;

use App\Models\StorageBox;
use App\Models\StorageLocation;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MigrateLegacyArchiveStorageAction
{
    /**
     * Pindahkan kolom teks lokasi/box lama ke relasi storage_locations/storage_boxes.
     *
     * Migrasi menjalankan aksi ini sekali; pemanggilan ulang aman karena
     * lokasi dan box dicari lebih dulu sebelum dibuat.
     */
    public function handle(): void
    {
        $hasLocation = Schema::hasColumn('archive_records', 'storage_location');
        $hasBox = Schema::hasColumn('archive_records', 'box_number');

        if (! $hasLocation && ! $hasBox) {
            return;
        }

        $columns = array_values(array_filter([
            $hasLocation ? 'storage_location' : null,
            $hasBox ? 'box_number' : null,
        ]));

        $records = DB::table('archive_records')
            ->select(['id', ...$columns])
            ->where(function (Builder $query) use ($hasLocation, $hasBox): void {
                if ($hasLocation) {
                    $query->orWhereNotNull('storage_location');
                }

                if ($hasBox) {
                    $query->orWhereNotNull('box_number');
                }
            })
            ->get();

        foreach ($records as $record) {
            $locationName = $this->value($record, 'storage_location') ?? 'Tanpa Lokasi';
            $boxCode = $this->value($record, 'box_number');

            $location = StorageLocation::query()->firstOrCreate(['name' => $locationName]);

            $storageBoxId = $boxCode === null ? null : StorageBox::query()
                ->firstOrCreate([
                    'storage_location_id' => $location->id,
                    'code' => $boxCode,
                ])
                ->id;

            DB::table('archive_records')
                ->where('id', $record->id)
                ->update(['storage_box_id' => $storageBoxId]);
        }
    }

    private function value(object $record, string $column): ?string
    {
        $value = trim((string) ($record->{$column} ?? ''));

        return $value === '' ? null : $value;
    }
}
