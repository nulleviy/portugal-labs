<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use RuntimeException;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return view('profile.show', ['user' => $request->user()]);
    }

    public function createToken(Request $request, ClientRepository $clients)
    {
        try {
            if (!Schema::hasTable('oauth_clients') ||
                (!config('passport.private_key') && !is_readable(Passport::keyPath('oauth-private.key'))) ||
                (!config('passport.public_key') && !is_readable(Passport::keyPath('oauth-public.key')))) {
                throw new RuntimeException('Настройка Passport не завершена.');
            }
            $clients->personalAccessClient('users');
        } catch (RuntimeException) {
            return redirect()->to(route('profile.show').'#api-token')->withErrors([
                'token' => 'API ещё не настроен. Выполните команды настройки Passport из README.md.',
            ]);
        }

        $user = $request->user();
        $token = $user->createToken('Города Португалии')->accessToken;

        return response()->view('profile.show', compact('user', 'token'))->header('Cache-Control', 'no-store');
    }
}
