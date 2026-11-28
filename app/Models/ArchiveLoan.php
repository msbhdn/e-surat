<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $archive_record_id
 * @property int|null $borrower_id
 * @property int|null $issued_by_user_id
 * @property Carbon $borrowed_at
 * @property Carbon $due_at
 * @property Carbon|null $returned_at
 * @property int|null $returned_by_user_id
 * @property string|null $purpose
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ArchiveRecord|null $archiveRecord
 * @property-read User|null $borrower
 * @property-read User|null $issuer
 * @property-read User|null $returner
 */
#[Table('archive_record_loans')]
#[Fillable([
    'archive_record_id',
    'borrower_id',
    'issued_by_user_id',
    'borrowed_at',
    'due_at',
    'returned_at',
    'returned_by_user_id',
    'purpose',
    'notes',
])]
class ArchiveLoan extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'borrowed_at' => 'datetime',
            'due_at' => 'date:Y-m-d',
            'returned_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ArchiveRecord, $this>
     */
    public function archiveRecord(): BelongsTo
    {
        return $this->belongsTo(ArchiveRecord::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function returnedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by_user_id');
    }
}
