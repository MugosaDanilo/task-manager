<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->string('temp_status')->nullable();
        });

        DB::table('tasks')->update(['temp_status' => DB::raw('status')]);

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->enum('status', ['todo', 'in_progress', 'review', 'done', 'cancelled'])
                ->default('todo')
                ->nullable();
        });

        DB::table('tasks')->update(['status' => DB::raw('temp_status')]);

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('temp_status');
        });
    }

    public function down(): void
    {
        DB::table('tasks')->where('status', 'cancelled')->update(['status' => 'todo']);

        Schema::table('tasks', function (Blueprint $table) {
            $table->string('temp_status')->nullable();
        });

        DB::table('tasks')->update(['temp_status' => DB::raw('status')]);

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->enum('status', ['todo', 'in_progress', 'review', 'done'])
                ->default('todo')
                ->nullable();
        });

        DB::table('tasks')->update(['status' => DB::raw('temp_status')]);

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('temp_status');
        });
    }
};
