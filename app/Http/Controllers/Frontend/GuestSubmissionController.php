<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGuestSubmissionRequest;
use App\Models\Category;
use App\Models\GuestSubmission;
use App\Models\Post;
use App\Services\TurnstileVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GuestSubmissionController extends Controller
{
    public function create(): View
    {
        session(['guest_submission_started_at' => now()->timestamp]);

        return view('frontend.submissions.create', [
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'postTypes' => Post::typeOptions(),
        ]);
    }

    public function store(StoreGuestSubmissionRequest $request, TurnstileVerifier $turnstile): RedirectResponse
    {
        $startedAt = (int) $request->session()->pull('guest_submission_started_at', 0);

        if (! $startedAt || now()->timestamp - $startedAt < 3) {
            throw ValidationException::withMessages(['form' => __('ui.submission_security_failed')]);
        }

        if (! $turnstile->verify($request->input('cf-turnstile-response'), $request->ip())) {
            throw ValidationException::withMessages([
                'cf-turnstile-response' => __('ui.turnstile_failed'),
            ]);
        }

        $data = $request->safe()->except(['terms', 'website', 'cf-turnstile-response']);
        $data['ip_address'] = $request->ip();
        $data['user_agent'] = mb_substr((string) $request->userAgent(), 0, 1000);

        GuestSubmission::create($data);

        return redirect()->route('submissions.create')->with('submission_success', __('ui.submission_received'));
    }
}
