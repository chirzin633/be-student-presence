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
        Schema::table('homeroom_assignments', function (Blueprint $table) {
            $table->dropUnique('unique_homeroom_per_class_year');
            $table->timestamp('ended_at')->nullable()->after('is_active');
            $table->index(['class_id', 'academic_year_id', 'is_active'], 'homeroom_active_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
