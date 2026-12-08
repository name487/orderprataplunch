<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Loads rows exported from the pratapf_qr database (database/seeders/data/<table>.json).
 */
trait SeedsFromJson
{
    /**
     * Insert every row of the table's JSON file. Rows whose key already exists are skipped,
     * so the seeder can run again without duplicating or overwriting data.
     *
     * @param  list<string>  $tables
     */
    protected function seedTables(array $tables): void
    {
        foreach ($tables as $table) {
            $path = database_path("seeders/data/{$table}.json");

            if (! File::exists($path)) {
                continue;
            }

            $rows = File::json($path);

            foreach (array_chunk($rows, 100) as $chunk) {
                DB::table($table)->insertOrIgnore($chunk);
            }

            $this->command?->info("{$table}: ".count($rows).' row(s)');
        }
    }
}
