@extends('layouts.app')

@section('title', '@' . $post->user->username . ' on Framely')

@section('content')
<div class="mb-3">
    <a href="{{ url()->previous() === url()->current() ? route('home') : url()->previous() }}" class="btn btn-sm btn-outline-light opacity-75">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

@include('partials.post-card', ['post' => $post])

<div class="framely-card p-4 framely-reveal" data-reveal id="comments-section">
    <h2 class="h6 fw-bold mb-3">
        Comments (<span class="js-comments-count">{{ $post->comments_count }}</span>)
    </h2>

    @if(! $post->comments_disabled)
        <div id="reply-target-banner" class="alert alert-info py-2 px-3 d-flex justify-content-between align-items-center small mb-2 d-none">
            <span>Replying to <strong id="reply-target-username"></strong></span>
            <button type="button" id="cancel-reply-btn" class="btn btn-link btn-sm p-0 text-decoration-none">Cancel</button>
        </div>

        <form id="main-comment-form" method="POST" action="{{ route('comments.store', $post) }}" class="js-comment-form mb-4">
            @csrf
            <input type="hidden" name="parent_id" id="comment-parent-id" value="">
            <div class="input-group">
                <input
                    id="comment-body-input"
                    type="text"
                    name="body"
                    maxlength="1000"
                    class="form-control @error('body') is-invalid @enderror"
                    placeholder="Add a comment..."
                    required
                >
                <button type="submit" class="btn btn-framely">Post</button>
            </div>
            <div id="comment-form-error" class="text-danger small mt-1 d-none"></div>
        </form>
    @else
        <p class="text-muted small mb-3">Commenting is turned off for this post.</p>
    @endif

    <div id="comments-list" class="d-flex flex-column gap-3">
        @forelse($post->topLevelComments as $comment)
            @include('partials.comment-item', ['comment' => $comment, 'isReply' => false])
        @empty
            <p id="no-comments-notice" class="text-muted small mb-0">No comments yet. Start the conversation!</p>
        @endforelse
    </div>
</div>
@endsection
