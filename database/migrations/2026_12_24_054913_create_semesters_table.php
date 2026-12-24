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
        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->unsignedSmallInteger('number');
            $table->string('academic_year', 9);
            $table->string('term', 20);
            $table->string('status', 20)->default('upcoming');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestampTz('archived_at')->nullable();
            $table->timestampsTz();

            $table->unique(['class_id', 'number']);
            $table->unique(['id', 'class_id']);
        });

        DB::statement("CREATE UNIQUE INDEX semesters_one_active_unique ON semesters (class_id) WHERE status = 'active'");
        DB::statement('ALTER TABLE semesters ADD CONSTRAINT semesters_dates_check CHECK (ends_on > starts_on)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE semesters DROP CONSTRAINT IF EXISTS semesters_dates_check');
        DB::statement('DROP INDEX IF EXISTS semesters_one_active_unique');

        Schema::dropIfExists('semesters');
    }
};
