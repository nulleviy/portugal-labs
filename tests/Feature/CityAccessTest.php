<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CityAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_breeze_registration_unique_username_login_and_logout(): void
    {
        $this->get('/register')->assertOk();
        $this->get('/login')->assertOk();
        $data = [
            'name' => 'Леонор', 'username' => 'leonor', 'email' => 'leonor@portugal.test',
            'password' => 'PortoSecret!', 'password_confirmation' => 'PortoSecret!', 'is_admin' => true,
        ];
        $this->post('/register', $data)->assertRedirect('/cities');
        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->is_admin);
        $this->assertNotSame($data['password'], $user->password);
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        $data['email'] = 'other@portugal.test';
        $this->post('/register', $data)->assertSessionHasErrors('username');
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => 'PortoSecret!'])->assertRedirect('/cities');
        $this->assertAuthenticatedAs($user);
    }

    public function test_ownership_gates_and_moderation(): void
    {
        $this->seed();
        $ana = User::where('username', 'ana')->sole();
        $rui = User::where('username', 'rui')->sole();
        $admin = User::where('username', 'marta')->sole();
        $admin->is_admin = true;
        $admin->save();

        $city = $rui->cities()->firstOrFail();
        $data = ['name' => 'Новый Порту', 'summary' => $city->summary, 'description' => $city->description];

        $this->get('/cities/create')->assertRedirect('/login');
        $this->get('/profile')->assertRedirect('/login');
        $this->get('/cities/trash')->assertRedirect('/login');
        $this->post('/cities', $data)->assertRedirect('/login');
        $this->put(route('cities.update', $city), $data)->assertRedirect('/login');
        $this->delete(route('cities.destroy', $city))->assertRedirect('/login');
        $this->get('/cities')->assertOk()->assertDontSee('>Добавить</a>', false);

        $this->actingAs($ana)->get('/users')->assertSee('/users/rui/cities');
        $this->get('/profile')->assertOk()->assertSee($ana->email)->assertDontSee($rui->email);
        $this->get('/cities/trash')->assertForbidden();
        $this->get('/users/rui/cities')->assertOk()->assertSee($city->name)->assertDontSee('Лиссабон');
        $this->get('/users/id/'.$rui->id.'/cities')->assertOk()->assertSee($city->name);
        $this->get(route('cities.show', $city))->assertOk()->assertDontSee(route('cities.edit', $city));
        $this->get(route('cities.edit', $city))->assertForbidden();
        $this->put(route('cities.update', $city), $data)->assertForbidden();
        $this->delete(route('cities.destroy', $city))->assertForbidden();
        $this->assertNotSoftDeleted($city);

        $this->actingAs($admin)->put(route('cities.update', $city), $data)->assertRedirect();
        $this->assertSame('Новый Порту', $city->refresh()->name);
        $this->delete(route('cities.destroy', $city))->assertRedirect('/cities');
        $this->assertSoftDeleted($city);

        $this->actingAs($ana)->get('/users/rui/cities')->assertDontSee('Новый Порту');
        $this->get(route('cities.show', $city))->assertNotFound();
        $this->patch(route('cities.restore', $city))->assertForbidden();
        $this->delete(route('cities.force', $city))->assertForbidden();

        $this->actingAs($admin)->get('/users/rui/cities')->assertSee('Мягко удалён')->assertSee('Новый Порту');
        $this->get('/cities/trash')->assertOk()->assertSee('Новый Порту')->assertDontSee('Лиссабон');
        $this->get(route('cities.show', $city))->assertSee('Восстановить');
        $this->patch(route('cities.restore', $city))->assertRedirect('/users/rui/cities');
        $this->assertNotSoftDeleted($city);
        $this->delete(route('cities.force', $city))->assertNotFound();
        $this->delete(route('cities.destroy', $city))->assertRedirect();
        $this->delete(route('cities.force', $city))->assertRedirect('/users/rui/cities');
        $this->assertModelMissing($city);
    }

    public function test_model_events_reject_mutations_outside_controller(): void
    {
        $this->seed();
        $ana = User::where('username', 'ana')->sole();
        $rui = User::where('username', 'rui')->sole();
        $own = $ana->cities()->firstOrFail();
        $foreign = $rui->cities()->firstOrFail();

        $this->actingAs($ana);
        $own->delete();
        $operations = [
            fn () => $foreign->update(['name' => 'Запрещено']),
            fn () => $foreign->delete(),
            fn () => $own->restore(),
            fn () => $own->forceDelete(),
            function () use ($own, $rui) {
                $own->user_id = $rui->id;
                $own->save();
            },
        ];

        foreach ($operations as $operation) {
            try {
                $operation();
                $this->fail('Изменение должно быть запрещено моделью.');
            } catch (AuthorizationException|\Symfony\Component\HttpKernel\Exception\HttpException $error) {
                $this->assertTrue(true);
            }
        }

        $this->assertSoftDeleted($own);
        $this->assertNotSoftDeleted($foreign);
        $this->assertSame($ana->id, $own->refresh()->user_id);
    }
}
