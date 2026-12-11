<section class="mt-4 border-top pt-3" id="comments" aria-labelledby="comments-heading">
    <h2 class="h5" id="comments-heading">Комментарии</h2>

    @forelse ($plane->comments as $comment)
        @php($fromFriend = $friendIds->has($comment->user_id))
        <article class="border rounded-2 p-3 mb-2 {{ $fromFriend ? 'border-primary bg-primary-subtle' : '' }}">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <a class="fw-semibold" href="{{ route('users.planes', $comment->user->username) }}">
                    {{ $comment->user->name }} {{ '@' . $comment->user->username }}
                </a>
                @if ($fromFriend)
                    <span class="badge text-bg-primary">Друг</span>
                @endif
                <time class="text-body-secondary small" datetime="{{ $comment->created_at->toIso8601String() }}">
                    {{ $comment->created_at->format('d.m.Y H:i') }}
                </time>
            </div>
            <p class="mb-0 text-break" style="white-space: pre-wrap">{{ $comment->body }}</p>
        </article>
    @empty
        <p class="text-body-secondary">Комментариев пока нет.</p>
    @endforelse

    @unless ($plane->trashed())
        <form class="mt-3" method="POST" action="{{ route('planes.comments.store', $plane) }}">
            @csrf
            <label for="comment-body" class="form-label">Комментарий</label>
            <textarea class="form-control @error('body') is-invalid @enderror" id="comment-body" name="body"
                      rows="3" maxlength="1000" required>{{ is_string(old('body')) ? old('body') : '' }}</textarea>
            @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <button type="submit" class="btn btn-primary btn-sm mt-2">Добавить комментарий</button>
        </form>
    @endunless
</section>
