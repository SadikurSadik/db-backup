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
        Schema::table('backup_plans', function (Blueprint $table) {
            $table->json('excluded_table_data')->nullable()->after('excluded_tables');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('backup_plans', function (Blueprint $table) {
            $table->dropColumn('excluded_table_data');
        });
    }
};
