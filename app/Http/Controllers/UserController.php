<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function index()
    {
        $users = User::orderBy('username')->get();

        return view('users.index', compact('users'));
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
