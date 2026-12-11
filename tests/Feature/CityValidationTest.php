<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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
        $faro = City::where('name', 'Фару')->sole();

        foreach (['/cities/text', '/cities/999999', '/cities/-1', '/cities/1.5', '/users/id/text/cities'] as $url) {
            $this->actingAs($ana)->get($url)->assertNotFound();
        }

        $this->get(route('cities.show', $lisbon))->assertOk()
            ->assertSee('data-city-previous href="'.route('cities.show', $faro).'"', false)
            ->assertSee('data-city-next href="'.route('cities.show', $porto).'"', false);
        $this->get(route('cities.show', $faro))->assertOk()
            ->assertSee('data-city-next href="'.route('cities.show', $lisbon).'"', false);
        $this->actingAs($rui)->delete(route('cities.destroy', $porto))->assertRedirect('/cities');
        $this->get(route('cities.show', $lisbon))->assertOk()
            ->assertSee('data-city-next href="'.route('cities.show', $sintra).'"', false);
    }

    public function test_cyrillic_names_are_compared_without_case_on_create_edit_and_live_check(): void
    {
        $this->seed();
        $ana = User::where('username', 'ana')->sole();
        $lisbon = City::where('name', 'Лиссабон')->sole();
        $sintra = City::where('name', 'Синтра')->sole();
        $newFields = ['name' => 'лиссабон', 'summary' => $lisbon->summary, 'description' => $lisbon->description];

        $this->actingAs($ana)->getJson('/cities/check-name?name='.urlencode('лИсСаБоН'))
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->post('/cities', $newFields + ['image' => UploadedFile::fake()->image('city.jpg')])
            ->assertSessionHasErrors('name');
        $this->put(route('cities.update', $sintra), $newFields)->assertSessionHasErrors('name');
        $this->assertSame('Синтра', $sintra->fresh()->name);

        $this->getJson('/cities/check-name/'.$lisbon->id.'?name='.urlencode('ЛИССАБОН'))->assertOk();
        $this->put(route('cities.update', $lisbon), $newFields)->assertRedirect(route('cities.show', $lisbon));
        $this->assertSame('лиссабон', $lisbon->fresh()->name);

        $this->delete(route('cities.destroy', $lisbon))->assertRedirect('/cities');
        $this->getJson('/cities/check-name?name='.urlencode('ЛИССАБОН'))->assertUnprocessable();
        $this->post('/cities', $newFields + ['image' => UploadedFile::fake()->image('city.jpg')])
            ->assertSessionHasErrors('name');
        $this->assertSoftDeleted($lisbon);
        $this->assertDatabaseCount('cities', 5);
    }

    public function test_unique_name_index_rejects_a_second_write_with_the_same_key(): void
    {
        $this->seed();
        $this->actingAs(User::where('username', 'ana')->sole());

        try {
            (new City)->saveDetails([
                'name' => 'лиссабон', 'summary' => 'Кратко', 'description' => 'Подробно',
                'image_path' => 'cities/lisbon.jpg',
            ]);
            $this->fail('Индекс должен отклонить совпадающее название.');
        } catch (ValidationException $error) {
            $this->assertSame(['Это название города уже занято.'], $error->errors()['name']);
        }
        $this->assertDatabaseCount('cities', 5);
    }

    public function test_migration_preserves_existing_case_variants_and_checks_them_after_rename(): void
    {
        $this->seed();
        $ana = User::where('username', 'ana')->sole();
        $lisbon = City::where('name', 'Лиссабон')->sole();
        $oldFields = $lisbon->getAttributes();
        unset($oldFields['id'], $oldFields['name_key']);
        $oldFields['name'] = 'лиссабон';

        $migration = require database_path('migrations/2026_12_11_091645_add_city_name_key.php');
        $migration->down();
        $duplicateId = DB::table('cities')->insertGetId($oldFields);
        $migration->up();

        $this->assertDatabaseCount('cities', 6);
        $this->assertSame('лиссабон', $lisbon->fresh()->name_key);
        $this->assertDatabaseHas('cities', $oldFields + ['id' => $duplicateId, 'name_key' => null]);

        $this->actingAs($ana)->put(route('cities.update', $lisbon), [
            'name' => 'Новый Лиссабон', 'summary' => $lisbon->summary, 'description' => $lisbon->description,
        ])->assertRedirect();
        $this->getJson('/cities/check-name?name='.urlencode('ЛИССАБОН'))->assertUnprocessable();
        $this->getJson('/cities/check-name/'.$duplicateId.'?name='.urlencode('ЛИССАБОН'))->assertOk();
        $this->put(route('cities.update', $duplicateId), [
            'name' => 'ЛИССАБОН', 'summary' => $lisbon->summary, 'description' => $lisbon->description,
        ])->assertRedirect();
        $this->assertDatabaseHas('cities', ['id' => $duplicateId, 'name' => 'ЛИССАБОН', 'name_key' => null]);
    }

    public function test_original_text_rules_apply_on_form_submit_and_live_requests(): void
    {
        $this->seed();
        $ana = User::where('username', 'ana')->sole();
        $lisbon = City::where('name', 'Лиссабон')->sole();
        $duplicate = [
            'name' => 'Брага',
            'summary' => str_replace(' ', '  ', $lisbon->summary),
            'description' => mb_strtoupper($lisbon->description),
        ];
        $this->actingAs($ana)->post('/cities', $duplicate)->assertSessionHasErrors(['summary', 'description']);
        foreach (['summary', 'description'] as $field) {
            $this->postJson('/cities/check-field/'.$field, [$field => $duplicate[$field]])
                ->assertUnprocessable()->assertJsonValidationErrors($field);
            $this->postJson('/cities/check-field/'.$field.'/'.$lisbon->id, [$field => $duplicate[$field]])->assertOk();
        }
        $this->postJson('/cities/check-field/name', ['name' => 'Б'])->assertUnprocessable();
        $this->postJson('/cities/check-field/summary', ['summary' => 'Мало'])->assertUnprocessable();
        $this->postJson('/cities/check-field/description', ['description' => 'Мало'])->assertUnprocessable();
        $this->put(route('cities.update', $lisbon), [
            'name' => '!Лиссабон', 'summary' => '#'.$lisbon->summary, 'description' => '3'.$lisbon->description,
        ])->assertSessionHasErrors(['name', 'summary', 'description']);
        $this->put(route('cities.update', $lisbon), $lisbon->only(['name', 'summary', 'description']))->assertRedirect();
    }
}
