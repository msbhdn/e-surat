<?php

namespace App\Actions\Archive;

use App\Models\ArchiveRecord;
use App\Models\Letter;
use Illuminate\Database\Eloquent\Builder;

class ListArchiveRecordsAction
{
    /**
     * Query arsip dengan filter allow-list. Nilai di luar daftar diabaikan
     * ke default agar parameter URL tidak bisa memilih kolom atau arah liar.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<ArchiveRecord>
     */
    public function handle(array $filters = []): Builder
    {
        $filters = self::normalize($filters);

        // Sapuan penyimpanan memuat semua arah; hanya daftar global yang mengikuti direction.
        $storageScoped = $filters['unboxed']
            || $filters['storage_box_id'] !== null
            || $filters['storage_location_id'] !== null;

        return ArchiveRecord::query()
            ->with([
                'letter' => function ($query): void {
                    $query->select(
                        'id',
                        'letter_id',
                        'type',
                        'category',
                        'agenda',
                        'sender',
                        'number',
                        'subject',
                        'receipt_date',
                        'security_classification',
                        'received_via',
                        'status'
                    );
                },
                'activeLoan' => fn ($query) => $query->select(
                    'id',
                    'archive_record_id',
                    'borrower_id',
                    'borrowed_at',
                    'due_at',
                    'returned_at'
                ),
                'activeLoan.borrower:id,name',
                'storageBox' => fn ($query) => $query->select('id', 'storage_location_id', 'code'),
                'storageBox.location:id,name',
            ])
            ->whereHas('letter', function (Builder $query) use ($filters, $storageScoped): void {
                $query->where('status', 'close');

                if (! $storageScoped) {
                    $query->where('type', $filters['direction']);
                }

                if ($filters['search'] !== '') {
                    $search = $filters['search'];

                    $query->where(function (Builder $query) use ($search): void {
                        $query->whereLike('agenda', '%'.$search.'%')
                            ->orWhereLike('sender', '%'.$search.'%')
                            ->orWhereLike('subject', '%'.$search.'%')
                            ->orWhereLike('number', '%'.$search.'%');
                    });
                }

                if ($filters['category'] !== null) {
                    $query->where('category', $filters['category']);
                }

                if ($filters['security'] !== null) {
                    $query->where('security_classification', $filters['security']);
                }

                if ($filters['received_via'] !== null) {
                    $query->where('received_via', $filters['received_via']);
                }

                if ($filters['year'] !== null) {
                    $query->whereBetween('receipt_date', [
                        $filters['year'].'-01-01',
                        $filters['year'].'-12-31',
                    ]);
                }

                if ($filters['date_from'] !== null) {
                    $query->whereDate('receipt_date', '>=', $filters['date_from']);
                }

                if ($filters['date_to'] !== null) {
                    $query->whereDate('receipt_date', '<=', $filters['date_to']);
                }
            })
            ->when(
                $filters['unboxed'],
                fn (Builder $query) => $query->whereNull('storage_box_id')
            )
            ->when(
                $filters['storage_box_id'] !== null,
                fn (Builder $query) => $query->where('storage_box_id', $filters['storage_box_id'])
            )
            ->when(
                $filters['storage_location_id'] !== null,
                fn (Builder $query) => $query->whereHas(
                    'storageBox',
                    fn (Builder $box) => $box->where('storage_location_id', $filters['storage_location_id'])
                )
            )
            ->when(
                $filters['classification'] !== null,
                fn (Builder $query) => $query->where('classification_code', $filters['classification'])
            )
            ->when(
                $filters['status'] !== null,
                fn (Builder $query) => $this->applyStatusFilter($query, $filters['status'])
            )
            ->orderByDesc(
                Letter::query()
                    ->select('receipt_date')
                    ->whereColumn('letters.id', 'archive_records.letter_id')
                    ->limit(1)
            )
            ->orderByDesc('archive_records.id');
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{
     *     search: string,
     *     direction: string,
     *     category: string|null,
     *     classification: string|null,
     *     security: string|null,
     *     received_via: string|null,
     *     year: string|null,
     *     date_from: string|null,
     *     date_to: string|null,
     *     status: string|null,
     *     storage_location_id: int|null,
     *     storage_box_id: int|null,
     *     unboxed: bool
     * }
     */
    public static function normalize(array $input): array
    {
        $category = $input['category'] ?? null;
        $classification = $input['classification'] ?? null;
        $security = $input['security'] ?? null;
        $receivedVia = $input['received_via'] ?? null;
        $year = $input['year'] ?? null;
        $status = $input['status'] ?? null;

        return [
            'search' => is_string($input['search'] ?? null) ? trim($input['search']) : '',
            'direction' => ($input['direction'] ?? null) === 'out' ? 'out' : 'in',
            'category' => in_array($category, ['1', '2'], true) ? (string) $category : null,
            'classification' => is_string($classification) && preg_match('/^\d{3}$/', $classification) === 1
                ? $classification
                : null,
            'security' => in_array($security, ['SR', 'R', 'T', 'B'], true) ? (string) $security : null,
            'received_via' => in_array($receivedVia, ['email', 'physical', 'internal', 'other'], true)
                ? (string) $receivedVia
                : null,
            'year' => self::yearOrNull($year),
            'date_from' => self::dateOrNull($input['date_from'] ?? null),
            'date_to' => self::dateOrNull($input['date_to'] ?? null),
            'status' => in_array($status, ['active', 'loaned', 'overdue', 'disposed'], true)
                ? (string) $status
                : null,
            'storage_location_id' => self::idOrNull($input['storage_location_id'] ?? null),
            'storage_box_id' => self::idOrNull($input['storage_box_id'] ?? null),
            'unboxed' => filter_var($input['unboxed'] ?? false, FILTER_VALIDATE_BOOL),
        ];
    }

    /**
     * @param  Builder<ArchiveRecord>  $query
     */
    private function applyStatusFilter(Builder $query, string $status): void
    {
        if ($status === 'disposed') {
            $query->whereNotNull('disposed_at');

            return;
        }

        $query->whereNull('disposed_at');

        if ($status === 'active') {
            $query->whereDoesntHave('activeLoan');

            return;
        }

        if ($status === 'loaned') {
            $query->whereHas('activeLoan', fn (Builder $loan) => $loan
                ->where('due_at', '>=', today()->toDateString()));

            return;
        }

        $query->whereHas('activeLoan', fn (Builder $loan) => $loan
            ->where('due_at', '<', today()->toDateString()));
    }

    private static function yearOrNull(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $year = filter_var($value, FILTER_VALIDATE_INT);

        return $year === false || $year < 1900 || $year > 2100 ? null : (string) $year;
    }

    private static function idOrNull(mixed $value): ?int
    {
        if (! is_scalar($value)) {
            return null;
        }

        $id = filter_var($value, FILTER_VALIDATE_INT);

        return $id === false || $id < 1 ? null : $id;
    }

    private static function dateOrNull(mixed $value): ?string
    {
        if (! is_string($value) || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches) !== 1) {
            return null;
        }

        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])
            ? $value
            : null;
    }
}
