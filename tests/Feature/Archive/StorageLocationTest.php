<?php

use App\Models\StorageBox;
use App\Models\StorageLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

function storageLocationUserWith(string ...$permissions): User
{
    $user = User::factory()->create(['is_active' => true]);

    foreach ($permissions as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission));
    }

    return $user;
}

it('creates updates and soft deletes a storage location', function () {
    $user = storageLocationUserWith('arsip.store', 'arsip.edit', 'arsip.delete');

    $this->actingAs($user)->post(route('arsip.locations.store'), ['name' => 'Ruang Arsip Lantai 2'])
        ->assertRedirect();
    $location = StorageLocation::sole();
    expect($location->name)->toBe('Ruang Arsip Lantai 2');

    $this->actingAs($user)->patch(route('arsip.locations.update', $location), ['name' => 'Ruang Arsip Lantai 3'])
        ->assertRedirect();
    expect($location->fresh()->name)->toBe('Ruang Arsip Lantai 3');

    $this->actingAs($user)->patch(route('arsip.locations.update', $location), ['name' => 'Ruang Arsip Lantai 3'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->actingAs($user)->delete(route('arsip.locations.destroy', $location))
        ->assertRedirect(route('arsip.index'));
    $this->assertSoftDeleted($location);
});

it('rejects deleting a location that still has a box', function () {
    $user = storageLocationUserWith('arsip.delete');
    $location = StorageLocation::create(['name' => 'Ruang 1']);
    StorageBox::create(['storage_location_id' => $location->id, 'code' => 'BOX-1']);

    $this->actingAs($user)->delete(route('arsip.locations.destroy', $location))
        ->assertSessionHasErrors('storage_location');

    expect($location->fresh()->deleted_at)->toBeNull();
});

it('validates an active unique name and permissions', function () {
    StorageLocation::create(['name' => 'Ruang 1']);
    $user = storageLocationUserWith('arsip.store');

    $this->actingAs($user)->post(route('arsip.locations.store'), ['name' => 'Ruang 1'])
        ->assertSessionHasErrors('name');

    StorageLocation::where('name', 'Ruang 1')->sole()->delete();

    $this->actingAs($user)->post(route('arsip.locations.store'), ['name' => 'Ruang 1'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->actingAs(User::factory()->create())
        ->post(route('arsip.locations.store'), ['name' => 'Ruang 2'])
        ->assertForbidden();
});
