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
        Schema::create('mass_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('day_of_week');
            $table->string('time', 5);
            $table->string('language', 50)->nullable();
            $table->string('location')->nullable();
            $table->string('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['day_of_week', 'time']);
        });

        Schema::create('mass_intentions', function (Blueprint $table) {
            $table->id();
            $table->string('intention_no', 30)->unique();
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('requester_name');
            $table->string('type', 30);
            $table->text('intention');
            $table->date('mass_date');
            $table->foreignId('mass_schedule_id')->nullable()->constrained()->nullOnDelete();
            $table->bigInteger('stipend')->nullable();
            $table->string('currency', 3)->nullable();
            $table->string('status', 20)->default('requested')->index();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('offered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['mass_date', 'mass_schedule_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mass_intentions');
        Schema::dropIfExists('mass_schedules');
    }
};
