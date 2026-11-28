<?php

use App\Actions\Archive\ListArchiveRecordsAction;
use App\Actions\Archive\RegisterArchiveRecordAction;
use App\Actions\Archive\UpdateArchiveRecordAction;
use App\Models\ArchiveRecord;
use App\Models\Letter;
use App\Models\LetterActivity;
use App\Models\StorageBox;
use App\Models\StorageLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

function storageQueryUserWith(string ...$permissions): User
{
    $user = User::factory()->create();

    foreach ($permissions as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission));
    }

    return $user;
}

function storageQueryAgenda(): string
{
    static $sequence = 0;
    $sequence++;

    return $sequence.'/005/2026';
}

/**
 * @param  array<string, mixed>  $attributes
 */
function storageQueryLetter(string $agenda, array $attributes = []): Letter
{
    return Letter::create(array_merge([
        'letter_id' => (string) Str::ulid(),
        'sender' => 'Dinas Arsip',
        'number' => '001/ARS/2026',
        'date' => '2026-01-05',
        'receipt_date' => '2026-01-06',
        'subject' => 'Surat Arsip',
        'category' => '1',
        'security_classification' => 'B',
        'received_via' => 'physical',
        'agenda' => $agenda,
        'type' => 'in',
        'status' => 'close',
        'created_by' => User::factory()->create()->id,
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function storageQueryRecord(array $attributes = []): ArchiveRecord
{
    return app(RegisterArchiveRecordAction::class)
        ->handle(storageQueryLetter(storageQueryAgenda(), $attributes), null, null);
}

/**
 * @return array{0: StorageLocation, 1: StorageBox, 2: ArchiveRecord}
 */
function storageQueryPlacement(string $locationName, string $boxCode): array
{
    $location = StorageLocation::create(['name' => $locationName]);
    $box = StorageBox::create(['storage_location_id' => $location->id, 'code' => $boxCode]);
    $record = app(RegisterArchiveRecordAction::class)
        ->handle(storageQueryLetter(storageQueryAgenda()), null, null);
    $record->update(['storage_box_id' => $box->id]);

    return [$location, $box, $record->refresh()];
}

it('moves a record to a box and writes an audit row', function () {
    $user = storageQueryUserWith('arsip.edit');
    $location = StorageLocation::create(['name' => 'Ruang 1']);
    $box = StorageBox::create(['storage_location_id' => $location->id, 'code' => 'BOX-1']);
    $record = storageQueryRecord();

    $this->actingAs($user)->patch(route('arsip.metadata.update', $record->letter->letter_id), [
        'storage_box_id' => $box->id,
    ])->assertRedirect();

    expect($record->fresh()->storage_box_id)->toBe($box->id);
    $activity = LetterActivity::where('action', 'archive_storage_moved')->sole();
    expect($activity->changes['new']['box'])->toBe('BOX-1')
        ->and($activity->changes['new']['location'])->toBe('Ruang 1');
});

it('rejects moving to a soft-deleted box', function () {
    $user = storageQueryUserWith('arsip.edit');
    $location = StorageLocation::create(['name' => 'Ruang 1']);
    $box = StorageBox::create(['storage_location_id' => $location->id, 'code' => 'BOX-1']);
    $box->delete();
    $record = storageQueryRecord();

    $this->actingAs($user)->patch(route('arsip.metadata.update', $record->letter->letter_id), [
        'storage_box_id' => $box->id,
    ])->assertSessionHasErrors('storage_box_id');

    expect($record->fresh()->storage_box_id)->toBeNull();
});

it('rejects an unknown or non-integer storage box id', function () {
    $user = storageQueryUserWith('arsip.edit');
    $record = storageQueryRecord();

    $this->actingAs($user)->patch(route('arsip.metadata.update', $record->letter->letter_id), [
        'storage_box_id' => 999999,
    ])->assertSessionHasErrors('storage_box_id');

    $this->actingAs($user)->patch(route('arsip.metadata.update', $record->letter->letter_id), [
        'storage_box_id' => 'bukan-angka',
    ])->assertSessionHasErrors('storage_box_id');

    expect($record->fresh()->storage_box_id)->toBeNull();
});

it('rejects a soft-deleted box inside the update action', function () {
    $user = storageQueryUserWith('arsip.edit');
    $location = StorageLocation::create(['name' => 'Ruang 1']);
    $box = StorageBox::create(['storage_location_id' => $location->id, 'code' => 'BOX-1']);
    $record = storageQueryRecord();
    $box->delete();

    try {
        app(UpdateArchiveRecordAction::class)->handle($record, ['storage_box_id' => $box->id], $user);
        $this->fail('The action accepted a soft-deleted box.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('storage_box_id');
    }

    expect($record->fresh()->storage_box_id)->toBeNull();
});

it('scopes CSV and print to a location or box without leaking other records', function () {
    $user = storageQueryUserWith('arsip.index');
    [$locationA, $boxA, $recordA] = storageQueryPlacement('Ruang A', 'BOX-A');
    [$locationB, $boxB, $recordB] = storageQueryPlacement('Ruang B', 'BOX-B');

    $csv = $this->actingAs($user)->get(route('arsip.export', ['storage_box_id' => $boxA->id]))
        ->streamedContent();
    expect($csv)->toContain($recordA->letter->agenda)
        ->and($csv)->not->toContain($recordB->letter->agenda)
        ->and($csv)->toContain('Ruang A')
        ->and($csv)->toContain('BOX-A');

    $this->actingAs($user)->get(route('arsip.print', ['storage_box_id' => $boxA->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('archive/Print')
            ->has('archives', 1)
            ->where('archives.0.id', $recordA->id)
            ->where('scopeLabel', 'Ruang A / BOX-A')
        );

    $this->actingAs($user)->get(route('arsip.print', ['storage_location_id' => $locationB->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('archive/Print')
            ->has('archives', 1)
            ->where('archives.0.id', $recordB->id)
            ->where('scopeLabel', 'Ruang B')
        );
});

it('keeps the unscoped export complete', function () {
    $user = storageQueryUserWith('arsip.index');
    [, , $recordA] = storageQueryPlacement('Ruang A', 'BOX-A');
    [, , $recordB] = storageQueryPlacement('Ruang B', 'BOX-B');

    $csv = $this->actingAs($user)->get(route('arsip.export'))->streamedContent();

    expect($csv)->toContain($recordA->letter->agenda)
        ->and($csv)->toContain($recordB->letter->agenda);
});

it('renders the all-records page with its storage relations', function () {
    $user = storageQueryUserWith('arsip.index');
    [$locationA, $boxA, $recordA] = storageQueryPlacement('Ruang A', 'BOX-A');
    [$locationB, $boxB, $recordB] = storageQueryPlacement('Ruang B', 'BOX-B');

    $this->actingAs($user)->get(route('arsip.records'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('archive/Records', false) // shortcut: Records.vue lands in Task 7
            ->has('archives.data', 2)
            ->where('archives.data.0.id', $recordB->id)
            ->where('archives.data.0.storage_box.code', 'BOX-B')
            ->where('archives.data.0.storage_box.location.name', 'Ruang B')
            ->where('archives.data.1.id', $recordA->id)
        );
});

it('filters the list by storage location', function () {
    $user = storageQueryUserWith('arsip.index');
    [$locationA, , $recordA] = storageQueryPlacement('Ruang A', 'BOX-A');
    storageQueryPlacement('Ruang B', 'BOX-B');

    $this->actingAs($user)->get(route('arsip.records', ['storage_location_id' => $locationA->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('archives.data', 1)
            ->where('archives.data.0.id', $recordA->id)
        );
});

it('includes outgoing records in storage-scoped and unplaced queries', function () {
    $user = storageQueryUserWith('arsip.index');
    $location = StorageLocation::create(['name' => 'Ruang A']);
    $box = StorageBox::create(['storage_location_id' => $location->id, 'code' => 'BOX-A']);
    $boxed = storageQueryRecord(['type' => 'out']);
    $boxed->update(['storage_box_id' => $box->id]);
    $unplaced = storageQueryRecord(['type' => 'out']);

    $this->actingAs($user)->get(route('arsip.boxes.show', [$location, $box]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('archives.data', 1)
            ->where('archives.data.0.id', $boxed->id)
        );

    $csv = $this->actingAs($user)
        ->get(route('arsip.export', ['storage_box_id' => $box->id]))
        ->streamedContent();
    expect($csv)->toContain($boxed->letter->agenda);

    $this->actingAs($user)->get(route('arsip.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('unplaced.data', 1)
            ->where('unplaced.data.0.id', $unplaced->id)
        );
});

it('normalizes storage filters and lists unboxed records', function () {
    expect(ListArchiveRecordsAction::normalize([
        'storage_location_id' => '3',
        'storage_box_id' => '4',
        'unboxed' => 'true',
    ]))->toMatchArray([
        'storage_location_id' => 3,
        'storage_box_id' => 4,
        'unboxed' => true,
    ]);

    expect(ListArchiveRecordsAction::normalize([
        'storage_location_id' => 'abc',
        'storage_box_id' => '0',
    ]))->toMatchArray([
        'storage_location_id' => null,
        'storage_box_id' => null,
        'unboxed' => false,
    ]);

    [, , $boxed] = storageQueryPlacement('Ruang A', 'BOX-A');
    $unboxed = storageQueryRecord();

    $ids = app(ListArchiveRecordsAction::class)
        ->handle(ListArchiveRecordsAction::normalize(['unboxed' => '1']))
        ->pluck('id')
        ->all();

    expect($ids)->toBe([$unboxed->id])
        ->and($ids)->not->toContain($boxed->id);
});

it('guards records, export, print, and move with permissions', function () {
    $outsider = User::factory()->create();
    $location = StorageLocation::create(['name' => 'Ruang 1']);
    $box = StorageBox::create(['storage_location_id' => $location->id, 'code' => 'BOX-1']);
    $record = storageQueryRecord();

    $this->actingAs($outsider)->get(route('arsip.records'))->assertForbidden();
    $this->actingAs($outsider)->get(route('arsip.export'))->assertForbidden();
    $this->actingAs($outsider)->get(route('arsip.print'))->assertForbidden();

    $this->actingAs($outsider)
        ->patch(route('arsip.metadata.update', $record->letter->letter_id), [
            'storage_box_id' => $box->id,
        ])
        ->assertForbidden();

    expect($record->fresh()->storage_box_id)->toBeNull();
});
