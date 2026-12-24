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
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->unsignedBigInteger('semester_id');
            $table->string('code', 32);
            $table->string('name');
            $table->unsignedTinyInteger('sks');
            $table->string('lecturer_name')->nullable();
            $table->string('room')->nullable();
            $table->text('description')->nullable();
            $table->string('color', 20)->default('blue');
            $table->timestampTz('archived_at')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['semester_id', 'code']);
            $table->unique(['id', 'class_id']);
            $table->foreign(['semester_id', 'class_id'])
                ->references(['id', 'class_id'])
                ->on('semesters')
                ->restrictOnDelete();

            $table->index(['class_id', 'semester_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
