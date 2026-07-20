<?php

namespace Tests\Unit;

use App\Models\TimeTracking;
use Tests\TestCase;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeTrackingTest extends TestCase
{
    public function test_fillable_attributes()
    {
        $timeTracking = new TimeTracking();
        $fillable = ['task_id', 'user_id', 'hours', 'type', 'comment'];

        $this->assertEquals($fillable, $timeTracking->getFillable());
    }

    public function test_casts()
    {
        $timeTracking = new TimeTracking();
        $casts = $timeTracking->getCasts();

        $this->assertArrayHasKey('hours', $casts);
        $this->assertEquals('double', $casts['hours']);
    }

    public function test_task_relation()
    {
        $timeTracking = new TimeTracking();
        $relation = $timeTracking->task();

        $this->assertInstanceOf(BelongsTo::class, $relation);
        $this->assertEquals('task_id', $relation->getForeignKeyName());
        $this->assertEquals('task_id', $relation->getOwnerKeyName());
    }

    public function test_user_relation()
    {
        $timeTracking = new TimeTracking();
        $relation = $timeTracking->user();

        $this->assertInstanceOf(BelongsTo::class, $relation);
        $this->assertEquals('user_id', $relation->getForeignKeyName());
        $this->assertEquals('id', $relation->getOwnerKeyName());
    }
}
