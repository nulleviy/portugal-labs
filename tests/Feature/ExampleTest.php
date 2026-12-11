<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_shows_five_seeded_cities_and_details(): void
    {
        $this->seed();
        $this->assertDatabaseCount('cities', 5);
        $this->get('/')->assertRedirect('/cities');
        $this->get('/cities')->assertOk()->assertSee(['Лиссабон', 'Порту', 'Синтра', 'Коимбра', 'Фару']);

        foreach (City::all() as $city) {
            $this->get(route('cities.show', $city))->assertOk()->assertSee($city->displayed_date);
            Storage::disk('public')->assertExists($city->image_path);
        }
    }

    public function test_form_validates_saves_resizes_edits_and_soft_deletes(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->get('/cities/create')->assertOk()->assertSee('maxlength="100"', false);
        $this->post('/cities', [])->assertSessionHasErrors(['name', 'summary', 'description', 'image']);
        $this->post('/cities', [
            'name' => 'Тест', 'summary' => 'Это краткое описание города.',
            'description' => 'Это подробное описание тестового города для проверки сохранения фотографии.',
            'image' => UploadedFile::fake()->create('invalid.pdf'),
        ])->assertSessionHasErrors('image');

        $this->post('/cities', [
            'name' => 'Тест', 'summary' => 'Это краткое описание города.',
            'description' => 'Это подробное описание тестового города для проверки сохранения фотографии.',
            'image' => UploadedFile::fake()->image('test.png', 450, 850),
            'user_id' => User::factory()->create()->id,
        ])->assertRedirect();

        $city = City::sole();
        $this->assertSame($user->id, $city->user_id);
        $firstImage = $city->image_path;
        $dimensions = getimagesize(Storage::disk('public')->path($firstImage));
        $this->assertSame([960, 600], array_slice($dimensions, 0, 2));
        $this->get(route('cities.edit', $city))->assertOk();
        $data = ['name' => 'Обновлён', 'summary' => $city->summary, 'description' => $city->description];
        $this->put(route('cities.update', $city), $data)->assertRedirect();
        $this->assertSame($firstImage, $city->refresh()->image_path);
        $this->put(route('cities.update', $city), $data + [
            'image' => UploadedFile::fake()->image('replacement.jpg'),
        ])->assertRedirect();
        $this->assertDatabaseHas('cities', ['id' => $city->id, 'name' => 'Обновлён']);
        Storage::disk('public')->assertMissing($firstImage);

        $this->delete(route('cities.destroy', $city))->assertRedirect('/cities');
        $this->assertSoftDeleted($city);
        Storage::disk('public')->assertExists($city->refresh()->image_path);
        $this->get(route('cities.show', $city))->assertNotFound();
    }
}
