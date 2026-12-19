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
        Schema::create('attendance_sync_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('device_id')->constrained('attendance_devices')->restrictOnDelete();
            $table->uuid('transaction_uuid')->nullable();
            $table->enum('status', ['pending', 'synchronized', 'failed'])->default('pending');
            $table->unsignedInteger('retry_count')->default(0);
            $table->text('error_message')->nullable();
            $table->unsignedInteger('records_processed')->default(0);
            $table->timestamp('synced_at');

            $table->timestamps();
            $table->softDeletes();

            $table->index('device_id');
            $table->index('transaction_uuid');
            $table->index('status');
            $table->index('synced_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_sync_logs');
    }
};
