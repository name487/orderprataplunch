<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What happened to each order, and who did it.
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
        if (Schema::hasTable('order_history')) {
            return;
        }

        Schema::create('order_history', function (Blueprint $table) {
            $table->increments('id');
            $table->string('order_id', 30)->index();
            $table->bigInteger('at');
            $table->string('by_name', 80);
            $table->string('note', 500);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_history');
    }
};
