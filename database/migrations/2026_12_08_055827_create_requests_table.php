<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Guest requests from the table: call waiter, water, bill, cutlery, assistance.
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
        if (Schema::hasTable('requests')) {
            return;
        }

        Schema::create('requests', function (Blueprint $table) {
            $table->string('id', 30)->primary();
            $table->string('session_id', 30)->index();
            $table->string('table_no', 8);
            $table->string('type', 30);
            $table->string('method', 30)->default('');
            $table->bigInteger('at');
            $table->bigInteger('done_at')->nullable();
            $table->string('done_by', 80)->default('');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('requests');
    }
};
