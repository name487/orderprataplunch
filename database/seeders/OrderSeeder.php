<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsFromJson;
use Illuminate\Database\Seeder;

/**
 * Past bills and orders from the pratapf_qr database. Not run by default:
 *   php artisan db:seed --class=OrderSeeder
 */
class OrderSeeder extends Seeder
{
    use SeedsFromJson;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedTables(['table_sessions', 'orders', 'order_items', 'order_history', 'payments', 'requests']);
    }
}
