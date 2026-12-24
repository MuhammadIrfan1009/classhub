<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->unsignedBigInteger('notification_id');
            $table->string('status', 20);
            $table->string('provider_code')->nullable();
            $table->text('detail')->nullable();
            $table->timestampTz('occurred_at');

            $table->foreign(['notification_id', 'class_id'])
                ->references(['id', 'class_id'])
                ->on('notifications')
                ->restrictOnDelete();

            $table->index(['notification_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
