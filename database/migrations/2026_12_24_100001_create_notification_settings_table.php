<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->unsignedBigInteger('class_member_id')->unique();
            $table->boolean('push_enabled')->default(true);
            $table->boolean('wa_bot_enabled')->default(false);
            $table->timestampTz('last_wa_inbound_at')->nullable();
            $table->boolean('notify_tasks')->default(true);
            $table->boolean('notify_announcements')->default(true);
            $table->boolean('notify_events')->default(true);
            $table->boolean('reminders_enabled')->default(true);
            $table->timestampsTz();

            $table->foreign(['class_member_id', 'class_id'])
                ->references(['id', 'class_id'])
                ->on('class_members')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_settings');
    }
};
