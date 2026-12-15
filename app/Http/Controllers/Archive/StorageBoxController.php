<?php

namespace App\Http\Controllers\Archive;

use App\Actions\Archive\CreateStorageBoxAction;
use App\Actions\Archive\DeleteStorageBoxAction;
use App\Actions\Archive\ListArchiveRecordsAction;
use App\Actions\Archive\UpdateStorageBoxAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStorageBoxRequest;
use App\Http\Requests\UpdateStorageBoxRequest;
use App\Models\ArchiveRecord;
use App\Models\StorageBox;
use App\Models\StorageLocation;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class StorageBoxController extends Controller
{
    /**
     * Display a box with its archive records.
     */
    public function show(
        StorageLocation $location,
        StorageBox $box,
        ListArchiveRecordsAction $list
    ): Response {
        abort_if($box->storage_location_id !== $location->id, 404);

        $archives = $list->handle(['storage_box_id' => $box->id])
            ->paginate(15)
            ->through(fn (ArchiveRecord $archive): ArchiveRecord => $archive->append('lifecycle_status'))
            ->withQueryString();

        $locationHref = route('arsip.locations.show', $location->id);

        return Inertia::render('archive/Box', [
            'breadcrumbItems' => [
                [
                    'title' => 'Arsip Surat',
                    'route' => 'arsip.index',
                ],
                [
                    'title' => $location->name,
                    'href' => $locationHref,
                ],
                [
                    'title' => $box->code,
                ],
            ],
            'location' => fn () => $location,
            'box' => fn () => $box,
            'archives' => fn () => $archives,
        ]);
    }

    /**
     * Store a new box inside a location.
     */
    public function store(
        StoreStorageBoxRequest $request,
        StorageLocation $location,
        CreateStorageBoxAction $action
    ): RedirectResponse {
        $action->handle($location, $request->validated('code'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Box arsip berhasil ditambahkan.',
        ]);

        return back();
    }

    /**
     * Update a box, optionally moving it to another location.
     */
    public function update(
        UpdateStorageBoxRequest $request,
        StorageLocation $location,
        StorageBox $box,
        UpdateStorageBoxAction $action
    ): RedirectResponse {
        abort_if($box->storage_location_id !== $location->id, 404);

        $target = StorageLocation::query()
            ->whereKey($request->validated('storage_location_id'))
            ->firstOrFail();

        $action->handle($box, $target, $request->validated('code'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Box arsip berhasil diperbarui.',
        ]);

        return to_route('arsip.boxes.show', [$target, $box]);
    }

    /**
     * Soft delete a box that no longer has records.
     */
    public function destroy(
        StorageLocation $location,
        StorageBox $box,
        DeleteStorageBoxAction $action
    ): RedirectResponse {
        abort_if($box->storage_location_id !== $location->id, 404);

        $action->handle($box);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Box arsip berhasil dihapus.',
        ]);

        return back();
    }
}
