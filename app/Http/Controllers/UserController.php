<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::orderBy('username')->get();
        $friendIds = $request->user()->friends()->pluck('users.id');

        return view('users.index', [
            'users' => $users,
            'title' => 'Пользователи',
            'friendIds' => $friendIds,
        ]);
    }

    public function cities(User $user)
    {
        $query = $user->cities()->with('user')->orderBy('id');
        if (Gate::allows('moderate-cities')) {
            $query->withTrashed();
        }

        return view('cities.index', [
            'cities' => $query->get(),
            'title' => 'Города пользователя @'.$user->username,
        ]);
    }
}
