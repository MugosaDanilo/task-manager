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
        //(NOTE)
        // To safely change column types using ORM across all databases (and avoid Postgres enum change bugs),
        // we create a new string column, migrate data, drop the old column, and rename.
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
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reverting back to original enum values
        Schema::table('tasks', function (Blueprint $table) {
            $table->enum('temp_status', ['todo', 'in_progress', 'review', 'done'])->nullable();
        });

        DB::table('tasks')->where('status', 'due')->update(['status' => 'todo']);
        DB::table('tasks')->update(['temp_status' => DB::raw('status')]);

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->renameColumn('temp_status', 'status');
        });
    }
};
