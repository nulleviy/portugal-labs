<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CityValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_names_and_field_limits_are_checked_on_server(): void
    {
        $this->seed();
        $ana = User::where('username', 'ana')->sole();
        $rui = User::where('username', 'rui')->sole();
        $lisbon = $ana->cities()->firstOrFail();
        $porto = $rui->cities()->firstOrFail();

        $this->getJson('/cities/check-name?name=Lisbon')->assertUnauthorized();
        $this->actingAs($ana)->getJson('/cities/check-name?name='.urlencode(' '.$lisbon->name.' '))
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->getJson('/cities/check-name/'.$lisbon->id.'?name='.urlencode($lisbon->name))->assertOk();
        $this->getJson('/cities/check-name/'.$porto->id.'?name=Different')->assertForbidden();
        $this->post('/cities', ['name' => $lisbon->name])->assertSessionHasErrors('name');
        $this->put(route('cities.update', $lisbon), [
            'name' => $porto->name, 'summary' => str_repeat('а', 241), 'description' => str_repeat('а', 5001),
        ])->assertSessionHasErrors(['name', 'summary', 'description']);
        $this->put(route('cities.update', $lisbon), [
            'name' => str_repeat('а', 101), 'summary' => '   ', 'description' => '   ',
        ])->assertSessionHasErrors(['name', 'summary', 'description']);
        $this->assertSame($ana->id, $lisbon->refresh()->user_id);
    }

    public function test_detail_links_skip_removed_cities_and_bad_ids_return_404(): void
    {
        $this->seed();
        $ana = User::where('username', 'ana')->sole();
        $rui = User::where('username', 'rui')->sole();
        $lisbon = $ana->cities()->firstOrFail();
        $porto = $rui->cities()->firstOrFail();
        $sintra = $ana->cities()->where('name', 'Синтра')->sole();

        foreach (['/cities/text', '/cities/999999', '/cities/-1', '/cities/1.5', '/users/id/text/cities'] as $url) {
            $this->actingAs($ana)->get($url)->assertNotFound();
        }

        $this->get(route('cities.show', $lisbon))->assertOk()->assertDontSee('data-city-previous', false)
            ->assertSee('data-city-next href="'.route('cities.show', $porto).'"', false);
        $this->actingAs($rui)->delete(route('cities.destroy', $porto))->assertRedirect('/cities');
        $this->get(route('cities.show', $lisbon))->assertOk()
            ->assertSee('data-city-next href="'.route('cities.show', $sintra).'"', false);
    }
}
