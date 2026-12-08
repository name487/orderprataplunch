<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menu items. The full item (sizes, prices, photos, options) is stored as JSON in data.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // An imported pratapf_qr database already has this table: keep it and its data.
        if (Schema::hasTable('items')) {
            return;
        }

        Schema::create('items', function (Blueprint $table) {
            $table->string('id', 30)->primary();
            $table->string('section', 5);
            $table->string('cat', 60);
            $table->string('name', 150);
            $table->boolean('available')->default(true);
            $table->longText('data');
            $table->integer('pos')->index();
        });

        // Like the original schema: pos numbers rows in insert order without being the primary key.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE `items` MODIFY `pos` INT NOT NULL AUTO_INCREMENT');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
