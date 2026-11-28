<?php

use App\Actions\Archive\MigrateLegacyArchiveStorageAction;
use App\Actions\Archive\RegisterArchiveRecordAction;
use App\Models\ArchiveRecord;
use App\Models\Letter;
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

it('creates storage tables and replaces the legacy archive storage columns', function () {
    expect(Schema::hasTable('storage_locations'))->toBeTrue()
        ->and(Schema::hasTable('storage_boxes'))->toBeTrue()
        ->and(Schema::hasColumn('archive_records', 'storage_box_id'))->toBeTrue()
        ->and(Schema::hasColumn('archive_records', 'storage_location'))->toBeFalse()
        ->and(Schema::hasColumn('archive_records', 'box_number'))->toBeFalse();
});

it('backfills legacy strings idempotently', function () {
    Schema::table('archive_records', function (Blueprint $table) {
        $table->string('storage_location')->nullable();
        $table->string('box_number')->nullable();
    });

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

    Schema::table('archive_records', function (Blueprint $table) {
        $table->dropColumn(['storage_location', 'box_number']);
    });
});

it('creates a fallback location when only a box number exists', function () {
    Schema::table('archive_records', function (Blueprint $table) {
        $table->string('storage_location')->nullable();
        $table->string('box_number')->nullable();
    });

    $record = storageSchemaRecord();
    DB::table('archive_records')->where('id', $record->id)->update(['box_number' => 'BOX-X']);

    app(MigrateLegacyArchiveStorageAction::class)->handle();

    $record->refresh();
    $box = StorageBox::with('location')->findOrFail($record->storage_box_id);

    expect($box->location->name)->toBe('Tanpa Lokasi')
        ->and($box->code)->toBe('BOX-X');

    Schema::table('archive_records', function (Blueprint $table) {
        $table->dropColumn(['storage_location', 'box_number']);
    });
});
