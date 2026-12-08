<?php

namespace Tests\Feature;

use Database\Seeders\OrderSeeder;
use Database\Seeders\RestaurantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RestaurantSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_loads_the_restaurant_setup_from_the_database_export(): void
    {
        $this->seed(RestaurantSeeder::class);

        $this->assertDatabaseCount('categories', 26);
        $this->assertDatabaseCount('items', 379);
        $this->assertDatabaseCount('dining_tables', 10);
        $this->assertDatabaseCount('staff', 5);
        $this->assertDatabaseHas('dining_tables', ['number' => '01', 'token' => 'bb81934e7f4500304d696b78']);
        $this->assertSame(5, json_decode(DB::table('settings')->value('data'), true)['foodTax']);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_seeding_twice_does_not_duplicate_rows(): void
    {
        $this->seed(RestaurantSeeder::class);
        $this->seed(RestaurantSeeder::class);

        $this->assertDatabaseCount('items', 379);
    }

    public function test_order_seeder_loads_past_orders(): void
    {
        $this->seed(OrderSeeder::class);

        $this->assertDatabaseHas('orders', ['seq' => 1001, 'state' => 'accepted']);
        $this->assertDatabaseCount('order_items', 2);
        $this->assertDatabaseCount('order_history', 7);
        $this->assertDatabaseHas('payments', ['method' => 'Cash', 'amount' => 966]);
    }
}
