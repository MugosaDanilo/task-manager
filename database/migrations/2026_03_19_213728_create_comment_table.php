<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->id(); // PK komentara

            // VEZA NA TASK
            $table->unsignedInteger('task_id');
            $table->foreign('task_id')
                ->references('task_id')
                ->on('tasks')
                ->cascadeOnDelete();

            //VEZA NA USER
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();


            $table->text('content');


            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};
