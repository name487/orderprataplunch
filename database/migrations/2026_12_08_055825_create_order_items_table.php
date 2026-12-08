<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lines of an order. Name and price are copied from the menu when ordered.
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
        if (Schema::hasTable('order_items')) {
            return;
        }

        Schema::create('order_items', function (Blueprint $table) {
            $table->string('lid', 30)->primary();
            $table->string('order_id', 30)->index();
            $table->string('item_id', 30);
            $table->string('name', 150);
            $table->string('brand', 80)->default('');
            $table->string('section', 5);
            $table->string('cat', 60);
            $table->boolean('alcohol')->default(false);
            $table->string('size', 40);
            $table->decimal('price', 10, 2)->nullable();
            $table->integer('qty');
            $table->string('spice', 40)->default('');
            $table->text('custom');
            $table->string('note', 200)->default('');
            $table->string('kot', 10)->nullable();
            $table->boolean('removed')->default(false);
            $table->integer('pos')->index();
        });

        // Like the original schema: pos numbers rows in insert order without being the primary key.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE `order_items` MODIFY `pos` INT NOT NULL AUTO_INCREMENT');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
