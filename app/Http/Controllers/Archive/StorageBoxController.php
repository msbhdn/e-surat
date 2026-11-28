<?php

namespace App\Http\Controllers\Archive;

use App\Actions\Archive\CreateStorageBoxAction;
use App\Actions\Archive\DeleteStorageBoxAction;
use App\Actions\Archive\UpdateStorageBoxAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStorageBoxRequest;
use App\Http\Requests\UpdateStorageBoxRequest;
use App\Models\StorageBox;
use App\Models\StorageLocation;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class StorageBoxController extends Controller
{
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

        $action->handle(
            $box,
            StorageLocation::findOrFail($request->validated('storage_location_id')),
            $request->validated('code'),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Box arsip berhasil diperbarui.',
        ]);

        // shortcut: back() until arsip.boxes.show exists (Task 5); then redirect to [$target, $locked]
        return back();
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
