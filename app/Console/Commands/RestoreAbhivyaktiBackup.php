<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class RestoreAbhivyaktiBackup extends Command
{
    protected $signature = 'abhivyakti:restore-backup {path : Path on the local disk}';

    protected $description = 'Restore an Abhivyakti JSON backup into empty editorial tables';

    public function handle(): int
    {
        $tables = ['users', 'categories', 'tags', 'media', 'posts', 'comments', 'advertisements', 'menu_items'];
        $nonEmpty = collect($tables)->filter(fn (string $table): bool => DB::table($table)->exists());

        if ($nonEmpty->isNotEmpty()) {
            $this->error('Restore refused because these tables are not empty: '.$nonEmpty->join(', '));

            return self::FAILURE;
        }

        $contents = Storage::disk('local')->get($this->argument('path'));
        $payload = json_decode(gzdecode($contents), true, 512, JSON_THROW_ON_ERROR);

        foreach (['users', 'posts', 'categories', 'comments', 'advertisements', 'media', 'menu_items'] as $key) {
            if (! isset($payload[$key]) || ! is_array($payload[$key])) {
                throw new RuntimeException("Backup payload is missing [{$key}].");
            }
        }

        Schema::disableForeignKeyConstraints();

        try {
            DB::transaction(function () use ($payload): void {
                $this->insertRows('users', collect($payload['users'])->map(function (array $user): array {
                    $user['password'] = Hash::make(Str::password(48));

                    return $user;
                })->all());
                $this->insertRows('categories', $payload['categories']);
                $this->insertRows('tags', $payload['tags'] ?? []);
                $this->insertRows('media', $payload['media']);

                foreach ($payload['posts'] as $post) {
                    $categories = Arr::pull($post, 'categories', []);
                    $tags = Arr::pull($post, 'tags', []);
                    $this->insertRows('posts', [$post]);

                    $this->insertRows('category_post', collect($categories)->map(fn (array $category): array => [
                        'category_id' => $category['id'],
                        'post_id' => $post['id'],
                    ])->all());
                    $this->insertRows('post_tag', collect($tags)->map(fn (array $tag): array => [
                        'post_id' => $post['id'],
                        'tag_id' => $tag['id'],
                    ])->all());
                }

                $this->insertRows('comments', $payload['comments']);
                $this->insertRows('advertisements', $payload['advertisements']);
                $this->insertRows('menu_items', $payload['menu_items']);
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $this->warn('User passwords were not stored in the editorial backup and were replaced with secure random values.');
        $this->info('Backup restored successfully.');

        return self::SUCCESS;
    }

    private function insertRows(string $table, array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $columns = Schema::getColumnListing($table);
        $filtered = collect($rows)->map(function (array $row) use ($columns): array {
            return collect(Arr::only($row, $columns))
                ->map(fn (mixed $value): mixed => is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}T/', $value)
                    ? Carbon::parse($value)->format('Y-m-d H:i:s')
                    : $value)
                ->all();
        })->all();

        foreach (array_chunk($filtered, 100) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }
}
