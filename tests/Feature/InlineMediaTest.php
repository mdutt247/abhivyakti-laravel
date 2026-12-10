<?php

use App\Filament\Resources\Media\Pages\ListMedia;
use App\Models\Advertisement;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Support\MediaLibrary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('uploaded rich editor images render at their position in a post', function () {
    Storage::fake('public');
    Storage::disk('public')->put('posts/content/2026/06/chart.webp', 'image');

    $post = Post::create([
        'user_id' => User::factory()->create()->id,
        'title' => 'Inline upload post',
        'slug' => 'inline-upload-post',
        'content' => '<p>Before image</p><img data-id="posts/content/2026/06/chart.webp" alt="Policy chart"><p>After image</p>',
        'status' => 'published',
        'published_at' => now(),
    ]);

    $this->get(route('post.show', $post))
        ->assertOk()
        ->assertSee('Before image')
        ->assertSee('Policy chart')
        ->assertSee(Storage::disk('public')->url('posts/content/2026/06/chart.webp'))
        ->assertSee('After image');
});

test('an existing media library image can render as an inline content block', function () {
    Storage::fake('public');
    Storage::disk('public')->put('media/library-image.webp', 'image');

    $media = Media::create([
        'user_id' => User::factory()->create()->id,
        'file_name' => 'Library image',
        'file_path' => 'media/library-image.webp',
        'mime_type' => 'image/webp',
        'file_size' => 5,
        'alt_text' => 'Default alt',
        'caption' => 'Default caption',
        'media_type' => 'image',
    ]);

    $config = e(json_encode([
        'media_id' => $media->id,
        'alt_text' => 'Inline library alt',
        'caption' => 'Inline library caption',
    ]));

    $post = Post::create([
        'user_id' => $media->user_id,
        'title' => 'Media library block post',
        'slug' => 'media-library-block-post',
        'content' => '<p>Before block</p><div data-type="customBlock" data-id="inline-media" data-config="'.$config.'"></div><p>After block</p>',
        'status' => 'published',
        'published_at' => now(),
    ]);

    $this->get(route('post.show', $post))
        ->assertOk()
        ->assertSee('Inline library alt')
        ->assertSee('Inline library caption')
        ->assertSee(Storage::disk('public')->url($media->file_path));
});

test('a newly uploaded inline image is added to the media library', function () {
    Storage::fake('public');
    Storage::disk('public')->put('media/2026/06/new-inline-image.webp', 'image');

    $user = User::factory()->create();

    $media = MediaLibrary::createImageFromStoredFile(
        path: 'media/2026/06/new-inline-image.webp',
        userId: $user->id,
        altText: 'New inline image alt',
        caption: 'New inline image caption',
    );

    expect($media)
        ->user_id->toBe($user->id)
        ->file_name->toBe('new-inline-image')
        ->alt_text->toBe('New inline image alt')
        ->caption->toBe('New inline image caption')
        ->media_type->toBe('image');

    Storage::disk('public')->assertExists($media->file_path);
});

test('deleting media removes its original file and generated thumbnail', function () {
    Storage::fake('public');
    Storage::disk('public')->put('media/original.webp', 'image');
    Storage::disk('public')->put('media/thumbs/original.webp', 'thumbnail');

    $media = Media::create([
        'user_id' => User::factory()->create()->id,
        'file_name' => 'Original',
        'file_path' => 'media/original.webp',
        'thumbnail_path' => 'media/thumbs/original.webp',
        'mime_type' => 'image/webp',
        'file_size' => 5,
        'media_type' => 'image',
    ]);

    $media->delete();

    Storage::disk('public')->assertMissing('media/original.webp');
    Storage::disk('public')->assertMissing('media/thumbs/original.webp');
});

test('media reports every post page and advertisement attachment', function () {
    Storage::fake('public');

    $user = User::factory()->create(['role' => 'admin']);
    $media = Media::create([
        'user_id' => $user->id,
        'file_name' => 'Shared artwork',
        'file_path' => 'media/2026/11/shared-artwork.webp',
        'mime_type' => 'image/webp',
        'file_size' => 5,
        'media_type' => 'image',
    ]);

    Post::create([
        'user_id' => $user->id,
        'featured_media_id' => $media->id,
        'title' => 'Featured work',
        'slug' => 'featured-work',
        'content' => 'Body',
        'status' => 'draft',
    ]);
    Post::create([
        'user_id' => $user->id,
        'title' => 'Inline work',
        'slug' => 'inline-work',
        'content' => '<div data-config="&quot;media_id&quot;:'.$media->id.'"></div>',
        'status' => 'draft',
    ]);
    Page::create([
        'title' => 'About the artwork',
        'slug' => 'about-the-artwork',
        'content' => '<img src="/storage/'.$media->file_path.'">',
        'is_published' => true,
    ]);
    Advertisement::create([
        'media_id' => $media->id,
        'name' => 'Footer campaign',
        'placement' => 'footer_banner',
        'is_active' => true,
        'sort_order' => 0,
    ]);

    expect($media->attachmentLabels())
        ->toContain('Post: Featured work (Featured image)')
        ->toContain('Post: Inline work (Content)')
        ->toContain('Page: About the artwork (Content)')
        ->toContain('Advertisement: Footer campaign (Footer banner)')
        ->and($media->isAttached())->toBeTrue()
        ->and($user->can('delete', $media))->toBeFalse();
});

test('unattached media can be deleted through authorization', function () {
    Storage::fake('public');

    $user = User::factory()->create(['role' => 'admin']);
    $media = Media::create([
        'user_id' => $user->id,
        'file_name' => 'Unused artwork',
        'file_path' => 'media/2026/11/unused-artwork.webp',
        'mime_type' => 'image/webp',
        'file_size' => 5,
        'media_type' => 'image',
    ]);

    expect($media->attachmentLabels())->toBe([])
        ->and($media->isAttached())->toBeFalse()
        ->and($user->can('delete', $media))->toBeTrue();
});

test('media table only offers delete for unattached records', function () {
    Storage::fake('public');

    $user = User::factory()->create(['role' => 'admin']);
    $attached = Media::create([
        'user_id' => $user->id,
        'file_name' => 'Attached banner',
        'file_path' => 'media/2026/11/attached-banner.webp',
        'mime_type' => 'image/webp',
        'file_size' => 5,
        'media_type' => 'image',
    ]);
    $unused = Media::create([
        'user_id' => $user->id,
        'file_name' => 'Unused banner',
        'file_path' => 'media/2026/11/unused-banner.webp',
        'mime_type' => 'image/webp',
        'file_size' => 5,
        'media_type' => 'image',
    ]);
    Advertisement::create([
        'media_id' => $attached->id,
        'name' => 'Attached campaign',
        'placement' => 'header_banner',
        'is_active' => true,
        'sort_order' => 0,
    ]);

    $this->actingAs($user);

    Livewire::test(ListMedia::class)
        ->assertCanSeeTableRecords([$attached, $unused])
        ->assertTableActionHidden('delete', $attached)
        ->assertTableActionVisible('delete', $unused);
});
