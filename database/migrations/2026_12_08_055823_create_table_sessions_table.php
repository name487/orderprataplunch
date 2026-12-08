<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A table's open bill, from the first scan until the bill is closed.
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
        if (Schema::hasTable('table_sessions')) {
            return;
        }

        Schema::create('table_sessions', function (Blueprint $table) {
            $table->string('id', 30)->primary();
            $table->char('access_key', 24);
            $table->string('table_id', 30);
            $table->string('table_no', 8);
            $table->bigInteger('opened_at');
            $table->bigInteger('closed_at')->nullable();
            $table->boolean('bill_requested')->default(false);
            $table->string('pay_method', 30)->default('');

            $table->index(['table_id', 'closed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('table_sessions');
    }
};
