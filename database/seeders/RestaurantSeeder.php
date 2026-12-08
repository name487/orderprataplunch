<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsFromJson;
use Illuminate\Database\Seeder;

/**
 * The restaurant's setup from the pratapf_qr database: settings, menu, tables and staff accounts.
 */
class RestaurantSeeder extends Seeder
{
    use SeedsFromJson;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedTables(['settings', 'meta', 'staff', 'categories', 'items', 'dining_tables']);
    }
}
