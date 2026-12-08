<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Restaurant tables. The token is the secret in each table's QR code.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // An imported pratapf_qr database already has this table: keep it and its data.
        if (Schema::hasTable('dining_tables')) {
            return;
        }

        Schema::create('dining_tables', function (Blueprint $table) {
            $table->string('id', 30)->primary();
            $table->string('number', 8)->unique();
            $table->integer('seats')->default(4);
            $table->boolean('active')->default(true);
            $table->char('token', 24)->unique();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dining_tables');
    }
};
