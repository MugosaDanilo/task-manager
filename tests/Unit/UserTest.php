<?php

namespace Tests\Unit;

use App\Models\User;
use Tests\TestCase;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserTest extends TestCase
{
    public function test_projects_relation()
    {
        $user = new User();
        $relation = $user->projects();

        $this->assertInstanceOf(BelongsToMany::class, $relation);
        $this->assertEquals('project_user', $relation->getTable());
    }

    public function test_owned_projects_relation()
    {
        $user = new User();
        $relation = $user->ownedProjects();

        $this->assertInstanceOf(HasMany::class, $relation);
        $this->assertEquals('owner_id', $relation->getForeignKeyName());
    }
}
