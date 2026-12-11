<section id="comments" aria-labelledby="comments-title">
    <div class="flex items-end justify-between gap-5 mb-6 border-b border-border pb-5">
        <h2 id="comments-title" class="font-serif text-2xl sm:text-3xl font-semibold text-darkBlue">
            {{ __('ui.comments', ['count' => $post->approvedComments->count()]) }}
        </h2>
        <span class="ornament text-accent text-lg shrink-0" aria-hidden="true">❦</span>
    </div>

    <div class="space-y-5 mb-8">
        @forelse($post->approvedComments as $comment)
            <article id="comment-{{ $comment->id }}" class="literary-card p-5 sm:p-6">
                <header class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <h3 class="font-bold text-darkBlue">
                        @if($comment->author_url)
                            <a href="{{ $comment->author_url }}" rel="ugc nofollow" class="hover:text-primary">{{ $comment->author_name }}</a>
                        @else
                            {{ $comment->author_name }}
                        @endif
                    </h3>
                    <time datetime="{{ $comment->created_at->toAtomString() }}" class="text-xs text-gray-500">
                        {{ $comment->created_at->format('d M Y, H:i') }}
                    </time>
                </header>
                <div class="text-gray-700 leading-relaxed">{!! nl2br(e($comment->content)) !!}</div>
                <a href="{{ $post->public_url }}?reply_to={{ $comment->id }}#comment-form"
                    class="inline-block mt-3 text-sm font-semibold text-primary">{{ __('ui.reply') }}</a>

                @foreach($comment->approvedReplies as $reply)
                    <article id="comment-{{ $reply->id }}" class="mt-5 ml-4 sm:ml-10 border-l-4 border-primary/20 pl-4 sm:pl-6">
                        <header class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <h4 class="font-bold text-darkBlue">{{ $reply->author_name }}</h4>
                            <time datetime="{{ $reply->created_at->toAtomString() }}" class="text-xs text-gray-500">
                                {{ $reply->created_at->format('d M Y, H:i') }}
                            </time>
                        </header>
                        <div class="text-gray-700 leading-relaxed">{!! nl2br(e($reply->content)) !!}</div>
                    </article>
                @endforeach
            </article>
        @empty
            <div class="literary-card border-dashed px-6 py-8 text-center">
                <span class="block font-serif text-2xl text-accent mb-2" aria-hidden="true">❦</span>
                <p class="text-muted">{{ __('ui.no_comments') }}</p>
            </div>
        @endforelse
    </div>

    <div id="comment-form" class="literary-card overflow-hidden">
        <div class="border-b border-border bg-bg/60 px-5 py-5 sm:px-8 sm:py-6">
            <h3 class="font-serif text-2xl sm:text-3xl font-semibold text-darkBlue mb-1">{{ __('ui.leave_comment') }}</h3>
            <p class="text-sm sm:text-base text-muted">{{ __('ui.comment_note') }}</p>
        </div>

        <div class="p-5 sm:p-8">

        @if(session('comment_success'))
            <div class="mb-5 rounded-lg bg-green-50 border border-green-200 p-4 text-green-800">{{ session('comment_success') }}</div>
        @endif

        @if($errors->any())
            <div class="mb-5 rounded-lg bg-red-50 border border-red-200 p-4 text-red-800">
                {{ __('ui.form_errors') }}
            </div>
        @endif

        @php($replyTo = request()->integer('reply_to'))
        @if($replyTo)
            <p class="mb-4 text-sm text-gray-600">
                {{ __('ui.replying') }} <a href="{{ $post->public_url }}#comment-form" class="text-primary font-semibold">{{ __('ui.cancel_reply') }}</a>
            </p>
        @endif

        <form method="POST" action="{{ route('comments.store', $post) }}" class="grid sm:grid-cols-2 gap-x-6 gap-y-5">
            @csrf
            <input type="hidden" name="parent_id" value="{{ $replyTo ?: old('parent_id') }}">

            <div class="hidden" aria-hidden="true">
                <label for="company">Company</label>
                <input id="company" type="text" name="company" tabindex="-1" autocomplete="off">
            </div>

            <div>
                <label for="author_name" class="block text-sm font-semibold mb-2">{{ __('ui.name') }}</label>
                <input id="author_name" name="author_name" value="{{ old('author_name') }}" required maxlength="120"
                    autocomplete="name" class="paper-input w-full px-4 py-3 text-base transition focus:border-primary focus:ring-2 focus:ring-primary/10">
                @error('author_name')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="author_email" class="block text-sm font-semibold mb-2">{{ __('ui.email') }}</label>
                <input id="author_email" type="email" name="author_email" value="{{ old('author_email') }}" required maxlength="255"
                    autocomplete="email" class="paper-input w-full px-4 py-3 text-base transition focus:border-primary focus:ring-2 focus:ring-primary/10">
                @error('author_email')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="sm:col-span-2">
                <label for="author_url" class="block text-sm font-semibold mb-2">{{ __('ui.website') }} <span class="font-normal text-gray-500">({{ __('ui.optional') }})</span></label>
                <input id="author_url" type="url" name="author_url" value="{{ old('author_url') }}" maxlength="255"
                    autocomplete="url" placeholder="https://" class="paper-input w-full px-4 py-3 text-base transition focus:border-primary focus:ring-2 focus:ring-primary/10">
                @error('author_url')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="sm:col-span-2">
                <label for="content" class="block text-sm font-semibold mb-2">{{ __('ui.response') }}</label>
                <textarea id="content" name="content" required minlength="3" maxlength="5000" rows="6"
                    class="paper-input w-full resize-y px-4 py-3 text-base leading-relaxed transition focus:border-primary focus:ring-2 focus:ring-primary/10">{{ old('content') }}</textarea>
                @error('content')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <x-turnstile field="comment_turnstile_response" class="sm:col-span-2" />

            <div class="sm:col-span-2">
                <button @disabled(config('services.turnstile.enabled') && ! config('services.turnstile.site_key')) class="inline-flex min-h-12 w-full sm:w-auto items-center justify-center bg-primary hover:bg-primary-dark disabled:cursor-not-allowed disabled:opacity-50 text-white rounded-sm px-7 py-3 font-semibold shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">{{ __('ui.submit_response') }}</button>
            </div>
        </form>
        </div>
    </div>
</section>
