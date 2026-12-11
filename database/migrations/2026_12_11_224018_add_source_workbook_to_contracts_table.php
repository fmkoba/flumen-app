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
        Schema::table('contracts', function (Blueprint $table): void {
            $table->string('source_workbook_path')->nullable();
            $table->string('source_number_key', 80)->nullable()->unique();
            $table->json('source_rows')->nullable();
            $table->unsignedBigInteger('source_total_cents')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contracts', function (Blueprint $table): void {
            $table->dropUnique(['source_number_key']);
            $table->dropColumn(['source_workbook_path', 'source_number_key', 'source_rows', 'source_total_cents']);
        });
    }
};
