<?php

namespace Tests\Feature\Console;

use Tests\TestCase;

class ScheduleTest extends TestCase
{
    public function test_maintenance_commands_are_scheduled(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('posts:recount')
            ->expectsOutputToContain('media:cleanup')
            ->assertSuccessful();
    }
}
