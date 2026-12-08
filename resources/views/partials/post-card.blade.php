<article class="framely-card mb-4 overflow-hidden" data-post-id="{{ $post->id }}">
    {{-- Post Header --}}
    <div class="d-flex align-items-center justify-content-between p-3">
        <a href="{{ route('profile.show', $post->user) }}" class="d-flex align-items-center gap-2 text-decoration-none text-dark">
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
                <div class="fw-semibold small lh-sm">&#64;{{ $post->user->username }}</div>
                <div class="text-muted" style="font-size: 0.75rem;">
                    @if($post->location)
                        <span>{{ $post->location }}</span> &middot;
                    @endif
                    <time datetime="{{ $post->created_at->toIso8601String() }}">{{ $post->created_at->diffForHumans() }}</time>
                </div>
            </div>
        </a>

        @if(auth()->id() === $post->user_id)
            <div class="dropdown">
                <button class="btn btn-sm btn-link text-muted p-1" type="button" data-bs-toggle="dropdown" aria-label="Post actions">
                    <i class="bi bi-three-dots"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li>
                        <a class="dropdown-item" href="{{ route('posts.edit', $post) }}">
                            <i class="bi bi-pencil me-2"></i>Edit Post
                        </a>
                    </li>
                    <li>
                        <form method="POST" action="{{ route('posts.destroy', $post) }}" onsubmit="return confirm('Delete this post permanently?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="dropdown-item text-danger">
                                <i class="bi bi-trash me-2"></i>Delete Post
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        @endif
    </div>

    {{-- Media Carousel / Single Media --}}
    @if($post->media->count() > 1)
        <div id="postCarousel-{{ $post->id }}" class="carousel slide bg-black" data-bs-interval="false">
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
        <div class="bg-black text-center">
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
                    >
                </a>
            @endif
        </div>
    @endif

    {{-- Interaction Summary & Body --}}
    <div class="p-3">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted small">
                    <i class="bi bi-heart me-1"></i>{{ $post->likes_count }}
                </span>
                <a href="{{ route('posts.show', $post) }}" class="text-muted text-decoration-none small">
                    <i class="bi bi-chat me-1"></i>{{ $post->comments_count }}
                </a>
            </div>
            <a href="{{ route('posts.show', $post) }}" class="small text-decoration-none">View details</a>
        </div>

        @if($post->caption)
            <p class="mb-2 small" style="white-space: pre-line;">
                <a href="{{ route('profile.show', $post->user) }}" class="fw-semibold text-dark text-decoration-none me-1">&#64;{{ $post->user->username }}</a>
                {{ $post->caption }}
            </p>
        @endif

        @if($post->hashtags->isNotEmpty())
            <div class="d-flex flex-wrap gap-1">
                @foreach($post->hashtags as $tag)
                    <span class="badge bg-primary-subtle text-primary fw-normal">#{{ $tag->name }}</span>
                @endforeach
            </div>
        @endif
    </div>
</article>
