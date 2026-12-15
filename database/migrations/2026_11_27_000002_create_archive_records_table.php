<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('archive_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letter_id')->unique()->constrained('letters')->restrictOnDelete();
            $table->char('classification_code', 3)->nullable();
            $table->string('classification_name')->nullable();
            $table->unsignedSmallInteger('retention_years')->nullable();
            $table->string('retention_action')->default('review');
            $table->date('retention_until')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('storage_location')->nullable();
            $table->string('box_number', 50)->nullable();
            $table->timestamp('disposed_at')->nullable();
            $table->foreignId('disposed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('disposal_note')->nullable();
            $table->timestamps();

            $table->index('classification_code');
            $table->index('retention_until');
            $table->index('disposed_at');
            $table->index('closed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('archive_records');
    }
};
