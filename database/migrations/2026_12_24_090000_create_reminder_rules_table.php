<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminder_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->unsignedBigInteger('course_id')->nullable();
            $table->string('subject', 20);
            $table->unsignedInteger('offset_minutes');
            $table->boolean('is_enabled')->default(true);
            $table->timestampsTz();

            $table->foreign(['course_id', 'class_id'])
                ->references(['id', 'class_id'])
                ->on('courses')
                ->restrictOnDelete();

            $table->index(['class_id', 'subject']);
        });

        DB::statement('CREATE UNIQUE INDEX reminder_rules_class_subject_offset_unique ON reminder_rules (class_id, subject, offset_minutes) WHERE course_id IS NULL');
        DB::statement('CREATE UNIQUE INDEX reminder_rules_course_subject_offset_unique ON reminder_rules (class_id, course_id, subject, offset_minutes) WHERE course_id IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_rules');
    }
};
