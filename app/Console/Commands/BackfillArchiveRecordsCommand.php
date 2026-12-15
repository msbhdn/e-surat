<?php

namespace App\Console\Commands;

use App\Actions\Archive\RegisterArchiveRecordAction;
use App\Models\Letter;
use App\Models\RefKdKlasifikasi;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class BackfillArchiveRecordsCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'archive:backfill {--dry-run}';

    /**
     * @var string
     */
    protected $description = 'Buat record arsip untuk surat lama yang sudah ditutup tanpa menebak tanggal penutupan.';

    public function handle(RegisterArchiveRecordAction $action): int
    {
        $query = Letter::query()
            ->where('status', 'close')
            ->whereDoesntHave('archiveRecord');

        $candidates = (clone $query)->count();

        if ($this->option('dry-run')) {
            return $this->dryRun($query, $candidates);
        }

        $created = 0;
        $skipped = 0;
        $invalid = 0;

        $query->select('id', 'letter_id', 'agenda')
            ->chunkById(500, function ($letters) use ($action, &$created, &$skipped, &$invalid): void {
                foreach ($letters as $letter) {
                    $record = $action->handle($letter, null, null);

                    if ($record->wasRecentlyCreated) {
                        $created++;
                    } else {
                        $skipped++;
                    }

                    if ($record->classification_code === null || $record->classification_name === null) {
                        $invalid++;
                    }
                }
            });

        $this->info("Dibuat: {$created}");
        $this->info("Dilewati (sudah ada): {$skipped}");
        $this->info("Klasifikasi tidak ditemukan/tidak valid: {$invalid}");

        return self::SUCCESS;
    }

    /**
     * @param  Builder<Letter>  $query
     */
    private function dryRun(Builder $query, int $candidates): int
    {
        $validCodes = RefKdKlasifikasi::query()->pluck('kode')->flip();
        $invalid = 0;
        $wouldCreate = 0;

        (clone $query)->select('id', 'letter_id', 'agenda')
            ->chunkById(500, function ($letters) use ($validCodes, &$invalid, &$wouldCreate): void {
                foreach ($letters as $letter) {
                    $wouldCreate++;

                    $code = RegisterArchiveRecordAction::classificationCode($letter->agenda);

                    if ($code === null || ! $validCodes->has($code)) {
                        $invalid++;
                    }
                }
            });

        $this->info("Kandidat: {$candidates}");
        $this->info("Klasifikasi tidak ditemukan/tidak valid: {$invalid}");
        $this->info("Akan dibuat: {$wouldCreate}");

        return self::SUCCESS;
    }
}
