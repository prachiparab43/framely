<article class="framely-card framely-card-interactive mb-4 overflow-hidden" data-post-id="{{ $post->id }}">
    {{-- Post Header --}}
    <div class="d-flex align-items-center justify-content-between p-3">
        <a href="{{ route('profile.show', $post->user) }}" class="d-flex align-items-center gap-2 text-decoration-none text-reset">
            @if($post->user->profile?->avatar_path)
                <img
                    src="{{ asset('storage/' . $post->user->profile->avatar_path) }}"
                    alt="{{ $post->user->name }}"
                    class="rounded-circle object-fit-cover border"
                    style="width: 38px; height: 38px;"
                >
            @else
                <span class="framely-avatar-fallback" style="width: 38px; height: 38px; font-size: 0.9rem;">
                    {{ strtoupper(substr($post->user->name, 0, 1)) }}
                </span>
            @endif
            <div>
                <div class="fw-semibold small lh-sm">{{ '@' . $post->user->username }}</div>
                <div class="text-muted" style="font-size: 0.75rem;">
                    @if($post->location)
                        <span>{{ $post->location }}</span> &middot;
                    @endif
                    <time datetime="{{ $post->created_at->toIso8601String() }}">{{ $post->created_at->diffForHumans() }}</time>
                </div>
            </div>
        </a>

        <div class="dropdown">
            <button class="btn btn-sm btn-link text-muted p-1" type="button" data-bs-toggle="dropdown" aria-label="Post actions">
                <i class="bi bi-three-dots"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                @if(auth()->id() === $post->user_id)
                    <li>
                        <a class="dropdown-item" href="{{ route('posts.edit', $post) }}">
                            <i class="bi bi-pencil me-2"></i>Edit Post
                        </a>
                    </li>
                    <li>
                        <form method="POST" action="{{ route('posts.destroy', $post) }}" data-confirm="Delete this post permanently?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="dropdown-item text-danger">
                                <i class="bi bi-trash me-2"></i>Delete Post
                            </button>
                        </form>
                    </li>
                @else
                    <li>
                        <button
                            type="button"
                            class="dropdown-item text-danger js-report-trigger"
                            data-bs-toggle="modal"
                            data-bs-target="#reportModal"
                            data-report-type="post"
                            data-report-id="{{ $post->id }}"
                        >
                            <i class="bi bi-flag me-2"></i>Report Post
                        </button>
                    </li>
                @endif
            </ul>
        </div>
    </div>

    {{-- Media Carousel / Single Media --}}
    @if($post->media->count() > 1)
        <div id="postCarousel-{{ $post->id }}" class="carousel slide bg-black bg-opacity-75" data-bs-interval="false">
            <div class="carousel-indicators">
                @foreach($post->media as $idx => $item)
                    <button
                        type="button"
                        data-bs-target="#postCarousel-{{ $post->id }}"
                        data-bs-slide-to="{{ $idx }}"
                        class="{{ $idx === 0 ? 'active' : '' }}"
                        aria-label="Slide {{ $idx + 1 }}"
                    ></button>
                @endforeach
            </div>
            <div class="carousel-inner">
                @foreach($post->media as $idx => $item)
                    <div class="carousel-item {{ $idx === 0 ? 'active' : '' }}">
                        @if($item->media_type === 'video')
                            <video class="d-block w-100" style="max-height: 540px; object-fit: contain;" controls preload="metadata">
                                <source src="{{ asset('storage/' . $item->file_path) }}" type="{{ $item->mime_type }}">
                            </video>
                        @else
                            <img
                                src="{{ asset('storage/' . $item->file_path) }}"
                                alt="Post media {{ $idx + 1 }}"
                                class="d-block w-100"
                                style="max-height: 540px; object-fit: contain;"
                                loading="lazy"
                                decoding="async"
                            >
                        @endif
                    </div>
                @endforeach
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#postCarousel-{{ $post->id }}" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Previous</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#postCarousel-{{ $post->id }}" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Next</span>
            </button>
        </div>
    @elseif($post->media->count() === 1)
        @php $item = $post->media->first(); @endphp
        <div class="bg-black bg-opacity-75 text-center">
            @if($item->media_type === 'video')
                <video class="w-100" style="max-height: 560px; object-fit: contain;" controls preload="metadata">
                    <source src="{{ asset('storage/' . $item->file_path) }}" type="{{ $item->mime_type }}">
                </video>
            @else
                <a href="{{ route('posts.show', $post) }}">
                    <img
                        src="{{ asset('storage/' . $item->file_path) }}"
                        alt="Post by {{ $post->user->username }}"
                        class="w-100"
                        style="max-height: 560px; object-fit: contain;"
                        loading="lazy"
                        decoding="async"
                    >
                </a>
            @endif
        </div>
    @endif

    {{-- Interaction Summary & Body --}}
    @php
        $liked = (bool) ($post->is_liked_by_auth ?? false);
        $saved = (bool) ($post->is_saved_by_auth ?? false);
    @endphp
    <div class="p-3">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <div class="d-flex align-items-center gap-3">
                <button
                    type="button"
                    class="btn btn-link p-0 text-reset text-decoration-none d-inline-flex align-items-center gap-1 js-like-btn"
                    data-url="{{ route('posts.like', $post) }}"
                    aria-pressed="{{ $liked ? 'true' : 'false' }}"
                    aria-label="Like post"
                >
                    <i class="bi {{ $liked ? 'bi-heart-fill text-danger' : 'bi-heart' }} fs-5"></i>
                    <span class="small fw-semibold js-like-count">{{ $post->likes_count }}</span>
                </button>

                <a href="{{ route('posts.show', $post) }}#comments-section" class="text-reset text-decoration-none d-inline-flex align-items-center gap-1">
                    <i class="bi bi-chat fs-5"></i>
                    <span class="small fw-semibold js-comments-count">{{ $post->comments_count }}</span>
                </a>

                <button
                    type="button"
                    class="btn btn-link p-0 text-reset text-decoration-none d-inline-flex align-items-center gap-1 js-share-btn"
                    data-share-url="{{ route('posts.show', $post) }}"
                    aria-label="Share post"
                >
                    <i class="bi bi-send fs-5"></i>
                    <span class="small text-info js-share-label"></span>
                </button>
            </div>

            <button
                type="button"
                class="btn btn-link p-0 text-reset text-decoration-none js-save-btn"
                data-url="{{ route('posts.save', $post) }}"
                aria-pressed="{{ $saved ? 'true' : 'false' }}"
                aria-label="Save post"
            >
                <i class="bi {{ $saved ? 'bi-bookmark-fill text-info' : 'bi-bookmark' }} fs-5"></i>
            </button>
        </div>

        @if($post->caption)
            <p class="mb-2 small" style="white-space: pre-line;">
                <a href="{{ route('profile.show', $post->user) }}" class="fw-semibold text-reset text-decoration-none me-1">{{ '@' . $post->user->username }}</a>
                {{ $post->caption }}
            </p>
        @endif

        @if($post->hashtags->isNotEmpty())
            <div class="d-flex flex-wrap gap-1">
                @foreach($post->hashtags as $tag)
                    <a href="{{ route('explore.hashtag', $tag->name) }}" class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 fw-normal text-decoration-none">#{{ $tag->name }}</a>
                @endforeach
            </div>
        @endif
    </div>
</article>
