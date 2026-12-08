@extends('layouts.app')

@section('title', '@' . $post->user->username . ' on Framely')

@section('content')
<div class="mb-3">
    <a href="{{ url()->previous() === url()->current() ? route('home') : url()->previous() }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

@include('partials.post-card', ['post' => $post])

<div class="framely-card p-4">
    <h2 class="h6 fw-bold mb-3">
        Comments ({{ $post->comments_count }})
    </h2>

    @if($post->comments_disabled)
        <p class="text-muted small mb-0">Commenting is turned off for this post.</p>
    @elseif($post->topLevelComments->isEmpty())
        <p class="text-muted small mb-0">No comments yet. Interactive commenting &amp; likes will be enabled in Phase 6.</p>
    @else
        <div class="d-flex flex-column gap-3">
            @foreach($post->topLevelComments as $comment)
                <div>
                    <div class="small">
                        <a href="{{ route('profile.show', $comment->user) }}" class="fw-semibold text-dark text-decoration-none me-1">
                            &#64;{{ $comment->user->username }}
                        </a>
                        <span>{{ $comment->body }}</span>
                    </div>
                    <div class="text-muted" style="font-size: 0.72rem;">{{ $comment->created_at->diffForHumans() }}</div>

                    @if($comment->replies->isNotEmpty())
                        <div class="ms-4 mt-2 ps-3 border-start d-flex flex-column gap-2">
                            @foreach($comment->replies as $reply)
                                <div class="small">
                                    <a href="{{ route('profile.show', $reply->user) }}" class="fw-semibold text-dark text-decoration-none me-1">
                                        &#64;{{ $reply->user->username }}
                                    </a>
                                    <span>{{ $reply->body }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
