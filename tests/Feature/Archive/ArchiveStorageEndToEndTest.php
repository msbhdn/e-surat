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

function storageE2eUserWith(string ...$permissions): User
{
    $user = User::factory()->create(['is_active' => true]);

    foreach ($permissions as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission));
    }

    return $user;
}

function storageE2eRecord(string $agenda): ArchiveRecord
{
    $letter = Letter::create([
        'letter_id' => (string) Str::ulid(),
        'sender' => 'Dinas Arsip',
        'number' => '001/ARS/2026',
        'date' => '2026-01-05',
        'receipt_date' => '2026-01-06',
        'subject' => 'Surat arsip end to end',
        'category' => '1',
        'security_classification' => 'B',
        'received_via' => 'physical',
        'agenda' => $agenda,
        'type' => 'in',
        'status' => 'close',
        'created_by' => User::factory()->create()->id,
    ]);

    return ArchiveRecord::create(['letter_id' => $letter->id]);
}

it('manages the archive storage hierarchy end to end', function () {
    $user = storageE2eUserWith('arsip.index', 'arsip.show', 'arsip.store', 'arsip.edit', 'arsip.delete');

    $this->actingAs($user)->post(route('arsip.locations.store'), ['name' => 'Ruang Arsip'])
        ->assertRedirect();
    $location = StorageLocation::sole();

    $this->actingAs($user)->post(route('arsip.boxes.store', $location), ['code' => 'BOX-1'])
        ->assertRedirect();
    $box = StorageBox::sole();

    $record = storageE2eRecord('1/005/2026');

    $this->actingAs($user)->get(route('arsip.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('unplaced.data', 1)
            ->where('unplaced.data.0.id', $record->id)
        );

    $this->actingAs($user)->patch(route('arsip.metadata.update', $record->letter->letter_id), [
        'storage_box_id' => $box->id,
    ])->assertRedirect();

    expect($record->fresh()->storage_box_id)->toBe($box->id);

    $this->actingAs($user)->get(route('arsip.locations.show', $location))
        ->assertInertia(fn (Assert $page) => $page
            ->where('location.boxes.0.code', 'BOX-1')
            ->where('location.boxes.0.records_count', 1)
        );

    $newLocation = StorageLocation::create(['name' => 'Ruang Baru']);
    $this->actingAs($user)->patch(route('arsip.boxes.update', [$location, $box]), [
        'code' => 'BOX-1',
        'storage_location_id' => $newLocation->id,
    ])->assertRedirect(route('arsip.boxes.show', [$newLocation, $box]));

    expect($box->fresh()->storage_location_id)->toBe($newLocation->id);

    $otherLocation = StorageLocation::create(['name' => 'Ruang Lain']);
    $otherBox = StorageBox::create(['storage_location_id' => $otherLocation->id, 'code' => 'BOX-2']);
    $otherRecord = storageE2eRecord('2/005/2026');
    $otherRecord->update(['storage_box_id' => $otherBox->id]);

    $csv = $this->actingAs($user)
        ->get(route('arsip.export', ['storage_location_id' => $newLocation->id]))
        ->streamedContent();

    expect($csv)->toContain($record->letter->agenda)
        ->and($csv)->toContain('Ruang Baru')
        ->and($csv)->toContain('BOX-1')
        ->and($csv)->not->toContain($otherRecord->letter->agenda);

    $this->actingAs($user)->get(route('arsip.print', ['storage_location_id' => $newLocation->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('archives', 1)
            ->where('archives.0.id', $record->id)
            ->where('scopeLabel', 'Ruang Baru')
        );

    $this->actingAs($user)->delete(route('arsip.boxes.destroy', [$newLocation, $box]))
        ->assertSessionHasErrors('storage_box');
    $this->actingAs($user)->delete(route('arsip.locations.destroy', $newLocation))
        ->assertSessionHasErrors('storage_location');

    expect($record->fresh()->storage_box_id)->toBe($box->id);

    $viewer = storageE2eUserWith('arsip.index');

    $this->actingAs($viewer)->post(route('arsip.locations.store'), ['name' => 'Ruang Terlarang'])
        ->assertForbidden();
    $this->actingAs($viewer)->delete(route('arsip.boxes.destroy', [$newLocation, $box]))
        ->assertForbidden();
});
