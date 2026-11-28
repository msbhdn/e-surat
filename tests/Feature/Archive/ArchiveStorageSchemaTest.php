<?php

use App\Actions\Archive\MigrateLegacyArchiveStorageAction;
use App\Actions\Archive\RegisterArchiveRecordAction;
use App\Models\ArchiveRecord;
use App\Models\Letter;
use App\Models\LetterActivity;
use App\Models\StorageBox;
use App\Models\StorageLocation;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function storageSchemaRecord(): ArchiveRecord
{
    $creator = User::factory()->create();
    $letter = Letter::create([
        'letter_id' => (string) Str::ulid(),
        'sender' => 'Dinas Arsip',
        'date' => now()->toDateString(),
        'receipt_date' => now()->toDateString(),
        'subject' => 'Legacy storage',
        'category' => '1',
        'agenda' => '1/005/2026',
        'type' => 'in',
        'status' => 'close',
        'created_by' => $creator->id,
    ]);

    return app(RegisterArchiveRecordAction::class)->handle($letter);
}

function storageSchemaAddLegacyColumns(): void
{
    Schema::table('archive_records', function (Blueprint $table) {
        $table->string('storage_location')->nullable();
        $table->string('box_number')->nullable();
    });
}

function storageSchemaDropLegacyColumns(): void
{
    Schema::table('archive_records', function (Blueprint $table) {
        $table->dropColumn(['storage_location', 'box_number']);
    });
}

it('creates storage tables and replaces the legacy archive storage columns', function () {
    expect(Schema::hasTable('storage_locations'))->toBeTrue()
        ->and(Schema::hasTable('storage_boxes'))->toBeTrue()
        ->and(Schema::hasColumn('archive_records', 'storage_box_id'))->toBeTrue()
        ->and(Schema::hasColumn('archive_records', 'storage_location'))->toBeFalse()
        ->and(Schema::hasColumn('archive_records', 'box_number'))->toBeFalse();
});

it('backfills legacy strings idempotently', function () {
    storageSchemaAddLegacyColumns();

    $record = storageSchemaRecord();
    DB::table('archive_records')->where('id', $record->id)->update([
        'storage_location' => 'Ruang Arsip',
        'box_number' => 'BOX-01',
    ]);

    app(MigrateLegacyArchiveStorageAction::class)->handle();
    app(MigrateLegacyArchiveStorageAction::class)->handle();

    $record->refresh();
    $box = StorageBox::with('location')->findOrFail($record->storage_box_id);

    expect(StorageLocation::count())->toBe(1)
        ->and(StorageBox::count())->toBe(1)
        ->and($box->code)->toBe('BOX-01')
        ->and($box->location->name)->toBe('Ruang Arsip');

    storageSchemaDropLegacyColumns();
});

it('creates a placeholder box when a location has no box number', function () {
    storageSchemaAddLegacyColumns();

    $record = storageSchemaRecord();
    DB::table('archive_records')->where('id', $record->id)->update(['storage_location' => 'Ruang Khusus']);

    app(MigrateLegacyArchiveStorageAction::class)->handle();

    $record->refresh();
    $box = StorageBox::with('location')->findOrFail($record->storage_box_id);

    expect($box->location->name)->toBe('Ruang Khusus')
        ->and($box->code)->toBe('TANPA-BOX');

    storageSchemaDropLegacyColumns();
});

it('creates a fallback location when only a box number exists', function () {
    storageSchemaAddLegacyColumns();

    $record = storageSchemaRecord();
    DB::table('archive_records')->where('id', $record->id)->update(['box_number' => 'BOX-X']);

    app(MigrateLegacyArchiveStorageAction::class)->handle();

    $record->refresh();
    $box = StorageBox::with('location')->findOrFail($record->storage_box_id);

    expect($box->location->name)->toBe('Tanpa Lokasi')
        ->and($box->code)->toBe('BOX-X');

    storageSchemaDropLegacyColumns();
});

it('is a no-op when the legacy columns are absent', function () {
    $record = storageSchemaRecord();

    app(MigrateLegacyArchiveStorageAction::class)->handle();

    expect(StorageLocation::count())->toBe(0)
        ->and(StorageBox::count())->toBe(0)
        ->and($record->refresh()->storage_box_id)->toBeNull();
});

it('skips rows whose legacy values are blank', function () {
    storageSchemaAddLegacyColumns();

    $record = storageSchemaRecord();
    DB::table('archive_records')->where('id', $record->id)->update([
        'storage_location' => '   ',
        'box_number' => ' ',
    ]);

    app(MigrateLegacyArchiveStorageAction::class)->handle();

    expect(StorageLocation::count())->toBe(0)
        ->and(StorageBox::count())->toBe(0)
        ->and($record->refresh()->storage_box_id)->toBeNull();

    storageSchemaDropLegacyColumns();
});

it('links records through the storage relations', function () {
    storageSchemaAddLegacyColumns();

    $record = storageSchemaRecord();
    DB::table('archive_records')->where('id', $record->id)->update([
        'storage_location' => 'Ruang Arsip',
        'box_number' => 'BOX-01',
    ]);

    app(MigrateLegacyArchiveStorageAction::class)->handle();

    $record->refresh();
    $location = StorageLocation::query()->sole();
    $box = StorageBox::query()->sole();

    expect($record->storageBox->is($box))->toBeTrue()
        ->and($location->boxes->contains($box))->toBeTrue()
        ->and($location->records->contains($record))->toBeTrue()
        ->and($box->records->contains($record))->toBeTrue();

    storageSchemaDropLegacyColumns();
});

it('does not touch timestamps, disposal, or activity rows', function () {
    storageSchemaAddLegacyColumns();

    $record = storageSchemaRecord();
    DB::table('archive_records')->where('id', $record->id)->update([
        'storage_location' => 'Ruang Arsip',
        'box_number' => 'BOX-01',
        'disposed_at' => '2026-02-01 00:00:00',
    ]);
    $before = DB::table('archive_records')->find($record->id);

    app(MigrateLegacyArchiveStorageAction::class)->handle();

    $after = DB::table('archive_records')->find($record->id);

    expect($after->updated_at)->toBe($before->updated_at)
        ->and($after->disposed_at)->toBe($before->disposed_at)
        ->and($after->storage_box_id)->not->toBeNull()
        ->and(LetterActivity::query()->count())->toBe(0);

    storageSchemaDropLegacyColumns();
});
