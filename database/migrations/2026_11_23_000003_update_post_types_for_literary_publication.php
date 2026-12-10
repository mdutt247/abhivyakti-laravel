<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const FORWARD_MAP = [
        'article' => 'creative-work',
        'analysis' => 'essay',
        'explainer' => 'essay',
        'policy-brief' => 'essay',
    ];

    public function up(): void
    {
        foreach (self::FORWARD_MAP as $oldType => $newType) {
            DB::table('posts')->where('post_type', $oldType)->update(['post_type' => $newType]);
            DB::table('menu_items')->where('post_type', $oldType)->update(['post_type' => $newType]);
        }

        Schema::table('posts', function (Blueprint $table): void {
            $table->string('post_type')->default('creative-work')->change();
        });
    }

    public function down(): void
    {
        DB::table('posts')->where('post_type', 'creative-work')->update(['post_type' => 'article']);
        DB::table('posts')->where('post_type', 'essay')->update(['post_type' => 'analysis']);
        DB::table('menu_items')->where('post_type', 'creative-work')->update(['post_type' => 'article']);
        DB::table('menu_items')->where('post_type', 'essay')->update(['post_type' => 'analysis']);

        Schema::table('posts', function (Blueprint $table): void {
            $table->string('post_type')->default('article')->change();
        });
    }
};
