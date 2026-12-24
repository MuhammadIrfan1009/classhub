<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('course_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->unsignedBigInteger('course_id');
            $table->unsignedBigInteger('class_member_id');
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('assigned_at');
            $table->timestampTz('ended_at')->nullable();
            $table->timestampsTz();

            $table->foreign(['course_id', 'class_id'])
                ->references(['id', 'class_id'])
                ->on('courses')
                ->restrictOnDelete();

            $table->foreign(['class_member_id', 'class_id'])
                ->references(['id', 'class_id'])
                ->on('class_members')
                ->restrictOnDelete();

            $table->index(['class_id', 'course_id', 'ended_at']);
            $table->index(['class_member_id', 'ended_at']);
        });

        DB::statement('CREATE UNIQUE INDEX course_assignments_active_unique ON course_assignments (course_id, class_member_id) WHERE ended_at IS NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS course_assignments_active_unique');

        Schema::dropIfExists('course_assignments');
    }
};
