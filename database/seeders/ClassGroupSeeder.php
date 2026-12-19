<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\GradeLevel;
use App\Models\Major;
use Illuminate\Database\Seeder;

class ClassGroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $year = AcademicYear::where('name', '2026/2027')->first();
        $gradeX = GradeLevel::where('name', 'X')->first();
        $ipa = Major::where('name', 'IPA')->first();
        $ips = Major::where('name', 'IPS')->first();

        if (!$year || !$gradeX || !$ipa || !$ips) {
            return;
        }

        $classes = [
            ['grade_level_id' => $gradeX->id, 'major_id' => $ipa->id, 'group_number' => '1'],
            ['grade_level_id' => $gradeX->id, 'major_id' => $ipa->id, 'group_number' => '2'],
            ['grade_level_id' => $gradeX->id, 'major_id' => $ips->id, 'group_number' => '1'],
        ];

        foreach ($classes as $class) {
            ClassGroup::firstOrCreate(
                [
                    'academic_year_id' => $year->id,
                    'grade_level_id' => $class['grade_level_id'],
                    'major_id' => $class['major_id'],
                    'group_number' => $class['group_number'],
                ],
                ['is_active' => true]
            );
        }
    }
}
