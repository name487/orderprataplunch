<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Failed sign-ins per username and IP, to slow down password guessing.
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
        if (Schema::hasTable('login_failures')) {
            return;
        }

        Schema::create('login_failures', function (Blueprint $table) {
            $table->string('k', 100)->primary();
            $table->integer('fails');
            $table->bigInteger('last_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('login_failures');
    }
};
