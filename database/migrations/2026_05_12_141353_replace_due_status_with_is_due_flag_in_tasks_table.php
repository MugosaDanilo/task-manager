<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->boolean('is_due')->default(false);
        });

        // Convert existing 'due' tasks to 'todo' and set 'is_due' to true
        DB::table('tasks')->where('status', 'due')->update([
            'status' => 'todo',
            'is_due' => true
        ]);

        // Restrict status back by converting back to enum using temp column strategy
        Schema::table('tasks', function (Blueprint $table) {
            $table->enum('temp_status', ['todo', 'in_progress', 'review', 'done'])->nullable();
        });

        DB::table('tasks')->update(['temp_status' => DB::raw('status')]);

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->renameColumn('temp_status', 'status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to allowing 'due' by using a string column
        Schema::table('tasks', function (Blueprint $table) {
            $table->string('temp_status')->nullable();
        });

        DB::table('tasks')->update(['temp_status' => DB::raw('status')]);

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->renameColumn('temp_status', 'status');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('is_due');
        });
    }
};
