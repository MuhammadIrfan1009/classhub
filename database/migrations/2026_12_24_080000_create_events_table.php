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
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->unsignedBigInteger('semester_id');
            $table->unsignedBigInteger('course_id')->nullable();
            $table->string('type', 30);
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at')->nullable();
            $table->string('location')->nullable();
            $table->boolean('show_countdown')->default(false);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->foreign(['semester_id', 'class_id'])
                ->references(['id', 'class_id'])
                ->on('semesters')
                ->restrictOnDelete();

            $table->foreign(['course_id', 'class_id'])
                ->references(['id', 'class_id'])
                ->on('courses')
                ->restrictOnDelete();

            $table->index(['class_id', 'starts_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
