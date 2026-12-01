<?php

namespace Tests\Feature;

use Tests\TestCase;

class RenderHttpsProxyTest extends TestCase
{
    public function test_https_forwarded_by_render_is_used_for_generated_urls(): void
    {
        config(['app.url' => 'http://reportflow-demo.onrender.com']);

        $response = $this->withoutVite()
            ->withHeader('X-Forwarded-Proto', 'https')
            ->get('http://reportflow-demo.onrender.com/login');

        $response->assertOk()
            ->assertSee('action="https://reportflow-demo.onrender.com/login"', false)
            ->assertSee('href="https://reportflow-demo.onrender.com/images/Solo-logo-hu-uso-diario.png"', false);
    }
}
