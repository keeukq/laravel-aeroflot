<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_home_page_redirects_to_the_plane_list(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/planes');
    }
}
