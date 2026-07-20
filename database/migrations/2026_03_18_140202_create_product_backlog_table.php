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
        Schema::create('product_backlog', function (Blueprint $table) {
            $table->increments('pb_id');
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->enum('priority', ['low', 'medium', 'high', 'critical']);
            $table->enum('status', ['draft', 'ready', 'in_sprint', 'done', 'archived']);
            $table->unsignedInteger('created_by');
            $table->unsignedBigInteger('project_id');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();


            $table->foreign('project_id')
                ->references('id')  // projects.id
                ->on('projects')
                ->cascadeOnDelete(); // ako se projekat obriše, obriši i backlog

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_backlog');
    }
};
