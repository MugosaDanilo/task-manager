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
        Schema::create('tasks', function (Blueprint $table) {
            $table->increments('task_id');
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->enum('priority', ['low', 'medium', 'high', 'critical']);
            $table->enum('status', ['todo', 'in_progress', 'review', 'done']);
            $table->integer('story_points')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->date('deadline')->nullable();
            $table->unsignedInteger('created_by');
            $table->unsignedInteger('sprint_id')->nullable();
            $table->unsignedInteger('pb_id')->nullable();

            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();

            $table->foreign('sprint_id')
                ->references('sprint_id')
                ->on('sprints')
                ->nullOnDelete();

            $table->foreign('pb_id')
                ->references('pb_id')
                ->on('product_backlog')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
