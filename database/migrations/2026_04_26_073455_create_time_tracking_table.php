<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('time_tracking', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('task_id');
            $table->unsignedBigInteger('user_id');

            // koliko sati (0.5, 1, 2.5 itd.)
            $table->double('hours');

            // estimate ili actual
            $table->string('type');

            $table->text('comment')->nullable();

            $table->timestamps();

            $table->foreign('task_id')
                ->references('task_id')
                ->on('tasks')
                ->onDelete('cascade');

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_tracking');
    }
};
