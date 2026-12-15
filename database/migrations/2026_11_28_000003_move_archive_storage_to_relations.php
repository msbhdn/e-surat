<?php

use App\Actions\Archive\MigrateLegacyArchiveStorageAction;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('archive_records', 'storage_box_id')) {
            Schema::table('archive_records', function (Blueprint $table) {
                $table->foreignId('storage_box_id')->nullable()->after('letter_id')
                    ->constrained('storage_boxes')->nullOnDelete();
            });
        }

        app(MigrateLegacyArchiveStorageAction::class)->handle();

        Schema::table('archive_records', function (Blueprint $table) {
            $table->dropColumn(['storage_location', 'box_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('archive_records', function (Blueprint $table) {
            $table->string('storage_location')->nullable();
            $table->string('box_number', 50)->nullable();
        });

        $records = DB::table('archive_records')
            ->join('storage_boxes', 'storage_boxes.id', '=', 'archive_records.storage_box_id')
            ->join('storage_locations', 'storage_locations.id', '=', 'storage_boxes.storage_location_id')
            ->select('archive_records.id', 'storage_locations.name', 'storage_boxes.code')
            ->get();

        foreach ($records as $record) {
            DB::table('archive_records')->where('id', $record->id)->update([
                'storage_location' => $record->name,
                'box_number' => $record->code === MigrateLegacyArchiveStorageAction::PLACEHOLDER_BOX_CODE
                    ? null
                    : $record->code,
            ]);
        }

        Schema::table('archive_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('storage_box_id');
        });

        Schema::dropIfExists('storage_boxes');
        Schema::dropIfExists('storage_locations');
    }
};
