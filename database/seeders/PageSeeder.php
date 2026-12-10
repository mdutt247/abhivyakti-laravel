<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            'about-us' => ['About Us', 'अभिव्यक्ति हिंदी साहित्य और विचारों का मंच है।', '<h2>अभिव्यक्ति</h2><p>अभिव्यक्ति लेखकों और पाठकों के लिए हिंदी कहानी, कविता, शायरी, व्यंग्य, नाटक और विचारों का मंच है।</p>'],
            'contributors' => ['Authors', 'अभिव्यक्ति के रचनाकार।', '<p>हमारे रचनाकार हिंदी साहित्य की विविध विधाओं में अपनी रचनाएँ साझा करते हैं।</p>'],
            'contact' => ['Contact', 'अभिव्यक्ति से संपर्क करें।', '<h2>Contact</h2><p>Questions, corrections and copyright concerns may be sent to <a href="mailto:info@aatmabhivyakti.in">info@aatmabhivyakti.in</a>.</p>'],
            'disclaimer' => ['Disclaimer', 'Important information about content and copyright on Aatmabhivyakti.', '<p>Content on this website is contributed by its authors. Copyright remains with the respective contributor or original author.</p><p>Aatmabhivyakti does not warrant that every item on the website, or on a linked website, is complete or error-free.</p><p>Images are selected from sources believed to permit reuse. If an image has been included without appropriate permission or credit, please contact <a href="mailto:info@aatmabhivyakti.in">info@aatmabhivyakti.in</a> so it can be reviewed and, where necessary, removed.</p>'],
            'use-of-cookies' => ['Use of Cookies', 'How Aatmabhivyakti uses browser cookies.', '<h2>About cookies</h2><p>This website may use session and persistent cookies to provide essential functions, understand site usage and improve the reading experience.</p><h2>Third-party services</h2><p>Analytics, advertising or embedded services may set their own cookies under their respective policies.</p><h2>Your choices</h2><p>You can block or delete cookies through your browser settings. Blocking necessary cookies may prevent some website features from working correctly.</p>'],
        ];

        foreach ($pages as $slug => [$title, $excerpt, $content]) {
            Page::query()->updateOrCreate(
                ['slug' => $slug],
                compact('title', 'excerpt', 'content') + ['is_published' => true]
            );
        }

        MenuItem::query()->whereIn('location', ['footer_about', 'footer_legal'])->update(['is_active' => false]);

        $this->linkPage('footer_about', 'about-us', 'About Us', 10);
        $this->linkPage('footer_about', 'contact', 'Contact', 20);
        $this->linkPage('footer_legal', 'disclaimer', 'Disclaimer', 10);
        $this->linkPage('footer_legal', 'use-of-cookies', 'Use of Cookies', 20);
    }

    protected function linkPage(string $location, string $slug, string $label, int $sortOrder): void
    {
        $page = Page::query()->where('slug', $slug)->firstOrFail();

        MenuItem::query()->updateOrCreate(
            ['location' => $location, 'label' => $label],
            [
                'parent_id' => null,
                'link_type' => 'page',
                'page_id' => $page->id,
                'sort_order' => $sortOrder,
                'is_active' => true,
            ]
        );
    }
}
