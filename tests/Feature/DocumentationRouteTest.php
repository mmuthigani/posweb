<?php

namespace Tests\Feature;

use Tests\TestCase;

class DocumentationRouteTest extends TestCase
{
    public function test_documentation_is_available_without_sign_in(): void
    {
        $this->get(route('documentation'))
            ->assertOk()
            ->assertHeader('content-type', 'text/html; charset=UTF-8')
            ->assertSee('<title>Kikimo POS Management Dashboard — User Guide</title>', false);
    }

    public function test_login_page_links_to_documentation(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('href="' . route('documentation') . '"', false)
            ->assertSee('/documentation');
    }

    public function test_favicon_routes_serve_the_image_files(): void
    {
        $this->get('/favicon.svg')
            ->assertOk()
            ->assertHeader('content-type', 'image/svg+xml')
            ->assertSee('<svg', false);

        $this->get('/favicon.ico')
            ->assertOk()
            ->assertHeader('content-type', 'image/x-icon');
    }
}
