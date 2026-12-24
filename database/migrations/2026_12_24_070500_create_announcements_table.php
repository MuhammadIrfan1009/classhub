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
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->unsignedBigInteger('semester_id');
            $table->unsignedBigInteger('course_id')->nullable();
            $table->string('category', 30);
            $table->string('priority', 20)->default('normal');
            $table->string('title');
            $table->text('body');
            $table->string('status', 20)->default('draft');
            $table->timestampTz('publish_at')->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->date('important_date')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['id', 'class_id']);
            $table->foreign(['semester_id', 'class_id'])
                ->references(['id', 'class_id'])
                ->on('semesters')
                ->restrictOnDelete();

            $table->foreign(['course_id', 'class_id'])
                ->references(['id', 'class_id'])
                ->on('courses')
                ->restrictOnDelete();

            $table->index(['class_id', 'status', 'publish_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
