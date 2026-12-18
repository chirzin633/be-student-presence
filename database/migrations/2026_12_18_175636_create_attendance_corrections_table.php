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
        Schema::create('attendance_corrections', function (Blueprint $table) {
            $table->id();

            $table->foreignId('attendance_record_id')->constrained()->restrictOnDelete();
            $table->foreignId('corrected_by')->constrained('users')->restrictOnDelete();

            $table->enum('previous_attendance_status', ['present', 'sick', 'permission', 'absent']);
            $table->enum('new_attendance_status', ['present', 'sick', 'permission', 'absent']);
            $table->enum('previous_arrival_status', ['on_time', 'late', 'na'])->nullable();
            $table->enum('new_arrival_status', ['on_time', 'late', 'na'])->nullable();

            $table->text('reason');
            $table->text('notes')->nullable();
            $table->timestamp('corrected_at');

            $table->timestamps();
            $table->softDeletes();

            $table->index('attendance_record_id');
            $table->index('corrected_by');
            $table->index('corrected_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_corrections');
    }
};
