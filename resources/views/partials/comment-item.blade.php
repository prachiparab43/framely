@php
    $isReply = $isReply ?? ($comment->parent_id !== null);
@endphp

<div class="comment-item" data-comment-id="{{ $comment->id }}">
    <div class="d-flex justify-content-between align-items-start gap-2">
        <div class="small">
            <a href="{{ route('profile.show', $comment->user) }}" class="fw-semibold text-dark text-decoration-none me-1">
                {{ '@' . $comment->user->username }}
            </a>
            <span>{{ $comment->body }}</span>
            <div class="d-flex align-items-center gap-3 mt-1 text-muted" style="font-size: 0.75rem;">
                <span>{{ $comment->created_at->diffForHumans() }}</span>
                @if(! $isReply && ! $comment->post?->comments_disabled)
                    <button
                        type="button"
                        class="btn btn-link btn-sm p-0 text-muted text-decoration-none js-reply-toggle"
                        style="font-size: 0.75rem;"
                        data-comment-id="{{ $comment->id }}"
                        data-username="{{ $comment->user->username }}"
                    >
                        Reply
                    </button>
                @endif
            </div>
        </div>

        @can('delete', $comment)
            <button
                type="button"
                class="btn btn-link btn-sm p-0 text-danger text-decoration-none js-comment-delete-btn"
                data-url="{{ route('comments.destroy', $comment) }}"
                title="Delete comment"
                aria-label="Delete comment"
            >
                <i class="bi bi-trash small"></i>
            </button>
        @endcan
    </div>

    @if(! $isReply && $comment->relationLoaded('replies') && $comment->replies->isNotEmpty())
        <div id="replies-for-{{ $comment->id }}" class="ms-4 mt-2 ps-3 border-start d-flex flex-column gap-2">
            @foreach($comment->replies as $reply)
                @include('partials.comment-item', ['comment' => $reply, 'isReply' => true])
            @endforeach
        </div>
    @endif
</div>
