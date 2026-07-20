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
Schema::create('sprints', function (Blueprint $table) {
$table->increments('sprint_id');
$table->string('name', 100);
$table->date('date_start');
$table->date('date_end');
$table->enum('status', ['planned', 'active', 'completed', 'cancelled']);
$table->unsignedInteger('created_by');
$table->unsignedBigInteger('project_id');
$table->text('comment')->nullable();

$table->foreign('project_id')
->references('id')
->on('projects')
->cascadeOnDelete();

$table->foreign('created_by')
->references('id')
->on('users')
->restrictOnDelete();
});
}

/**
* Reverse the migrations.
*/
public function down(): void
{
Schema::dropIfExists('sprints');
}
};
