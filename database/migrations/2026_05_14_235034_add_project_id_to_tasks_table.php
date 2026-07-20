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
        Schema::table('tasks', function (Blueprint $table) {
            $table->unsignedBigInteger('project_id')->nullable()->after('sprint_id');
        });

        // Populate project_id for existing tasks using their sprint's project_id
        \Illuminate\Support\Facades\DB::statement('
            UPDATE tasks
            SET project_id = sprints.project_id
            FROM sprints
            WHERE tasks.sprint_id = sprints.sprint_id
        ');

        // After populating, make it non-nullable if we want (or keep nullable if we must, but since it belongs to a project, it should not be null)
        // Since sqlite or other DBs might complain if we alter column to non-null with existing data, we can just enforce it on app level or alter it. Let's make it foreign key.
        Schema::table('tasks', function (Blueprint $table) {
            // Ideally project_id is not nullable, but let's keep it nullable if there are any tasks without sprints (which shouldn't exist based on previous logic).
            // Actually, we can alter it to be not null if we are sure.
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['project_id']);
            $table->dropColumn('project_id');
        });
    }
};
