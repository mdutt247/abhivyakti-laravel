<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;

class MenuItemSeeder extends Seeder
{
    public function run(): void
    {
        $categories = collect([
            ['name' => 'Hasya / Vyang', 'slug' => 'hasya-vyang', 'description' => 'हास्य और व्यंग्य रचनाएँ।'],
            ['name' => 'Kahani', 'slug' => 'kahani', 'description' => 'हिंदी कहानियाँ।'],
            ['name' => 'Kavita / Shayari', 'slug' => 'kavita-shayari', 'description' => 'कविताएँ, ग़ज़लें और शायरी।'],
            ['name' => 'Natak', 'slug' => 'natak', 'description' => 'हिंदी नाटक और एकांकी।'],
            ['name' => 'Stambha / Column', 'slug' => 'stambha-column', 'description' => 'विचार, स्तंभ और समसामयिक लेख।'],
        ])->map(fn (array $attributes) => Category::query()->updateOrCreate(
            ['slug' => $attributes['slug']],
            $attributes + ['is_active' => true, 'indexable' => true]
        ));

        MenuItem::query()
            ->whereIn('location', ['header', 'primary', 'footer_policy'])
            ->update(['is_active' => false]);

        MenuItem::query()->updateOrCreate(
            ['location' => 'primary', 'label' => 'Home'],
            ['link_type' => 'home', 'parent_id' => null, 'sort_order' => 0, 'is_active' => true]
        );

        $posts = MenuItem::query()->updateOrCreate(
            ['location' => 'primary', 'label' => 'Posts'],
            ['link_type' => 'custom', 'url' => '#', 'parent_id' => null, 'sort_order' => 10, 'is_active' => true]
        );

        $categories->each(function (Category $category, int $index) use ($posts): void {
            MenuItem::query()->updateOrCreate(
                ['location' => 'primary', 'label' => $category->name],
                [
                    'parent_id' => $posts->id,
                    'link_type' => 'category',
                    'category_id' => $category->id,
                    'sort_order' => ($index + 1) * 10,
                    'is_active' => true,
                ]
            );

            MenuItem::query()->updateOrCreate(
                ['location' => 'footer_policy', 'label' => $category->name],
                [
                    'parent_id' => null,
                    'link_type' => 'category',
                    'category_id' => $category->id,
                    'sort_order' => ($index + 1) * 10,
                    'is_active' => true,
                ]
            );
        });

        MenuItem::query()->updateOrCreate(
            ['location' => 'primary', 'label' => 'Authors'],
            ['link_type' => 'authors', 'url' => null, 'parent_id' => null, 'sort_order' => 20, 'is_active' => true]
        );
    }
}
