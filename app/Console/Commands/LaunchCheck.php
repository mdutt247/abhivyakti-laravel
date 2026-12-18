<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Media;
use App\Models\Post;
use App\Models\User;
use App\Models\WordPressImport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class LaunchCheck extends Command
{
    protected $signature = 'aatmabhivyakti:launch-check
        {--strict : Treat warnings as failures}
        {--require-import-counts : Require at least the last observed WordPress record counts}
        {--skip-storage : Skip the public storage-link and media-file checks}';

    protected $description = 'Check whether Aatmabhivyakti is ready for migration cutover';

    private array $results = [];

    public function handle(): int
    {
        $this->check(
            'Application key',
            filled(config('app.key')) ? 'pass' : 'fail',
            filled(config('app.key')) ? 'Configured' : 'APP_KEY is missing'
        );
        $this->check(
            'Publication identity',
            config('publication.name') === 'अभिव्यक्ति' ? 'pass' : 'fail',
            (string) config('publication.name')
        );
        $this->check(
            'Compiled frontend',
            File::exists(public_path('build/manifest.json')) ? 'pass' : 'fail',
            File::exists(public_path('build/manifest.json')) ? 'Vite manifest found' : 'Run npm run build'
        );

        try {
            DB::select('select 1');
            $this->check('Database connection', 'pass', (string) config('database.default'));
        } catch (Throwable $exception) {
            $this->check('Database connection', 'fail', $exception->getMessage());
            $this->renderResults();

            return self::FAILURE;
        }

        $requiredTables = [
            'users', 'posts', 'categories', 'tags', 'media', 'pages', 'menu_items',
            'comments', 'advertisements', 'wordpress_imports',
            'guest_submissions',
        ];
        $missingTables = collect($requiredTables)->reject(fn (string $table) => Schema::hasTable($table))->values();
        $this->check(
            'Required tables',
            $missingTables->isEmpty() ? 'pass' : 'fail',
            $missingTables->isEmpty() ? 'All present' : 'Missing: '.$missingTables->join(', ')
        );

        $pendingMigrations = $this->pendingMigrations();
        $this->check(
            'Database migrations',
            $pendingMigrations === [] ? 'pass' : 'fail',
            $pendingMigrations === [] ? 'Up to date' : 'Pending: '.implode(', ', $pendingMigrations)
        );

        if ($missingTables->isEmpty()) {
            $this->checkPublicationData();
        }

        if (! $this->option('skip-storage')) {
            $this->checkStorage();
        }

        $this->check(
            'Production environment',
            app()->environment('production') ? 'pass' : 'warn',
            'APP_ENV='.app()->environment()
        );
        $this->check(
            'Debug mode',
            config('app.debug') ? 'warn' : 'pass',
            config('app.debug') ? 'APP_DEBUG should be false for launch' : 'Disabled'
        );
        $turnstileEnabled = (bool) config('services.turnstile.enabled');
        $turnstileConfigured = filled(config('services.turnstile.site_key'))
            && filled(config('services.turnstile.secret_key'));
        $this->check(
            'Turnstile protection',
            $turnstileEnabled && $turnstileConfigured ? 'pass' : ($turnstileEnabled ? 'fail' : 'warn'),
            $turnstileConfigured ? 'Site and secret keys configured' : 'Set TURNSTILE_SITE_KEY and TURNSTILE_SECRET_KEY'
        );
        $failureEmailEnabled = (bool) config('monitoring.failure_email.enabled');
        $failureEmailConfigured = filled(config('monitoring.failure_email.to'))
            && filled(config('monitoring.server_identity'))
            && config('monitoring.server_identity') !== 'unconfigured-server';
        $this->check(
            'Production failure email',
            $failureEmailEnabled && $failureEmailConfigured ? 'pass' : ($failureEmailEnabled ? 'fail' : 'warn'),
            $failureEmailConfigured
                ? 'Recipient and stable server identity configured'
                : 'Set FAILURE_EMAIL_TO and SERVER_IDENTITY'
        );

        $this->renderResults();

        $hasFailures = collect($this->results)->contains(fn (array $result) => $result[1] === 'FAIL');
        $hasWarnings = collect($this->results)->contains(fn (array $result) => $result[1] === 'WARN');

        if ($hasFailures || ($this->option('strict') && $hasWarnings)) {
            $this->error('Launch checks did not pass. Resolve the items above before cutover.');

            return self::FAILURE;
        }

        $this->info('All required launch checks passed.');

        return self::SUCCESS;
    }

    private function checkPublicationData(): void
    {
        $missingCategories = collect(Category::LEGACY_SLUGS)
            ->diff(Category::query()->whereIn('slug', Category::LEGACY_SLUGS)->pluck('slug'))
            ->values();
        $this->check(
            'Publication categories',
            $missingCategories->isEmpty() ? 'pass' : 'fail',
            $missingCategories->isEmpty() ? 'All five categories present' : 'Missing: '.$missingCategories->join(', ')
        );

        $publishedPosts = Post::query()->published()->count();
        $publishedAuthors = User::query()->whereHas('posts', fn ($query) => $query->published())->count();
        $this->check('Published posts', $publishedPosts > 0 ? 'pass' : 'fail', (string) $publishedPosts);
        $this->check('Published authors', $publishedAuthors > 0 ? 'pass' : 'fail', (string) $publishedAuthors);

        if ($this->option('require-import-counts')) {
            foreach ((array) config('publication.import_expectations', []) as $resource => $minimum) {
                $count = WordPressImport::query()->where('resource_type', $resource)->count();
                $this->check(
                    "Imported {$resource}",
                    $count >= $minimum ? 'pass' : 'fail',
                    "{$count} mapped; expected at least {$minimum}"
                );
            }
        }

        $pendingComments = Comment::query()->where('status', 'pending')->count();
        $this->check(
            'Pending comments',
            $pendingComments === 0 ? 'pass' : 'warn',
            $pendingComments === 0 ? 'None' : "{$pendingComments} awaiting moderation"
        );
    }

    private function checkStorage(): void
    {
        $publicLink = public_path('storage');
        $this->check(
            'Public storage link',
            File::exists($publicLink) ? 'pass' : 'fail',
            File::exists($publicLink) ? $publicLink : 'Run php artisan storage:link'
        );

        $missingMedia = Media::query()->pluck('file_path')->filter(
            fn (?string $path) => filled($path) && ! Storage::disk('public')->exists($path)
        );
        $this->check(
            'Media files',
            $missingMedia->isEmpty() ? 'pass' : 'fail',
            $missingMedia->isEmpty() ? 'All database media files exist' : $missingMedia->count().' file(s) missing'
        );
    }

    private function pendingMigrations(): array
    {
        if (! Schema::hasTable('migrations')) {
            return ['migration repository is missing'];
        }

        $ran = DB::table('migrations')->pluck('migration')->all();

        return collect(File::files(database_path('migrations')))
            ->map(fn (\SplFileInfo $file) => $file->getBasename('.php'))
            ->reject(fn (string $migration) => in_array($migration, $ran, true))
            ->values()
            ->all();
    }

    private function check(string $name, string $status, string $detail): void
    {
        $this->results[] = [$name, strtoupper($status), $detail];
    }

    private function renderResults(): void
    {
        $this->table(['Check', 'Status', 'Details'], $this->results);
    }
}
