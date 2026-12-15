<?php

use App\Actions\Archive\CreateStorageBoxAction;
use App\Models\ArchiveRecord;
use App\Models\Letter;
use App\Models\StorageBox;
use App\Models\StorageLocation;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

function storageBoxUserWith(string ...$permissions): User
{
    $user = User::factory()->create(['is_active' => true]);

    foreach ($permissions as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission));
    }

    return $user;
}

function storageBoxRecord(StorageBox $box): ArchiveRecord
{
    $letter = Letter::create([
        'letter_id' => (string) Str::ulid(),
        'sender' => 'Dinas Arsip',
        'date' => now()->toDateString(),
        'receipt_date' => now()->toDateString(),
        'subject' => 'Arsip dalam box',
        'category' => '1',
        'agenda' => '1/005/2026',
        'type' => 'in',
        'status' => 'close',
        'created_by' => User::factory()->create()->id,
    ]);

    return ArchiveRecord::create([
        'letter_id' => $letter->id,
        'storage_box_id' => $box->id,
    ]);
}

it('creates a box and enforces code uniqueness per location', function () {
    $user = storageBoxUserWith('arsip.store');
    $first = StorageLocation::create(['name' => 'Ruang 1']);
    $second = StorageLocation::create(['name' => 'Ruang 2']);

    $this->actingAs($user)->post(route('arsip.boxes.store', $first), ['code' => 'BOX-1'])
        ->assertRedirect();
    $this->actingAs($user)->post(route('arsip.boxes.store', $second), ['code' => 'BOX-1'])
        ->assertRedirect();
    $this->actingAs($user)->post(route('arsip.boxes.store', $first), ['code' => 'BOX-1'])
        ->assertSessionHasErrors('code');

    expect(StorageBox::count())->toBe(2);
});

it('moves a box to another location and keeps its records attached', function () {
    $user = storageBoxUserWith('arsip.edit');
    $from = StorageLocation::create(['name' => 'Ruang 1']);
    $to = StorageLocation::create(['name' => 'Ruang 2']);
    $box = StorageBox::create(['storage_location_id' => $from->id, 'code' => 'BOX-1']);
    $record = storageBoxRecord($box);

    $this->actingAs($user)->patch(route('arsip.boxes.update', [$from, $box]), [
        'code' => 'BOX-9',
        'storage_location_id' => $to->id,
    ])->assertRedirect(route('arsip.boxes.show', [$to, $box]));

    $box->refresh();
    expect($box->storage_location_id)->toBe($to->id)
        ->and($box->code)->toBe('BOX-9')
        ->and($record->fresh()->storage_box_id)->toBe($box->id);
});

it('rejects deleting a box that still has records', function () {
    $user = storageBoxUserWith('arsip.delete');
    $location = StorageLocation::create(['name' => 'Ruang 1']);
    $box = StorageBox::create(['storage_location_id' => $location->id, 'code' => 'BOX-1']);
    storageBoxRecord($box);

    $this->actingAs($user)->delete(route('arsip.boxes.destroy', [$location, $box]))
        ->assertSessionHasErrors('storage_box');

    expect($box->fresh()->deleted_at)->toBeNull();
});

it('soft deletes an empty box and rejects destroying a box outside the route location', function () {
    $user = storageBoxUserWith('arsip.delete');
    $one = StorageLocation::create(['name' => 'Ruang 1']);
    $two = StorageLocation::create(['name' => 'Ruang 2']);
    $box = StorageBox::create(['storage_location_id' => $one->id, 'code' => 'BOX-1']);

    $this->actingAs($user)->delete(route('arsip.boxes.destroy', [$two, $box]))
        ->assertNotFound();

    $this->actingAs($user)->delete(route('arsip.boxes.destroy', [$one, $box]))
        ->assertRedirect();

    expect(StorageBox::withTrashed()->find($box->id)->deleted_at)->not->toBeNull()
        ->and(StorageBox::count())->toBe(0);
});

it('returns 404 when the box does not belong to the route location', function () {
    $user = storageBoxUserWith('arsip.edit');
    $one = StorageLocation::create(['name' => 'Ruang 1']);
    $two = StorageLocation::create(['name' => 'Ruang 2']);
    $box = StorageBox::create(['storage_location_id' => $one->id, 'code' => 'BOX-1']);

    $this->actingAs($user)->patch(route('arsip.boxes.update', [$two, $box]), [
        'code' => 'BOX-2',
        'storage_location_id' => $two->id,
    ])->assertNotFound();
});

it('refuses to create a box inside a soft-deleted location', function () {
    $location = StorageLocation::create(['name' => 'Ruang 1']);
    $location->delete();

    expect(fn () => app(CreateStorageBoxAction::class)->handle($location, 'BOX-X'))
        ->toThrow(ModelNotFoundException::class);

    expect(StorageBox::withTrashed()->count())->toBe(0);
});
