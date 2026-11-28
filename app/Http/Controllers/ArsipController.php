<?php

namespace App\Http\Controllers;

use App\Actions\Archive\DisposeArchiveRecordAction;
use App\Actions\Archive\IssueArchiveLoanAction;
use App\Actions\Archive\ListArchiveRecordsAction;
use App\Actions\Archive\ReturnArchiveLoanAction;
use App\Actions\Archive\UpdateArchiveRecordAction;
use App\Http\Requests\DisposeArchiveRecordRequest;
use App\Http\Requests\IssueArchiveLoanRequest;
use App\Http\Requests\UpdateArchiveRecordRequest;
use App\Models\ArchiveLoan;
use App\Models\ArchiveRecord;
use App\Models\RefKdKlasifikasi;
use App\Models\StorageBox;
use App\Models\StorageLocation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArsipController extends Controller
{
    /**
     * Display the archive storage overview.
     */
    public function index(ListArchiveRecordsAction $list): Response
    {
        $unplaced = $list->handle(['unboxed' => true])
            ->paginate(15)
            ->through(fn (ArchiveRecord $archive): ArchiveRecord => $archive->append('lifecycle_status'))
            ->withQueryString();

        return Inertia::render('archive/Index', [
            'breadcrumbItems' => [
                [
                    'title' => 'Arsip Surat',
                    'route' => 'arsip.index',
                ],
            ],
            'locations' => fn () => StorageLocation::query()
                ->withCount(['boxes', 'records'])
                ->orderBy('name')
                ->get(),
            'unplaced' => fn () => $unplaced,
            'boxOptions' => fn () => $this->storageBoxes(),
        ]);
    }

    /**
     * Display every closed archive record with the shared filters.
     */
    public function records(Request $request, ListArchiveRecordsAction $list): Response
    {
        return $this->renderArchiveListing('archive/Records', [
            [
                'title' => 'Arsip Surat',
                'route' => 'arsip.index',
            ],
            [
                'title' => 'Semua Arsip',
            ],
        ], $request, $list);
    }

    /**
     * Display an archive record as read-only detail with its letter.
     */
    public function show(string $letter_id): Response
    {
        $archive = ArchiveRecord::query()
            ->whereHas('letter', fn ($query) => $query
                ->where('letter_id', $letter_id)
                ->where('status', 'close'))
            ->with([
                'letter.senderUser:id,name',
                'letter.recipients:id,letter_id,from_position_id,to_position_id,instruction,received_at,read_at',
                'letter.docs:id,letter_id,name',
                'letter.activities.user:id,name',
                'loans.borrower:id,name',
                'loans.issuedBy:id,name',
                'loans.returnedBy:id,name',
                'activeLoan.borrower:id,name',
                'storageBox.location:id,name',
                'closedByUser:id,name',
                'disposedByUser:id,name',
            ])
            ->firstOrFail()
            ->append('lifecycle_status');

        return Inertia::render('archive/Show', [
            'breadcrumbItems' => [
                [
                    'title' => 'Arsip Surat',
                    'route' => 'arsip.index',
                ],
                [
                    'title' => 'Detail Arsip',
                ],
            ],
            'archive' => fn () => $archive,
            'borrowers' => fn () => User::query()
                ->select('id', 'name')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'boxes' => fn () => $this->storageBoxes(),
        ]);
    }

    /**
     * Move the record to a storage box.
     */
    public function updateMetadata(
        UpdateArchiveRecordRequest $request,
        string $letter_id,
        UpdateArchiveRecordAction $action
    ): RedirectResponse {
        $action->handle($this->resolveArchive($letter_id), $request->validated(), $request->user());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Lokasi penyimpanan arsip berhasil diperbarui.',
        ]);

        return to_route('arsip.show', $letter_id);
    }

    /**
     * Issue the record to a borrower.
     */
    public function storeLoan(
        IssueArchiveLoanRequest $request,
        string $letter_id,
        IssueArchiveLoanAction $action
    ): RedirectResponse {
        $validated = $request->validated();

        $action->handle(
            $this->resolveArchive($letter_id),
            (int) $validated['borrower_id'],
            Carbon::parse($validated['due_at']),
            $validated['purpose'] ?? null,
            $request->user()
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Peminjaman arsip berhasil dicatat.',
        ]);

        return to_route('arsip.show', $letter_id);
    }

    /**
     * Mark a loan as returned.
     */
    public function returnLoan(
        Request $request,
        string $letter_id,
        ArchiveLoan $loan,
        ReturnArchiveLoanAction $action
    ): RedirectResponse {
        $action->handle($this->resolveArchive($letter_id), $loan, $request->user());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pengembalian arsip berhasil dicatat.',
        ]);

        return to_route('arsip.show', $letter_id);
    }

    /**
     * Permanently mark the record as disposed without deleting its data.
     */
    public function dispose(
        DisposeArchiveRecordRequest $request,
        string $letter_id,
        DisposeArchiveRecordAction $action
    ): RedirectResponse {
        $action->handle($this->resolveArchive($letter_id), $request->validated()['note'], $request->user());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Arsip ditandai sebagai dimusnahkan.',
        ]);

        return to_route('arsip.show', $letter_id);
    }

    /**
     * Stream the filtered archive list as CSV.
     */
    public function export(Request $request, ListArchiveRecordsAction $list): StreamedResponse
    {
        $filters = ListArchiveRecordsAction::normalize($request->all());
        $query = $list->handle($filters);

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'Agenda',
                'Arah',
                'Kategori',
                'Kode Klasifikasi',
                'Nama Klasifikasi',
                'Nomor Surat',
                'Pengirim',
                'Perihal',
                'Tanggal Diterima',
                'Sifat Surat',
                'Sumber Penerimaan',
                'Status',
                'Retensi Sampai',
                'Lokasi',
                'Box',
                'Tanggal Pemusnahan',
            ], ',', '"', '');

            // lazy(500) tetap memori-terbatas dan memuat relasi per chunk;
            // cursor() Eloquent mengabaikan eager loading dan memicu N+1.
            $query->lazy(500)->each(function (ArchiveRecord $record) use ($handle): void {
                $letter = $record->letter;

                fputcsv($handle, array_map(
                    fn (mixed $value): mixed => $this->csvValue($value),
                    [
                        $letter?->agenda,
                        $letter?->type,
                        $letter?->category,
                        $record->classification_code,
                        $record->classification_name,
                        $letter?->number,
                        $letter?->sender,
                        $letter?->subject,
                        $letter?->receipt_date,
                        $letter?->security_classification,
                        $letter?->received_via,
                        $record->lifecycleStatus(),
                        $record->retention_until?->toDateString(),
                        $record->storageBox?->location?->name,
                        $record->storageBox?->code,
                        $record->disposed_at?->toDateString(),
                    ]
                ), ',', '"', '');
            });

            fclose($handle);
        }, 'arsip-surat-'.now()->format('Ymd').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Render a bounded printable view with the same filters.
     */
    public function print(Request $request, ListArchiveRecordsAction $list): Response
    {
        $filters = ListArchiveRecordsAction::normalize($request->all());
        $query = $list->handle($filters);

        $total = (clone $query)->count();
        $archives = $query->limit(2000)->get()->each->append('lifecycle_status');

        return Inertia::render('archive/Print', [
            'filters' => fn () => $filters,
            'archives' => fn () => $archives,
            'total' => fn () => $total,
            'truncated' => fn () => $total > 2000,
            'printedAt' => fn () => now()->toIso8601String(),
            'scopeLabel' => fn () => $this->scopeLabel($filters),
        ]);
    }

    /**
     * @param  array<int, array<string, string>>  $breadcrumbItems
     */
    private function renderArchiveListing(
        string $component,
        array $breadcrumbItems,
        Request $request,
        ListArchiveRecordsAction $list
    ): Response {
        $filters = ListArchiveRecordsAction::normalize($request->all());

        $archives = $list->handle($filters)
            ->paginate(15)
            ->through(fn (ArchiveRecord $archive): ArchiveRecord => $archive->append('lifecycle_status'))
            ->withQueryString();

        return Inertia::render($component, [
            'breadcrumbItems' => $breadcrumbItems,
            'archives' => fn () => $archives,
            'filters' => fn () => $filters,
            'classifications' => fn () => RefKdKlasifikasi::query()
                ->select('kode', 'nama')
                ->where('is_active', true)
                ->orderBy('kode')
                ->get(),
        ]);
    }

    /**
     * @return Collection<int, StorageBox>
     */
    private function storageBoxes(): Collection
    {
        return StorageBox::query()
            ->with('location:id,name')
            ->orderBy('code')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function scopeLabel(array $filters): ?string
    {
        if ($filters['storage_box_id'] !== null) {
            $box = StorageBox::query()
                ->with('location:id,name')
                ->whereKey($filters['storage_box_id'])
                ->first();

            if ($box === null) {
                return null;
            }

            return $box->location === null
                ? $box->code
                : $box->location->name.' / '.$box->code;
        }

        if ($filters['storage_location_id'] !== null) {
            return StorageLocation::query()->whereKey($filters['storage_location_id'])->value('name');
        }

        return null;
    }

    /**
     * Cegah formula injection saat CSV dibuka di spreadsheet.
     */
    private function csvValue(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }

    /**
     * Resolve a closed record by its letter ULID.
     */
    private function resolveArchive(string $letterId): ArchiveRecord
    {
        return ArchiveRecord::query()
            ->whereHas('letter', fn ($query) => $query
                ->where('letter_id', $letterId)
                ->where('status', 'close'))
            ->firstOrFail();
    }
}
