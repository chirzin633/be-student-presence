<?php

namespace Database\Seeders;

use App\Models\ClassGroup;
use App\Models\HomeroomAssignment;
use App\Models\TeacherClassAssignment;
use App\Models\User;
use Illuminate\Database\Seeder;

class TeacherAssignmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $teacher = User::where('email', 'guru@mail.com')->first();
        $class = ClassGroup::first();

        if (!$teacher || !$class) {
            return;
        }

        // Teaching assignment
        TeacherClassAssignment::firstOrCreate(
            [
                'user_id' => $teacher->id,
                'class_id' => $class->id,
                'academic_year_id' => $class->academic_year_id,
            ],
            ['is_active' => true]
        );

        // Homeroom assignment
        HomeroomAssignment::firstOrCreate(
            [
                'class_id' => $class->id,
                'academic_year_id' => $class->academic_year_id,
            ],
            [
                'user_id' => $teacher->id,
                'is_active' => true,
            ]
        );
    }
}
