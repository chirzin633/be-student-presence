<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('device_id')->nullable()->constrained('attendance_devices')->nullOnDelete();

            $table->date('attendance_date');
            $table->enum('attendance_status', ['present', 'sick', 'permission', 'absent']);
            $table->enum('arrival_status', ['on_time', 'late', 'na'])->default('na');
            $table->timestamp('scanned_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->uuid('transaction_uuid')->nullable()->unique();
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['student_id', 'attendance_date'], 'unique_student_attendance_date');

            $table->index('attendance_date');
            $table->index('class_id');
            $table->index('academic_year_id');
            $table->index('device_id');
            $table->index('attendance_status');
            $table->index('transaction_uuid');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
    }
};
