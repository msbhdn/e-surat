<?php

namespace App\Http\Controllers;

use App\Actions\Archive\ListArchiveRecordsAction;
use App\Models\ArchiveRecord;
use App\Models\RefKdKlasifikasi;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArsipController extends Controller
{
    /**
     * Display a listing of closed archive records.
     */
    public function index(Request $request, ListArchiveRecordsAction $list): Response
    {
        $filters = ListArchiveRecordsAction::normalize($request->all());

        $archives = $list->handle($filters)
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('archive/Index', [
            'breadcrumbItems' => [
                [
                    'title' => 'Arsip Surat',
                    'route' => 'arsip.index',
                ],
            ],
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
                'closedByUser:id,name',
                'disposedByUser:id,name',
            ])
            ->firstOrFail();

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
        ]);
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

                fputcsv($handle, [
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
                    $record->storage_location,
                    $record->box_number,
                    $record->disposed_at?->toDateString(),
                ], ',', '"', '');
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
        $archives = $query->limit(2000)->get();

        return Inertia::render('archive/Print', [
            'filters' => fn () => $filters,
            'archives' => fn () => $archives,
            'total' => fn () => $total,
            'truncated' => fn () => $total > 2000,
            'printedAt' => fn () => now()->toIso8601String(),
        ]);
    }
}
