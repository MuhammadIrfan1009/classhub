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
        Schema::create('task_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->unsignedBigInteger('task_id');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->jsonb('changes');
            $table->timestampsTz();

            $table->foreign(['task_id', 'class_id'])
                ->references(['id', 'class_id'])
                ->on('tasks')
                ->restrictOnDelete();

            $table->index(['class_id', 'task_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_revisions');
    }
};
