<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Post;
use App\Services\TurnstileVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CommentController extends Controller
{
    public function store(Request $request, Post $post, TurnstileVerifier $turnstile)
    {
        abort_unless(Post::query()->published()->whereKey($post->getKey())->exists(), 404);

        // Quietly acknowledge honeypot submissions without doing external work.
        if (filled($request->input('company'))) {
            return back()->with('comment_success', __('ui.comment_submitted'));
        }

        $data = $request->validate([
            'author_name' => ['required', 'string', 'max:120'],
            'author_email' => ['required', 'email:rfc', 'max:255'],
            'author_url' => ['nullable', 'url:http,https', 'max:255'],
            'content' => ['required', 'string', 'min:3', 'max:5000'],
            'parent_id' => ['nullable', 'integer'],
            'company' => ['nullable', 'string', 'max:255'],
            'comment_turnstile_response' => [Rule::requiredIf(config('services.turnstile.enabled')), 'nullable', 'string'],
        ]);

        if (! $turnstile->verify($data['comment_turnstile_response'] ?? null, $request->ip())) {
            throw ValidationException::withMessages([
                'comment_turnstile_response' => __('ui.turnstile_failed'),
            ]);
        }

        $parent = null;
        if ($data['parent_id'] ?? null) {
            $parent = Comment::query()
                ->approved()
                ->where('post_id', $post->id)
                ->findOrFail($data['parent_id']);
        }

        $post->comments()->create([
            'parent_id' => $parent?->id,
            'author_name' => $data['author_name'],
            'author_email' => Str::lower($data['author_email']),
            'author_url' => $data['author_url'] ?? null,
            'content' => $data['content'],
            'status' => 'pending',
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
        ]);

        return back()->with('comment_success', __('ui.comment_submitted'));
    }
}
