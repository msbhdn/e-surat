<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, StorageBox> $boxes
 * @property-read Collection<int, ArchiveRecord> $records
 */
#[Fillable(['name'])]
class StorageLocation extends Model
{
    use SoftDeletes;

    /**
     * @return HasMany<StorageBox, $this>
     */
    public function boxes(): HasMany
    {
        return $this->hasMany(StorageBox::class);
    }

    /**
     * @return HasManyThrough<ArchiveRecord, StorageBox, $this>
     */
    public function records(): HasManyThrough
    {
        return $this->hasManyThrough(ArchiveRecord::class, StorageBox::class);
    }
}
