<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('chat_read_states')) {
            Schema::create('chat_read_states', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->enum('room_type', ['group', 'private']);
                $table->unsignedBigInteger('room_id');
                $table->unsignedBigInteger('last_read_message_id')->nullable();
                $table->timestamp('last_read_at')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'room_type', 'room_id'], 'chat_read_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_read_states');
    }
};
