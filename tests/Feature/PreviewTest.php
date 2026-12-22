<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class PreviewTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->make());
    }

    public function test_component_preview_is_only_available_in_local_environment(): void
    {
        $this->get('/preview')->assertNotFound();
    }
}
