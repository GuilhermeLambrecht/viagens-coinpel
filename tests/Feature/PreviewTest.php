<?php

namespace Tests\Feature;

use Tests\TestCase;

class PreviewTest extends TestCase
{
    public function test_component_preview_is_only_available_in_local_environment(): void
    {
        $this->get('/preview')->assertNotFound();
    }
}
