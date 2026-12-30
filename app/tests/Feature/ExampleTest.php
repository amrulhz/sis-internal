<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_root_renders_sis_lspp_portal_gateway(): void
    {
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('SIS LSPP')
            ->assertSee('Portal Peserta Uji')
            ->assertSee('Portal PIC Institusi')
            ->assertSee('/admin');
    }
}
