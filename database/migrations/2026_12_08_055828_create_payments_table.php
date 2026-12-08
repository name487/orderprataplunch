<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Payments taken against a table's bill.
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
        if (Schema::hasTable('payments')) {
            return;
        }

        Schema::create('payments', function (Blueprint $table) {
            $table->increments('id');
            $table->string('session_id', 30)->index();
            $table->bigInteger('at');
            $table->decimal('amount', 10, 2);
            $table->string('method', 30);
            $table->string('by_name', 80);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
