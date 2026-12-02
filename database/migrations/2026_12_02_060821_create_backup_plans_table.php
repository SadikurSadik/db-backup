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
        Schema::create('backup_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('database_server_id')->constrained()->restrictOnDelete();
            $table->foreignId('backup_destination_id')->constrained()->restrictOnDelete();
            $table->string('database_name');
            $table->string('folder')->nullable();
            $table->string('format', 20)->default('sql.gz');
            $table->string('schedule', 100);
            $table->unsignedSmallInteger('keep_last')->default(7);
            $table->boolean('single_transaction')->default(true);
            $table->boolean('include_routines')->default(true);
            $table->json('excluded_tables')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('backup_plans');
    }
};
