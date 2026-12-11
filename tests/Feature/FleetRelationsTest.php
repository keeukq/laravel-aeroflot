<?php

namespace Tests\Feature;

use App\Models\Plane;
use App\Models\PlaneComment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FleetRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_comments_are_saved_for_the_actual_author_on_own_and_other_aircraft(): void
    {
        $pilot = User::factory()->create(['username' => 'pilot']);
        $dispatcher = User::factory()->create();
        $ownPlane = $this->plane($pilot, 'RA-11001');
        $otherPlane = $this->plane($dispatcher, 'RA-11002');
        $this->post("/planes/{$otherPlane->id}/comments", ['body' => 'Комментарий гостя'])
            ->assertRedirect('/login');

        $this->actingAs($pilot);
        $url = "/planes/{$otherPlane->id}/comments";
        $this->post($url, ['body' => '  '])->assertSessionHasErrors('body');
        $this->post($url, ['body' => str_repeat('а', 1001)])->assertSessionHasErrors('body');
        $this->post($url, ['body' => '<b>Тест</b>', 'user_id' => $dispatcher->id, 'plane_id' => $ownPlane->id])
            ->assertRedirect("/planes/{$otherPlane->id}#comments")->assertSessionHasNoErrors();
        $this->post("/planes/{$ownPlane->id}/comments", ['body' => 'Моя карточка'])
            ->assertSessionHasNoErrors();

        $comment = $otherPlane->comments()->sole();
        $this->assertTrue($comment->plane->is($otherPlane));
        $this->assertTrue($comment->user->is($pilot));
        $this->assertSame(2, $pilot->planeComments()->count());
        $this->get("/planes/{$otherPlane->id}", ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('<b>Тест</b>')->assertSee('@pilot')->assertDontSee('<b>Тест</b>', false);
    }

    public function test_friendships_are_reciprocal_unique_and_can_be_removed_from_either_side(): void
    {
        $first = User::factory()->create(['username' => 'first']);
        $second = User::factory()->create(['username' => 'second']);
        $this->put('/users/second/friendship')->assertRedirect('/login');
        $this->actingAs($first)->put('/users/first/friendship')->assertUnprocessable();
        $this->put('/users/second/friendship')->assertRedirect('/users');
        $this->put('/users/second/friendship')->assertRedirect('/users');

        $this->assertTrue($first->friends()->sole()->is($second));
        $this->assertTrue($second->friends()->sole()->is($first));
        $this->assertDatabaseCount('friendships', 2);
        $this->get('/users')->assertOk()->assertSee('Удалить из друзей');

        $this->actingAs($second)->delete('/users/first/friendship')->assertRedirect('/users');
        $this->assertDatabaseCount('friendships', 0);
        $this->get('/users')->assertOk()->assertSee('Добавить в друзья');
    }

    public function test_feed_orders_active_aircraft_of_friends_and_marks_their_comments(): void
    {
        $pilot = User::factory()->create(['username' => 'pilot']);
        $friend = User::factory()->create(['username' => 'friend']);
        $stranger = User::factory()->create();
        $own = $this->plane($pilot, 'RA-22001');
        $this->plane($friend, 'RA-22002', '2020-01-02');
        $this->plane($friend, 'RA-22003', '2020-01-01');
        $archived = $this->plane($friend, 'RA-22004', '2020-01-03');
        $archived->delete();
        $this->plane($stranger, 'RA-22005');

        $this->actingAs($friend)->post("/planes/{$own->id}/comments", ['body' => 'Комментарий друга']);
        $this->actingAs($stranger)->post("/planes/{$own->id}/comments", ['body' => 'Комментарий другого пользователя']);

        $this->actingAs($pilot)->put('/users/friend/friendship');
        $this->get('/feed')->assertOk()->assertSeeInOrder(['RA-22002', 'RA-22003'])
            ->assertDontSee('RA-22001')->assertDontSee('RA-22004')->assertDontSee('RA-22005');
        $this->get("/planes/{$own->id}")->assertOk()
            ->assertSee('bg-primary-subtle', false)
            ->assertSee('Комментарий друга')->assertSee('Комментарий другого пользователя');

        $this->delete('/users/friend/friendship');
        $this->get("/planes/{$own->id}")->assertOk()->assertDontSee('bg-primary-subtle', false);
        $this->get('/feed')->assertOk()->assertDontSee('RA-22002');
    }

    public function test_comments_survive_soft_deletion_and_are_removed_with_a_force_deleted_aircraft(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $plane = $this->plane($owner, 'RA-33001');

        $this->actingAs($owner)->post("/planes/{$plane->id}/comments", ['body' => 'История карточки']);
        $this->delete("/planes/{$plane->id}");
        $this->assertDatabaseCount('plane_comments', 1);
        $this->post("/planes/{$plane->id}/comments", ['body' => 'Новый комментарий'])->assertNotFound();
        $this->actingAs($admin)->get("/planes/{$plane->id}")->assertSee('История карточки')
            ->assertDontSee('Добавить комментарий');
        $this->delete("/planes/{$plane->id}/force")->assertRedirect();
        $this->assertSame(0, PlaneComment::count());
    }

    private function plane(User $owner, string $tailNumber, string $date = '2020-01-01'): Plane
    {
        $plane = $owner->planes()->make([
            'brand' => 'Airbus',
            'model' => 'A320NEO',
            'tail_number' => $tailNumber,
            'cruise_speed' => 830,
        ]);
        $plane->created_at = $date;
        $plane->save();

        return $plane;
    }
}
