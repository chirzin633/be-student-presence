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
        Schema::create('attendance_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();

            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();

            $table->enum('type', ['early_dismissal', 'left_without_permission', 'other_incident']);
            $table->timestamp('event_at');

            $table->enum('dismissal_reason', ['sick', 'permission'])->nullable();
            $table->foreignId('granted_by')->nullable()->constrained('users');
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('student_id');
            $table->index('class_id');
            $table->index('academic_year_id');
            $table->index('recorded_by');
            $table->index('type');
            $table->index('event_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_events');
    }
};
