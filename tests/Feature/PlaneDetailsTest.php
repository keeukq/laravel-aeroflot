<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlaneDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_plane_details_show_the_user_who_added_it(): void
    {
        $owner = User::factory()->create([
            'name' => 'Автор карточки',
            'username' => 'test-author',
        ]);
        $viewer = User::factory()->create();
        $plane = $owner->planes()->create([
            'brand' => 'Airbus',
            'model' => 'A320NEO',
            'tail_number' => 'RA-90010',
            'cruise_speed' => 830,
        ]);

        $this->actingAs($viewer);
        foreach ([[], ['X-Requested-With' => 'XMLHttpRequest']] as $headers) {
            $this->get("/planes/{$plane->id}", $headers)->assertOk()
                ->assertSee('Добавил')
                ->assertSee('Автор карточки')
                ->assertSee('@test-author')
                ->assertSee('/users/test-author/planes');
        }
    }
}
