<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SubscriberController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:255']]);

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
