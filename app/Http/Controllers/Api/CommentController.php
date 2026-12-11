<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CommentResource;
use App\Models\City;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CommentController extends Controller
{
    public function index()
    {
        $comments = Comment::whereHas('city', fn ($query) => $query->whereNull('cities.deleted_at'))
            ->with('city')->orderBy('id')->get();

        return CommentResource::collection($comments);
    }

    public function show(Comment $comment): CommentResource
    {
        abort_if($comment->city->trashed(), 404);

        return new CommentResource($comment);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'city_id' => ['bail', 'required', 'integer', Rule::exists('cities', 'id')->withoutTrashed()],
            'text' => Comment::TEXT_RULES,
        ]);
        $city = City::findOrFail($data['city_id']);
        $comment = $city->comments()->create([
            'user_id' => $request->user()->id,
            'text' => $data['text'],
        ]);
        $comment->setRelation('city', $city);

        return (new CommentResource($comment))->response()->setStatusCode(201);
    }

    public function update(Request $request, Comment $comment): CommentResource
    {
        abort_if($comment->city->trashed(), 404);
        Gate::authorize('manage-comment', $comment);
        $comment->update($request->validate(['text' => Comment::TEXT_RULES]));

        return new CommentResource($comment);
    }
}
