<?php

namespace Database\Seeders;

use App\Models\SchoolSetting;
use Illuminate\Database\Seeder;

class SchoolSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        SchoolSetting::firstOrCreate(
            ['id' => 1],
            [
                'school_name' => 'SMA Negeri 1 Cirebon',
                'school_address' => 'Jl. Dr. Wahidin Sudirohusodo No. 81, Kelurahan Sukapura, Kecamatan Kejaksan, Kota Cirebon',
                'school_phone' => '0231-203666',
                'school_email' => 'admin@sman1crb.sch.id',
                'school_days' => [1, 2, 3, 4, 5],
                'attendance_opening_time' => '05:00:00',
                'on_time_deadline' => '07:00:00',
                'attendance_closing_time' => '12:00:00',
                'notes' => 'Konfigurasi awal sistem absensi',
            ]
        );
    }
}
