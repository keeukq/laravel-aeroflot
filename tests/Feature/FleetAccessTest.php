<?php

namespace Tests\Feature;

use App\Models\Plane;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\TestCase;

class FleetAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_register_log_in_and_log_out(): void
    {
        $this->get('/')->assertRedirect('/planes');
        $this->get('/planes')->assertRedirect('/login');
        $this->get('/planes/create')->assertRedirect('/login');
        $this->post('/planes')->assertRedirect('/login');
        $this->get('/users')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Вход');
        $this->get('/register')->assertOk()->assertSee('Регистрация');

        $data = [
            'name' => 'Диспетчер',
            'username' => 'dispatcher',
            'email' => 'dispatcher@example.test',
            'password' => 'flight-demo-password',
            'password_confirmation' => 'flight-demo-password',
            'is_admin' => true,
        ];

        $this->post('/register', $data)->assertRedirect('/planes');
        $user = User::firstWhere('username', 'dispatcher');
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->is_admin);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->post('/register', array_replace($data, ['email' => 'new@example.test']))
            ->assertSessionHasErrors('username');
        $this->post('/login', ['email' => $user->email, 'password' => 'incorrect'])
            ->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => $data['password']])
            ->assertRedirect('/planes');
        $this->assertAuthenticatedAs($user);
    }

    public function test_owners_can_create_update_and_soft_delete_their_own_planes(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['username' => 'owner']);
        $other = User::factory()->create(['username' => 'other']);
        $this->actingAs($owner)->get('/planes/create')->assertOk();

        $this->post('/planes', [
            ...$this->planeData('RA-90001'),
            'user_id' => $other->id,
            'image' => UploadedFile::fake()->image('plane.png'),
        ])->assertSessionHasNoErrors()->assertRedirect('/planes');

        $plane = Plane::firstWhere('tail_number', 'RA-90001');
        $this->assertTrue($plane->user->is($owner));
        $this->get('/planes')->assertOk()->assertSee('RA-90001')->assertSee('Изменить');
        $this->get("/planes/{$plane->id}/edit")->assertOk();
        $this->put("/planes/{$plane->id}", [
            ...$this->planeData('RA-90001'), 'cruise_speed' => 840,
        ])->assertSessionHasNoErrors()->assertRedirect('/users/owner/planes');
        $this->assertSame(840, $plane->fresh()->cruise_speed);

        $this->delete("/planes/{$plane->id}")->assertRedirect('/users/owner/planes');
        $this->assertSoftDeleted($plane);
        Storage::disk('public')->assertExists($plane->image);
        $this->get('/planes')->assertOk()->assertDontSee('RA-90001');
        $this->patch("/planes/{$plane->id}/restore")->assertForbidden();
        $this->delete("/planes/{$plane->id}/force")->assertForbidden();
    }

    public function test_visitors_can_browse_other_fleets_but_cannot_change_them(): void
    {
        $owner = User::factory()->create(['username' => 'owner']);
        $visitor = User::factory()->create(['username' => 'visitor']);
        $plane = $owner->planes()->create($this->planeData('RA-90002'));

        $this->actingAs($visitor)->get('/planes')->assertOk()->assertDontSee('RA-90002');
        $this->get('/users')->assertOk()->assertSee('/users/owner/planes');
        $this->get("/users/id/{$owner->id}/planes")->assertRedirect('/users/owner/planes');
        $this->get('/users/owner/planes')->assertOk()->assertSee('RA-90002')
            ->assertDontSee('Изменить')->assertDontSee('Удалить');
        $this->get("/planes/{$plane->id}")->assertOk()->assertDontSee('Изменить');
        $this->get("/planes/{$plane->id}/edit")->assertForbidden();
        $this->put("/planes/{$plane->id}", $this->planeData('RA-99999'))->assertForbidden();
        $this->delete("/planes/{$plane->id}")->assertForbidden();

        $this->expectException(AuthorizationException::class);
        $plane->delete();
    }

    public function test_a_soft_deleted_plane_releases_its_tail_number(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['username' => 'owner']);
        $anotherOwner = User::factory()->create(['username' => 'second-owner']);
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $data = $this->planeData('RA-90888');
        $original = $owner->planes()->create($data);

        $this->actingAs($owner)->delete("/planes/{$original->id}")->assertRedirect('/users/owner/planes');
        $this->assertSoftDeleted($original);

        $this->actingAs($anotherOwner)->post('/planes', [
            ...$data, 'image' => UploadedFile::fake()->image('replacement.png'),
        ])->assertSessionHasNoErrors()->assertRedirect('/planes');
        $replacement = Plane::where('tail_number', $original->tail_number)->sole();
        $this->assertSame($anotherOwner->id, $replacement->user_id);
        $this->assertDatabaseCount('planes', 2);

        $this->post('/planes', [
            ...$data, 'image' => UploadedFile::fake()->image('duplicate.png'),
        ])->assertSessionHasErrors('tail_number');

        $this->actingAs($admin)->patch("/planes/{$original->id}/restore")
            ->assertRedirect('/users/owner/planes')
            ->assertSessionHas('error', 'Самолёт не восстановлен. Бортовой номер RA-90888 уже используется активным самолётом.');
        $this->assertSoftDeleted($original);
        $this->get('/users/owner/planes')->assertSee('Самолёт не восстановлен.');

        $this->delete("/planes/{$replacement->id}")->assertRedirect('/users/second-owner/planes');
        $this->patch("/planes/{$original->id}/restore")->assertRedirect('/users/owner/planes');
        $this->assertNotSoftDeleted($original);
        $this->assertSoftDeleted($replacement);
    }

    public function test_administrators_can_manage_planes_including_deleted_planes(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['username' => 'owner']);
        $admin = User::factory()->create(['username' => 'admin']);
        $admin->forceFill(['is_admin' => true])->save();
        $plane = $owner->planes()->create([
            ...$this->planeData('RA-90003'), 'image' => 'planes/shared.png',
        ]);
        $other = $owner->planes()->create([
            ...$this->planeData('RA-90004'), 'image' => 'planes/shared.png',
        ]);
        Storage::disk('public')->put($plane->image, 'example');

        $this->actingAs($admin)->get('/users/owner/planes')->assertOk()->assertSee('Изменить');
        $this->delete("/planes/{$plane->id}/force")->assertForbidden();
        $this->put("/planes/{$plane->id}", [
            ...$this->planeData('RA-90003'), 'cruise_speed' => 841,
        ])->assertSessionHasNoErrors()->assertRedirect('/users/owner/planes');
        $this->assertSame(841, $plane->fresh()->cruise_speed);
        $this->delete("/planes/{$plane->id}")->assertRedirect('/users/owner/planes');
        $this->assertSoftDeleted($plane);
        $this->get('/users/owner/planes')->assertOk()->assertSee('Восстановить')->assertSee('Удалить навсегда');
        $this->get("/planes/{$plane->id}", ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('RA-90003');
        $this->patch("/planes/{$plane->id}/restore")->assertRedirect('/users/owner/planes');
        $this->assertNotSoftDeleted($plane);
        $this->delete("/planes/{$plane->id}")->assertRedirect('/users/owner/planes');
        $this->delete("/planes/{$plane->id}/force")->assertRedirect('/users/owner/planes');
        $this->assertModelMissing($plane);
        Storage::disk('public')->assertExists($plane->image);
        $this->delete("/planes/{$other->id}")->assertRedirect('/users/owner/planes');
        $this->delete("/planes/{$other->id}/force")->assertRedirect('/users/owner/planes');
        Storage::disk('public')->assertMissing($other->image);
    }

    private function planeData(string $tailNumber): array
    {
        return [
            'brand' => 'Airbus',
            'model' => 'A320NEO',
            'tail_number' => $tailNumber,
            'cruise_speed' => 830,
            'commissioned_at' => '2020-01-01',
            'category' => config('planes.choices.category.2'),
            'length' => '37,57',
            'wingspan' => '35,8',
            'cabin' => '12C + 144Y',
            'mtow' => '75,5',
            'engine' => config('planes.choices.engine.0'),
            'altitude' => '12,1',
            'flight_range' => '4800',
            'names' => 'Ю. Гагарин',
        ];
    }
}
