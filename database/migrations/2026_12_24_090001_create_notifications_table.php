<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('channel', 20);
            $table->string('type', 40);
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id');
            $table->string('idempotency_key')->unique();
            $table->jsonb('payload');
            $table->timestampTz('scheduled_at');
            $table->string('status', 20)->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('provider_message_id')->nullable()->unique();
            $table->timestampsTz();

            $table->unique(['id', 'class_id']);
            $table->index(['status', 'scheduled_at']);
            $table->index(['class_id', 'source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
