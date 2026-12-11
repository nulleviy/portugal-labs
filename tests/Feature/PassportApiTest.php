<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\ClientRepository;
use phpseclib4\Crypt\RSA;
use Tests\TestCase;

class PassportApiTest extends TestCase
{
    use RefreshDatabase;

    private function configurePassport(): void
    {
        $key = RSA::createKey(2048);
        config([
            'passport.private_key' => (string) $key,
            'passport.public_key' => (string) $key->getPublicKey(),
        ]);
        app(ClientRepository::class)->createPersonalAccessGrantClient('Тестовый клиент', 'users');
    }

    public function test_profile_issues_a_real_bearer_token_only_once(): void
    {
        $this->seed();
        $this->configurePassport();
        $ana = User::where('username', 'ana')->sole();
        $rui = User::where('username', 'rui')->sole();
        $porto = City::where('name', 'Порту')->sole();
        $this->post('/profile/api-token')->assertRedirect('/login');
        $this->get('/api/cities')->assertUnauthorized()->assertJsonPath('message', 'Передайте действующий Bearer-токен.');

        $this->actingAs($ana)->get('/profile')->assertOk()->assertDontSee('issued-api-token', false);
        $response = $this->post('/profile/api-token')->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        preg_match('/<textarea id="issued-api-token"[^>]*>([^<]+)<\/textarea>/', $response->getContent(), $matches);
        $token = trim($matches[1] ?? '');
        $this->assertNotEmpty($token);
        $personalToken = $ana->tokens()->sole();
        $this->assertEqualsWithDelta(30, now()->floatDiffInDays($personalToken->expires_at), 0.01);
        $this->get('/profile')->assertOk()->assertDontSee($token);
        $this->actingAs($rui)->get('/profile')->assertOk()->assertDontSee($token);

        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/cities/'.$porto->id)->assertOk()
            ->assertJsonPath('data.is_friend', true)->assertDontSee($token);
        $personalToken->revoke();
        Auth::forgetGuards();
        $this->getJson('/api/cities')->assertUnauthorized();
    }

    public function test_city_api_returns_resource_and_enforces_validation_and_ownership(): void
    {
        $this->seed();
        $this->configurePassport();
        Storage::fake('public');
        $ana = User::where('username', 'ana')->sole();
        $rui = User::where('username', 'rui')->sole();
        $admin = User::where('username', 'marta')->sole();
        $porto = City::where('name', 'Порту')->sole();

        $this->withToken('invalid')->getJson('/api/cities')->assertUnauthorized();
        Auth::forgetGuards();
        $this->withToken($ana->createToken('Ана')->accessToken)->getJson('/api/cities')->assertOk()->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0.is_friend', false)->assertJsonPath('data.1.is_friend', true)
            ->assertJsonMissingPath('data.0.password')->assertJsonMissingPath('data.0.email');
        $this->get('/api/cities/invalid')->assertNotFound()->assertJsonPath('message', 'Запись или маршрут не найдены.');
        $this->getJson('/api/cities/999999')->assertNotFound();

        $payload = [
            'name' => 'Брага', 'summary' => 'Краткое описание города Брага.',
            'description' => 'Подробное описание города Брага для проверки создания и изменения через API.',
        ];
        $this->postJson('/api/cities', $payload)->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->postJson('/api/cities', ['name' => 'поРтУ'])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'summary', 'description', 'image']);
        $result = $this->post('/api/cities', $payload + [
            'image' => UploadedFile::fake()->image('braga.jpg', 10, 20),
            'user_id' => $rui->id,
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.user_id', $ana->id);
        $id = $result->json('data.id');
        $image = City::findOrFail($id)->image_path;
        Storage::disk('public')->assertExists($image);
        $this->putJson('/api/cities/'.$id, array_replace($payload, ['name' => 'ПОртУ']))
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->putJson('/api/cities/'.$id, array_replace($payload, ['name' => 'брага']))
            ->assertOk()->assertJsonPath('data.name', 'брага');
        $this->putJson('/api/cities/'.$id, array_replace($payload, ['name' => 'Брага обновлённая']))
            ->assertOk()->assertJsonPath('data.name', 'Брага обновлённая');
        $this->assertSame($image, City::findOrFail($id)->image_path);
        $this->putJson('/api/cities/'.$porto->id, $payload)->assertForbidden();

        Auth::forgetGuards();
        $this->withToken($admin->createToken('Марта')->accessToken)
            ->putJson('/api/cities/'.$porto->id, [
                'name' => 'Порту обновлённый', 'summary' => $porto->summary, 'description' => $porto->description,
            ])
            ->assertOk()->assertJsonPath('data.user_id', $rui->id);
    }

    public function test_comment_api_includes_the_city_and_keeps_owner_and_city_unchanged(): void
    {
        $this->seed();
        $this->configurePassport();
        $ana = User::where('username', 'ana')->sole();
        $rui = User::where('username', 'rui')->sole();
        $admin = User::where('username', 'marta')->sole();
        $lisbon = City::where('name', 'Лиссабон')->sole();
        $porto = City::where('name', 'Порту')->sole();
        $foreign = Comment::whereBelongsTo($rui)->sole();

        $this->getJson('/api/comments')->assertUnauthorized();
        Auth::forgetGuards();
        $this->withToken($ana->createToken('Ана')->accessToken)->getJson('/api/comments')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/comments/'.$foreign->id)->assertOk()
            ->assertJsonPath('data.is_friend', true)->assertJsonPath('data.city.id', $lisbon->id)
            ->assertJsonPath('data.city.is_friend', false)->assertJsonMissingPath('data.city.password');
        $this->getJson('/api/comments/999999')->assertNotFound();
        $this->postJson('/api/comments', ['text' => ' ', 'city_id' => 999999])->assertUnprocessable()
            ->assertJsonValidationErrors(['text', 'city_id']);
        $created = $this->postJson('/api/comments', [
            'text' => 'Хороший город', 'city_id' => $porto->id, 'user_id' => $rui->id,
        ])->assertCreated()->assertJsonPath('data.user_id', $ana->id)->assertJsonPath('data.is_friend', false)
            ->assertJsonPath('data.city.is_friend', true)->json('data.id');
        $this->putJson('/api/comments/'.$created, ['text' => str_repeat('а', 1001)])
            ->assertUnprocessable()->assertJsonValidationErrors('text');
        $this->putJson('/api/comments/'.$created, [
            'text' => 'Новый текст', 'user_id' => $rui->id, 'city_id' => $lisbon->id,
        ])->assertOk()->assertJsonPath('data.city_id', $porto->id)->assertJsonPath('data.user_id', $ana->id)
            ->assertJsonPath('data.text', 'Новый текст');
        $this->putJson('/api/comments/'.$foreign->id, ['text' => 'Чужой комментарий'])->assertForbidden();

        $adminToken = $admin->createToken('Марта')->accessToken;
        Auth::forgetGuards();
        $this->withToken($adminToken)->putJson('/api/comments/'.$foreign->id, ['text' => 'Модерация'])->assertOk();

        Auth::forgetGuards();
        $this->actingAs($rui, 'web')->delete(route('cities.destroy', $porto))->assertRedirect('/cities');
        Auth::forgetGuards();
        $this->withToken($adminToken)->getJson('/api/cities/'.$porto->id)->assertNotFound();
        $this->getJson('/api/comments/'.$created)->assertNotFound();
        $this->putJson('/api/comments/'.$created, ['text' => 'Скрыт'])->assertNotFound();
        $this->postJson('/api/comments', ['city_id' => $porto->id, 'text' => 'Скрыт'])
            ->assertUnprocessable()->assertJsonValidationErrors('city_id');
        $this->getJson('/api/comments')->assertOk()->assertJsonCount(2, 'data');
    }
}
