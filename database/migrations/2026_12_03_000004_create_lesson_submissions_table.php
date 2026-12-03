<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('lesson_submissions')) {
            Schema::create('lesson_submissions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('lesson_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->text('answer_text')->nullable();
                $table->string('answer_file_url')->nullable();
                $table->integer('score')->nullable();
                $table->text('teacher_feedback')->nullable();
                $table->timestamps();
                $table->unique(['lesson_id', 'user_id'], 'lesson_user_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_submissions');
    }
};
