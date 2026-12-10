<?php

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('readers can switch the website interface between Hindi and English', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('शब्दों में जीवन, रचनाओं में संसार');

    $this->from('/')
        ->post(route('language.switch', 'en'))
        ->assertRedirect('/');

    $this->get('/')
        ->assertOk()
        ->assertSee('Abhivyakti')
        ->assertSee('Life in words, a world in every work')
        ->assertSee('<html lang="en">', false);

    $this->from('/')
        ->post(route('language.switch', 'hi'))
        ->assertRedirect('/');

    $this->get('/')
        ->assertOk()
        ->assertSee('अभिव्यक्ति')
        ->assertSee('शब्दों में जीवन, रचनाओं में संसार')
        ->assertSee('<html lang="hi">', false);
});

test('unsupported locales are rejected', function () {
    $this->post('/language/fr')->assertNotFound();
});

test('static pages use the localized publication name', function () {
    Page::query()->create([
        'title' => 'Disclaimer',
        'slug' => 'disclaimer',
        'content' => '<p>English legal information.</p>',
        'is_published' => true,
    ]);

    $this->withSession(['locale' => 'en'])
        ->get('/disclaimer')
        ->assertOk()
        ->assertSee('Abhivyakti')
        ->assertDontSee('अभिव्यक्ति');

    $this->withSession(['locale' => 'hi'])
        ->get('/disclaimer')
        ->assertOk()
        ->assertSee('अभिव्यक्ति');
});

test('the admin panel uses the selected language and offers both language choices', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->withSession(['locale' => 'en'])
        ->get('/admin')
        ->assertOk()
        ->assertSee('Dashboard')
        ->assertSee('English')
        ->assertSee('हिन्दी');

    $this->actingAs($admin)
        ->withSession(['locale' => 'hi'])
        ->get('/admin')
        ->assertOk()
        ->assertSee('डैशबोर्ड')
        ->assertSee('English')
        ->assertSee('हिन्दी');
});
