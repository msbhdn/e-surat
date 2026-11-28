<?php

namespace App\Actions\Archive;

use App\Models\ArchiveRecord;
use App\Models\Letter;
use App\Models\RefKdKlasifikasi;
use App\Models\User;
use Carbon\CarbonInterface;

class RegisterArchiveRecordAction
{
    /**
     * Buat snapshot arsip sekali saja untuk surat yang sudah ditutup.
     *
     * Backfill memanggil dengan aktor dan tanggal null agar data lama tidak
     * memperoleh tanggal penutupan atau audit palsu.
     */
    public function handle(
        Letter $letter,
        ?User $actor = null,
        ?CarbonInterface $closedAt = null
    ): ArchiveRecord {
        $classificationCode = self::classificationCode($letter->agenda);
        $classification = $classificationCode === null
            ? null
            : RefKdKlasifikasi::query()->where('kode', $classificationCode)->first();

        $retentionYears = $classification?->retention_years;
        $retentionAction = 'review';

        if ($classification !== null) {
            $retentionAction = $classification->retention_action;
        }

        return ArchiveRecord::query()->firstOrCreate(
            ['letter_id' => $letter->id],
            [
                'classification_code' => $classificationCode,
                'classification_name' => $classification?->nama,
                'retention_years' => $retentionYears,
                'retention_action' => $retentionAction,
                'retention_until' => $closedAt !== null && $retentionYears !== null
                    ? $closedAt->copy()->addYears($retentionYears)
                    : null,
                'closed_at' => $closedAt,
                'closed_by' => $closedAt === null ? null : $actor?->id,
            ]
        );
    }

    /**
     * Agenda dibuat sebagai "{nomor urut}/{kode klasifikasi 3 digit}/{tahun}".
     */
    public static function classificationCode(string $agenda): ?string
    {
        return preg_match('#/(\d{3})/#', $agenda, $matches) === 1
            ? $matches[1]
            : null;
    }
}
