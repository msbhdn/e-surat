<?php

namespace App\Http\Controllers\Archive;

use App\Actions\Archive\CreateStorageLocationAction;
use App\Actions\Archive\DeleteStorageLocationAction;
use App\Actions\Archive\UpdateStorageLocationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStorageLocationRequest;
use App\Http\Requests\UpdateStorageLocationRequest;
use App\Models\StorageLocation;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class StorageLocationController extends Controller
{
    /**
     * Store a new storage location.
     */
    public function store(StoreStorageLocationRequest $request, CreateStorageLocationAction $action): RedirectResponse
    {
        $action->handle($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Lokasi arsip berhasil ditambahkan.',
        ]);

        return back();
    }

    /**
     * Update an existing storage location.
     */
    public function update(
        UpdateStorageLocationRequest $request,
        StorageLocation $location,
        UpdateStorageLocationAction $action
    ): RedirectResponse {
        $action->handle($location, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Lokasi arsip berhasil diperbarui.',
        ]);

        return back();
    }

    /**
     * Soft delete a storage location that no longer has boxes.
     */
    public function destroy(StorageLocation $location, DeleteStorageLocationAction $action): RedirectResponse
    {
        $action->handle($location);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Lokasi arsip berhasil dihapus.',
        ]);

        return back();
    }
}
