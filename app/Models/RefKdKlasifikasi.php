<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $kode
 * @property string $nama
 * @property bool $is_active
 * @property int|null $retention_years
 * @property string $retention_action
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('ref_kode_klasifikasi_arsip')]
#[Fillable(['kode', 'nama', 'is_active', 'retention_years', 'retention_action'])]
class RefKdKlasifikasi extends Model
{
    /**
     * @var list<string>
     */
    public const RETENTION_ACTIONS = ['review', 'destroy', 'permanent'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'retention_years' => 'integer',
        ];
    }

    /**
     * @return HasMany<RefAgendaSurat, $this>
     */
    public function agendaSurats(): HasMany
    {
        return $this->hasMany(RefAgendaSurat::class);
    }
}
