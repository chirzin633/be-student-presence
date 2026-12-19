<?php

namespace Database\Seeders;

use App\Models\Major;
use Illuminate\Database\Seeder;

class MajorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $majors = [
            ['name' => 'IPA', 'sort_order' => 1],
            ['name' => 'IPS', 'sort_order' => 2],
            ['name' => 'Bahasa', 'sort_order' => 3],
        ];

        foreach ($majors as $major) {
            Major::firstOrCreate(['name' => $major['name']], $major);
        }
    }
}
