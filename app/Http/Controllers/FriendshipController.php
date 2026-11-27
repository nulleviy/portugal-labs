<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\User;
use Illuminate\Http\Request;

class FriendshipController extends Controller
{
    public function index(Request $request)
    {
        $users = $request->user()->friends()->orderBy('username')->get();

        $friendIds = $users->pluck('id');

        return view('users.index', ['users' => $users, 'title' => 'Друзья', 'friendIds' => $friendIds]);
    }

    public function store(Request $request, User $friend)
    {
        $request->user()->addFriend($friend);

        return back()->with('status', 'Пользователь добавлен в друзья.');
    }

    public function destroy(Request $request, User $friend)
    {
        $request->user()->removeFriend($friend);

        return back()->with('status', 'Пользователь удалён из друзей.');
    }

    public function feed(Request $request)
    {
        $friends = $request->user()->friends()->select('users.id');
        $cities = City::with('user')
            ->whereIn('user_id', $friends)
            ->latest()
            ->orderByDesc('id')
            ->get();

        return view('cities.index', ['cities' => $cities, 'title' => 'Лента друзей']);
    }
}
