<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class RelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_comments_record_the_city_and_current_user(): void
    {
        $this->seed();
        $ana = User::where('username', 'ana')->sole();
        $rui = User::where('username', 'rui')->sole();
        $lisbon = $ana->cities()->where('name', 'Лиссабон')->sole();
        $porto = $rui->cities()->where('name', 'Порту')->sole();

        $this->post(route('comments.store', $lisbon), ['text' => 'Гость'])->assertRedirect('/login');
        $this->actingAs($ana);
        $this->post(route('comments.store', $lisbon), ['text' => '   '])->assertSessionHasErrors('text');
        $this->post(route('comments.store', $porto), ['text' => str_repeat('а', 1001)])->assertSessionHasErrors('text');

        $ownText = 'Комментарий к своему городу.';
        $otherText = '<script>alert(1)</script> Комментарий к чужому городу.';
        $this->post(route('comments.store', $lisbon), ['text' => $ownText])->assertRedirect();
        $this->post(route('comments.store', $porto), [
            'text' => $otherText, 'user_id' => $rui->id, 'city_id' => $lisbon->id,
        ])->assertRedirect();

        $comment = $ana->comments()->where('text', $otherText)->sole();
        $this->assertTrue($comment->user->is($ana));
        $this->assertTrue($comment->city->is($porto));
        $this->assertTrue($porto->comments()->whereKey($comment->id)->exists());
        $this->assertTrue($lisbon->comments()->where('text', $ownText)->exists());
        $this->get(route('cities.show', $porto))->assertOk()->assertSee($otherText)->assertDontSee($otherText, false);

        $this->actingAs($rui)->delete(route('cities.destroy', $porto))->assertRedirect();
        $this->post(route('comments.store', $porto), ['text' => 'В корзину'])->assertNotFound();
        $this->assertModelExists($comment);

        $admin = User::where('username', 'marta')->sole();
        $admin->is_admin = true;
        $admin->save();
        $this->actingAs($admin)->patch(route('cities.restore', $porto))->assertRedirect();
        $this->get(route('cities.show', $porto))->assertSee($otherText);
        $this->delete(route('cities.destroy', $porto))->assertRedirect();
        $this->delete(route('cities.force', $porto))->assertRedirect();
        $this->assertModelMissing($comment);
        $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
    }

    public function test_friendship_is_mutual_unique_and_removable(): void
    {
        $this->seed();
        $ana = User::where('username', 'ana')->sole();
        $marta = User::where('username', 'marta')->sole();

        $this->get('/friends')->assertRedirect('/login');
        $this->get('/feed')->assertRedirect('/login');
        $this->post('/friends/marta')->assertRedirect('/login');
        $this->actingAs($ana)->post('/friends/ana')->assertUnprocessable();
        $this->assertDatabaseCount('friendships', 2);
        $this->post('/friends/marta')->assertRedirect();
        $this->post('/friends/marta')->assertRedirect();
        $this->assertDatabaseCount('friendships', 4);
        $this->assertTrue($ana->friends()->whereKey($marta->id)->exists());
        $this->assertTrue($marta->friends()->whereKey($ana->id)->exists());
        $this->get('/friends')->assertSee('@marta')->assertSee('@rui');
        $this->actingAs($marta)->delete('/friends/ana')->assertRedirect();
        $this->assertFalse($ana->friends()->whereKey($marta->id)->exists());
        $this->assertFalse($marta->friends()->whereKey($ana->id)->exists());
        $this->assertDatabaseCount('friendships', 2);
    }

    public function test_comment_editing_requires_the_author_or_admin(): void
    {
        $this->seed();
        $ana = User::where('username', 'ana')->sole();
        $rui = User::where('username', 'rui')->sole();
        $admin = User::where('username', 'marta')->sole();
        $lisbon = City::where('name', 'Лиссабон')->sole();
        $porto = City::where('name', 'Порту')->sole();
        $comment = $lisbon->comments()->where('user_id', $rui->id)->sole();
        $edit = route('comments.edit', [$lisbon, $comment]);
        $update = route('comments.update', [$lisbon, $comment]);

        $this->get($edit)->assertRedirect('/login');
        $this->put($update, ['text' => 'Гость'])->assertRedirect('/login');
        $this->actingAs($ana)->get(route('cities.show', $lisbon))->assertDontSee($edit);
        $this->get($edit)->assertForbidden();
        $this->put($update, ['text' => 'Изменение без прав'])->assertForbidden();
        $this->actingAs($rui)->get($edit)->assertOk()->assertSee($comment->text);
        $this->put(route('comments.update', [$porto, $comment]), ['text' => 'Чужой город'])->assertNotFound();
        $this->put($update, ['text' => '  '])->assertSessionHasErrors('text');
        $this->put($update, ['text' => 'Исправлено автором', 'user_id' => $ana->id, 'city_id' => $porto->id])
            ->assertRedirect(route('cities.show', $lisbon).'#comments');
        $this->assertSame($rui->id, $comment->refresh()->user_id);
        $this->assertSame($lisbon->id, $comment->city_id);
        $this->actingAs($admin)->put($update, ['text' => 'Исправлено администратором'])->assertRedirect();
        $this->assertSame('Исправлено администратором', $comment->refresh()->text);
        $this->delete(route('cities.destroy', $lisbon))->assertRedirect();
        $this->get($edit)->assertNotFound();
    }

    public function test_database_rejects_duplicate_friendship_rows(): void
    {
        $this->seed();
        $ana = User::where('username', 'ana')->sole();
        $rui = User::where('username', 'rui')->sole();

        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('friendships')->insert(['user_id' => $ana->id, 'friend_id' => $rui->id]);
    }

    public function test_friendship_repairs_a_missing_reverse_row_and_rolls_back_on_failure(): void
    {
        $ana = User::factory()->create();
        $rui = User::factory()->create();
        $marta = User::factory()->create();
        $ana->friends()->attach($rui);

        $ana->addFriend($rui);
        $this->assertDatabaseCount('friendships', 2);
        $this->assertTrue($rui->friends()->whereKey($ana->id)->exists());

        Event::listen('friendship.added', function () {
            throw new \RuntimeException('Ошибка в обработчике события');
        });

        try {
            $ana->addFriend($marta);
            $this->fail('Исключение должно прервать транзакцию.');
        } catch (\RuntimeException $error) {
            $this->assertSame('Ошибка в обработчике события', $error->getMessage());
        }

        $this->assertDatabaseCount('friendships', 2);
        $this->assertFalse($marta->friends()->exists());
    }

    public function test_feed_orders_active_friends_cities_and_highlights_their_comments(): void
    {
        $this->seed();
        $ana = User::where('username', 'ana')->sole();
        $rui = User::where('username', 'rui')->sole();
        $lisbon = City::where('name', 'Лиссабон')->sole();
        $coimbra = City::where('name', 'Коимбра')->sole();
        $friendsComment = Comment::where('text', 'like', 'Трамвай%')->sole();

        $this->get(route('cities.show', $lisbon))->assertDontSee('bg-success-subtle', false);
        $this->actingAs($ana)->get('/feed')->assertOk()
            ->assertSeeInOrder(['>Коимбра</h3>', '>Порту</h3>'], false)->assertDontSee(['Лиссабон', 'Синтра', 'Фару']);
        $response = $this->get(route('cities.show', $lisbon))->assertOk();
        $this->assertMatchesRegularExpression('/bg-success-subtle[^>]*>.*?Руй.*?Трамвай/s', $response->getContent());
        $this->assertSame(1, substr_count($response->getContent(), 'bg-success-subtle'));
        $this->assertTrue($friendsComment->user->is($rui));

        $this->actingAs($rui)->delete(route('cities.destroy', $coimbra))->assertRedirect();
        $this->actingAs($ana)->get('/feed')->assertSee('Порту')->assertDontSee('Коимбра');
        $this->delete('/friends/rui')->assertRedirect();
        $this->get('/feed')->assertSee('Городов пока нет.');
        $this->get(route('cities.show', $lisbon))->assertDontSee('bg-success-subtle', false);
    }
}
