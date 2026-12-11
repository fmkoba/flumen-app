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
        Schema::table('contract_user', function (Blueprint $table): void {
            $table->enum('assignment_role', ['planning', 'inspection', 'validation'])->nullable();
        });

        Schema::table('contract_user', function (Blueprint $table): void {
            $table->dropColumn('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contract_user', function (Blueprint $table): void {
            $table->enum('role', ['viewer', 'editor'])->default('viewer');
        });

        Schema::table('contract_user', function (Blueprint $table): void {
            $table->dropColumn('assignment_role');
        });
    }
};
