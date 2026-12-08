<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Orders placed from a table.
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
        if (Schema::hasTable('orders')) {
            return;
        }

        Schema::create('orders', function (Blueprint $table) {
            $table->string('id', 30)->primary();
            $table->integer('seq')->unique();
            $table->string('submit_id', 40)->unique();
            $table->string('session_id', 30)->index();
            $table->string('table_id', 30);
            $table->string('table_no', 8);
            $table->bigInteger('created_at')->index();
            $table->string('state', 10);
            $table->string('reason')->default('');
            $table->string('waiter_note')->default('');
            $table->boolean('age_declared')->default(false);
            $table->boolean('age_verified')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
