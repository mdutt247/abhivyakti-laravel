<aside class="space-y-6 lg:sticky lg:top-6 lg:self-start" aria-label="Sidebar">
    <section class="literary-card p-5">
        <h2 class="font-serif font-semibold text-xl text-darkBlue mb-4 border-b border-border pb-2">{{ __('ui.search_works') }}</h2>
        <form method="GET" action="{{ route('search') }}" class="flex gap-2">
            <label for="sidebar-search" class="sr-only">{{ __('ui.search_works') }}</label>
            <input id="sidebar-search" type="search" name="q" required maxlength="100" placeholder="{{ __('ui.search_placeholder') }}"
                class="paper-input min-w-0 w-full px-3 py-2 focus:border-primary">
            <button class="bg-primary text-white px-4 py-2 font-semibold hover:bg-primary-dark" aria-label="{{ __('ui.search') }}">{{ __('ui.search') }}</button>
        </form>
    </section>

    <x-ad-slot placement="homepage_sidebar" />

    @if($recentPosts->isNotEmpty())
        <section class="literary-card p-5">
            <h2 class="font-serif font-semibold text-xl text-darkBlue mb-4 border-b border-border pb-2">{{ __('ui.recent_posts') }} @unless(app()->isLocale('en'))<span class="sr-only">Recent Posts</span>@endunless</h2>
            <div class="divide-y divide-border">
                @foreach($recentPosts as $post)
                    <a href="{{ $post->public_url }}" class="block py-3 first:pt-0 last:pb-0 group">
                        <h3 class="font-serif font-semibold text-base text-darkBlue group-hover:text-primary transition">{{ $post->title }}</h3>
                        <time datetime="{{ $post->published_at?->toAtomString() }}" class="block text-xs text-gray-500 mt-1">
                            {{ $post->published_at?->format('d M Y') }}
                        </time>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if($recentComments->isNotEmpty())
        <section class="literary-card p-5">
            <h2 class="font-serif font-semibold text-xl text-darkBlue mb-4 border-b border-border pb-2">{{ __('ui.recent_comments') }} @unless(app()->isLocale('en'))<span class="sr-only">Recent Comments</span>@endunless</h2>
            <ol class="space-y-4">
                @foreach($recentComments as $comment)
                    <li>
                        <a href="{{ $comment->post->public_url }}#comment-{{ $comment->id }}" class="text-sm group">
                            <span class="font-semibold text-darkBlue group-hover:text-primary">{{ $comment->author_name }}</span>
                            <span class="text-gray-500"> on </span>
                            <span class="text-gray-700 group-hover:text-primary">{{ $comment->post->title }}</span>
                            <span class="block mt-1 text-gray-500">“{{ Str::limit($comment->content, 80) }}”</span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if($categories->isNotEmpty())
        <section class="literary-card p-5">
            <h2 class="font-serif font-semibold text-xl text-darkBlue mb-4 border-b border-border pb-2">{{ __('ui.genres') }} @unless(app()->isLocale('en'))<span class="sr-only">Post Categories</span>@endunless</h2>
            <ul class="space-y-2">
                @foreach($categories as $category)
                    <li>
                        <a href="{{ $category->public_url }}" class="flex justify-between gap-3 text-sm hover:text-primary">
                            <span>{{ $category->name }}</span>
                            <span class="text-gray-500">{{ $category->posts_count }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</aside>
