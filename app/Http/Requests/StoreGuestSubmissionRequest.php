<?php

namespace App\Http\Requests;

use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGuestSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'author_name' => ['required', 'string', 'max:120'],
            'author_email' => ['required', 'email:rfc', 'max:255'],
            'author_bio' => ['nullable', 'string', 'max:1000'],
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'post_type' => ['required', Rule::in(array_keys(Post::typeOptions()))],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string', 'min:50', 'max:50000'],
            'terms' => ['accepted'],
            'website' => ['nullable', 'string', 'max:0'],
            'cf-turnstile-response' => [Rule::requiredIf(config('services.turnstile.enabled')), 'nullable', 'string'],
        ];
    }
}
