<?php

namespace Tests\Feature\Components;

use Illuminate\Foundation\Testing\Concerns\InteractsWithViews;
use Tests\TestCase;

class AvatarTest extends TestCase
{
    use InteractsWithViews;

    public function test_avatar_falls_back_to_the_first_letter_of_the_name(): void
    {
        $this->blade('<x-avatar name="érica" />')->assertSee('É')->assertDontSee('<img', false);
        $this->blade('<x-avatar name="Érica" src="/foto.png" />')->assertSee('src="/foto.png"', false);
    }
}
