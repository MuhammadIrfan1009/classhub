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
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->unsignedBigInteger('semester_id');
            $table->unsignedBigInteger('course_id')->nullable();
            $table->string('category', 30);
            $table->string('title');
            $table->string('type', 20);
            $table->string('path')->nullable();
            $table->string('url', 2048)->nullable();
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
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

            $table->index(['class_id', 'semester_id', 'category']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
