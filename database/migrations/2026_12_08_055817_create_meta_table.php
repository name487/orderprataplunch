<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Counters: 'rev' (data revision for polling), 'menu' (menu revision) and 'seq' (last order number).
 * Times are JavaScript milliseconds (BIGINT), which the ordering API and page scripts use directly.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // An imported pratapf_qr database already has this table: keep it and its data.
        if (Schema::hasTable('meta')) {
            return;
        }

        Schema::create('meta', function (Blueprint $table) {
            $table->string('k', 30)->primary();
            $table->bigInteger('v');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meta');
    }
};
