<?php

namespace App\Http\Controllers;

use App\Models\City;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, City $city)
    {
        $data = $request->validate(['text' => ['required', 'string', 'max:1000']]);

        $city->comments()->create([
            'text' => $data['text'],
            'user_id' => $request->user()->id,
        ]);

        return redirect()->route('cities.show', $city)->with('status', 'Комментарий добавлен.');
    }
}
