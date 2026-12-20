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
        Schema::create('societies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category', 30)->index();
            $table->text('description')->nullable();
            $table->string('patron')->nullable();
            $table->string('meeting_schedule')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('society_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('society_id')->constrained()->cascadeOnDelete();
            $table->string('title', 100);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['society_id', 'title']);
        });

        Schema::create('society_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('society_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->date('joined_on')->nullable();
            $table->date('left_on')->nullable();
            $table->timestamps();

            $table->index(['society_id', 'left_on']);
            $table->index(['member_id', 'left_on']);
        });

        Schema::create('society_leadership_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('society_id')->constrained()->cascadeOnDelete();
            $table->foreignId('society_position_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->date('started_on');
            $table->date('ended_on')->nullable();
            $table->date('elected_on')->nullable();
            $table->string('notes', 1000)->nullable();
            $table->timestamps();

            $table->index(['society_position_id', 'started_on']);
            $table->index(['member_id', 'ended_on']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('society_leadership_terms');
        Schema::dropIfExists('society_memberships');
        Schema::dropIfExists('society_positions');
        Schema::dropIfExists('societies');
    }
};
