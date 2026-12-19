<?php

namespace Database\Seeders;

use App\Models\GradeLevel;
use Illuminate\Database\Seeder;

class GradeLevelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $grades = [
            ['name' => 'X', 'sort_order' => 1],
            ['name' => 'XI', 'sort_order' => 2],
            ['name' => 'XII', 'sort_order' => 3],
        ];

        foreach ($grades as $grade) {
            GradeLevel::firstOrCreate(['name' => $grade['name']], $grade);
        }
    }
}
