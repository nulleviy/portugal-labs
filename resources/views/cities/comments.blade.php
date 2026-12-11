<section class="mt-5" id="comments">
    <h2 class="h4">Комментарии</h2>

    <ul class="list-group mb-4">
        @forelse ($city->comments as $comment)
            <li @class(['list-group-item', 'bg-success-subtle' => $friendIds->contains($comment->user_id)])>
                <div class="d-flex flex-wrap gap-2 align-items-baseline">
                    <strong>{{ $comment->user->name }}</strong>
                    <time class="small text-body-secondary" datetime="{{ $comment->created_at->toAtomString() }}">
                        {{ $comment->created_at->format('d.m.Y H:i') }}
                    </time>
                </div>
                <p class="city-description mb-0">{{ $comment->text }}</p>
                @unless($city->trashed())
                    @can('manage-comment', $comment)
                        <a class="small" href="{{ route('comments.edit', [$city, $comment]) }}">Редактировать комментарий</a>
                    @endcan
                @endunless
            </li>
        @empty
            <li class="list-group-item">Комментариев пока нет.</li>
        @endforelse
    </ul>

    @if (auth()->check() && !$city->trashed())
        <form method="post" action="{{ route('comments.store', $city) }}" class="col-lg-8">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="text">Ваш комментарий</label>
                <textarea class="form-control @error('text') is-invalid @enderror" id="text" name="text"
                          required maxlength="{{ \App\Models\Comment::TEXT_MAX }}" rows="3">{{ old('text') }}</textarea>
                @error('text') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <button class="btn btn-dark">Отправить комментарий</button>
        </form>
    @elseif (!auth()->check())
        <a href="{{ route('login') }}">Войдите, чтобы оставить комментарий</a>
    @endif
</section>
