<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use App\Services\TurnstileVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SubscriberController extends Controller
{
    public function store(Request $request, TurnstileVerifier $turnstile)
    {
        // Do not reveal honeypot detection or spend a Turnstile request on bots.
        if (filled($request->input('newsletter_website'))) {
            return back()->with('newsletter_success', __('ui.newsletter_subscribed', ['publication' => __('ui.brand_name')]));
        }

        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'newsletter_website' => ['nullable', 'string', 'max:255'],
            'newsletter_turnstile_response' => [Rule::requiredIf(config('services.turnstile.enabled')), 'nullable', 'string'],
        ]);

        if (! $turnstile->verify($data['newsletter_turnstile_response'] ?? null, $request->ip())) {
            throw ValidationException::withMessages([
                'newsletter_turnstile_response' => __('ui.turnstile_failed'),
            ]);
        }

        Subscriber::query()->updateOrCreate(
            ['email' => Str::lower($data['email'])],
            ['is_active' => true, 'subscribed_at' => now(), 'unsubscribed_at' => null, 'unsubscribe_token' => Str::random(48)]
        );

        return back()->with('newsletter_success', __('ui.newsletter_subscribed', ['publication' => __('ui.brand_name')]));
    }

    public function destroy(Subscriber $subscriber, string $token)
    {
        abort_unless(hash_equals((string) $subscriber->unsubscribe_token, $token), 403);

        $subscriber->update(['is_active' => false, 'unsubscribed_at' => now()]);

        return redirect()->route('home')->with('newsletter_success', __('ui.newsletter_unsubscribed'));
    }
}
