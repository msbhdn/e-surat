<?php

use App\Models\ArchiveRecord;
use App\Models\Letter;
use App\Models\StorageBox;
use App\Models\StorageLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

function storagePageUserWith(string ...$permissions): User
{
    $user = User::factory()->create(['is_active' => true]);

    foreach ($permissions as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission));
    }

    return $user;
}

function storagePageRecord(?StorageBox $box = null): ArchiveRecord
{
    static $sequence = 0;
    $sequence++;

    $letter = Letter::create([
        'letter_id' => (string) Str::ulid(),
        'sender' => 'Dinas Arsip',
        'date' => now()->toDateString(),
        'receipt_date' => now()->toDateString(),
        'subject' => 'Arsip penyimpanan',
        'category' => '1',
        'agenda' => $sequence.'/005/2026',
        'type' => 'in',
        'status' => 'close',
        'created_by' => User::factory()->create()->id,
    ]);

    return ArchiveRecord::create([
        'letter_id' => $letter->id,
        'storage_box_id' => $box?->id,
    ]);
}

it('renders the storage overview with locations and unplaced records', function () {
    $viewer = storagePageUserWith('arsip.index');
    $location = StorageLocation::create(['name' => 'Ruang 1']);
    $box = StorageBox::create(['storage_location_id' => $location->id, 'code' => 'BOX-1']);
    storagePageRecord($box);
    $unplaced = storagePageRecord();

    $this->actingAs($viewer)->get(route('arsip.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('archive/Index')
            ->has('locations', 1)
            ->where('locations.0.name', 'Ruang 1')
            ->where('locations.0.boxes_count', 1)
            ->where('locations.0.records_count', 1)
            ->has('unplaced.data', 1)
            ->where('unplaced.data.0.id', $unplaced->id)
            ->has('boxOptions', 1)
            ->where('boxOptions.0.code', 'BOX-1')
            ->where('boxOptions.0.location.name', 'Ruang 1')
        );
});

it('renders a location with boxes and a box with its records', function () {
    $viewer = storagePageUserWith('arsip.index');
    $location = StorageLocation::create(['name' => 'Ruang 1']);
    $box = StorageBox::create(['storage_location_id' => $location->id, 'code' => 'BOX-1']);
    $record = storagePageRecord($box);

    $this->actingAs($viewer)->get(route('arsip.locations.show', $location))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('archive/Location', false) // shortcut: Location.vue lands in Task 7
            ->where('location.name', 'Ruang 1')
            ->has('location.boxes', 1)
            ->where('location.boxes.0.code', 'BOX-1')
        );

    $this->actingAs($viewer)->get(route('arsip.boxes.show', [$location, $box]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('archive/Box', false) // shortcut: Box.vue lands in Task 7
            ->has('archives.data', 1)
            ->where('archives.data.0.id', $record->id)
        );
});

it('returns 404 for a box outside the route location and guards reads with arsip.index', function () {
    $locationA = StorageLocation::create(['name' => 'A']);
    $locationB = StorageLocation::create(['name' => 'B']);
    $box = StorageBox::create(['storage_location_id' => $locationA->id, 'code' => 'BOX-1']);

    $this->actingAs(User::factory()->create())->get(route('arsip.index'))->assertForbidden();
    $this->actingAs(storagePageUserWith('arsip.index'))
        ->get(route('arsip.boxes.show', [$locationB, $box]))->assertNotFound();
});
