<?php

namespace Database\Seeders;

use App\Models\ClassGroup;
use App\Models\Student;
use App\Models\StudentBarcode;
use App\Models\StudentClassPlacement;
use App\Models\StudentContact;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $students = [
            [
                'nis' => '2026001',
                'full_name' => 'Ahmad Rizki',
                'gender' => 'L',
                'date_of_birth' => '2010-03-15',
                'barcode_value' => 'STD-2026-0001',
                'contact_name' => 'Siti Aminah',
                'contact_relationship' => 'Ibu',
                'contact_phone' => '081234567890',
            ],
            [
                'nis' => '2026002',
                'full_name' => 'Dewi Lestari',
                'gender' => 'P',
                'date_of_birth' => '2010-07-22',
                'barcode_value' => 'STD-2026-0002',
                'contact_name' => 'Budi Hartono',
                'contact_relationship' => 'Ayah',
                'contact_phone' => '081987654321',
            ],
        ];

        foreach ($students as $data) {
            $student = Student::firstOrCreate(
                ['nis' => $data['nis']],
                [
                    'full_name' => $data['full_name'],
                    'gender' => $data['gender'],
                    'date_of_birth' => $data['date_of_birth'],
                    'is_active' => true,
                ]
            );

            // Barcode aktif
            StudentBarcode::firstOrCreate(
                ['barcode_value' => $data['barcode_value']],
                [
                    'student_id' => $student->id,
                    'is_active' => true,
                    'reason' => 'initial',
                ]
            );

            // Primary contact
            StudentContact::firstOrCreate(
                ['student_id' => $student->id, 'full_name' => $data['contact_name']],
                [
                    'relationship' => $data['contact_relationship'],
                    'phone_number' => $data['contact_phone'],
                    'is_primary' => true,
                ]
            );

            $class = ClassGroup::first();
            if ($class) {
                StudentClassPlacement::firstOrCreate(
                    [
                        'student_id' => $student->id,
                        'academic_year_id' => $class->academic_year_id,
                        'class_id' => $class->id,
                    ],
                    [
                        'start_date' => '2026-07-01',
                        'reason' => 'initial',
                    ]
                );
            }
        }
    }
}
