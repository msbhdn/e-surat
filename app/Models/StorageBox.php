<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $storage_location_id
 * @property string $code
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read StorageLocation|null $location
 * @property-read Collection<int, ArchiveRecord> $records
 */
#[Fillable(['storage_location_id', 'code'])]
class StorageBox extends Model
{
    use SoftDeletes;

    /**
     * @return BelongsTo<StorageLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(StorageLocation::class, 'storage_location_id');
    }

    /**
     * @return HasMany<ArchiveRecord, $this>
     */
    public function records(): HasMany
    {
        return $this->hasMany(ArchiveRecord::class);
    }
}
