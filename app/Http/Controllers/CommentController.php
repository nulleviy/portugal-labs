<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function store(Request $request, City $city)
    {
        $data = $request->validate(['text' => Comment::TEXT_RULES]);

        $city->comments()->create([
            'text' => $data['text'],
            'user_id' => $request->user()->id,
        ]);

        return redirect()->to(route('cities.show', $city).'#comments')->with('status', 'Комментарий добавлен.');
    }

    public function edit(City $city, Comment $comment)
    {
        Gate::authorize('manage-comment', $comment);

        return view('cities.edit-comment', compact('city', 'comment'));
    }

    public function update(Request $request, City $city, Comment $comment)
    {
        Gate::authorize('manage-comment', $comment);
        $comment->update($request->validate(['text' => Comment::TEXT_RULES]));

        return redirect()->to(route('cities.show', $city).'#comments')->with('status', 'Комментарий сохранён.');
    }
}
