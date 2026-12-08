<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Staff accounts. Each role (admin, manager, waiter, kitchen, bar) has its own login page.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // An imported pratapf_qr database already has this table: keep it and its data.
        if (Schema::hasTable('staff')) {
            return;
        }

        Schema::create('staff', function (Blueprint $table) {
            $table->string('id', 30)->primary();
            $table->string('name', 80);
            $table->string('username', 40)->unique();
            $table->string('password_hash');
            $table->string('role', 10);
            $table->boolean('active')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff');
    }
};
