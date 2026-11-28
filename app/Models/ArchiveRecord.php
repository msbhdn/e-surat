<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $letter_id
 * @property int|null $storage_box_id
 * @property string|null $classification_code
 * @property string|null $classification_name
 * @property int|null $retention_years
 * @property string $retention_action
 * @property Carbon|null $retention_until
 * @property Carbon|null $closed_at
 * @property int|null $closed_by
 * @property Carbon|null $disposed_at
 * @property int|null $disposed_by
 * @property string|null $disposal_note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $lifecycle_status
 * @property-read Letter|null $letter
 * @property-read StorageBox|null $storageBox
 * @property-read ArchiveLoan|null $activeLoan
 */
#[Fillable([
    'letter_id',
    'storage_box_id',
    'classification_code',
    'classification_name',
    'retention_years',
    'retention_action',
    'retention_until',
    'closed_at',
    'closed_by',
    'disposed_at',
    'disposed_by',
    'disposal_note',
])]
class ArchiveRecord extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'retention_years' => 'integer',
            'retention_until' => 'date:Y-m-d',
            'closed_at' => 'datetime',
            'disposed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Letter, $this>
     */
    public function letter(): BelongsTo
    {
        return $this->belongsTo(Letter::class);
    }

    /**
     * @return BelongsTo<StorageBox, $this>
     */
    public function storageBox(): BelongsTo
    {
        return $this->belongsTo(StorageBox::class);
    }

    /**
     * @return HasMany<ArchiveLoan, $this>
     */
    public function loans(): HasMany
    {
        return $this->hasMany(ArchiveLoan::class)->orderByDesc('borrowed_at');
    }

    /**
     * @return HasOne<ArchiveLoan, $this>
     */
    public function activeLoan(): HasOne
    {
        return $this->hasOne(ArchiveLoan::class)
            ->whereNull('returned_at')
            ->latest('borrowed_at');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function closedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function disposedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disposed_by');
    }

    /**
     * Status lifecycle yang terlihat pengguna. Peminjaman aktif menang atas
     * status dasar; pemusnahan tetap final walaupun data loan tidak lengkap.
     */
    public function lifecycleStatus(): string
    {
        if ($this->disposed_at !== null) {
            return 'disposed';
        }

        $loan = $this->activeLoan;

        if ($loan === null) {
            return 'active';
        }

        return $loan->due_at->lt(today())
            ? 'overdue'
            : 'loaned';
    }

    protected function getLifecycleStatusAttribute(): string
    {
        return $this->lifecycleStatus();
    }
}
