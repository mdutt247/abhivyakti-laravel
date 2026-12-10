<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('author')->after('is_admin');
            $table->string('slug')->nullable()->unique()->after('name');
            $table->text('bio')->nullable();
            $table->string('avatar_path')->nullable();
        });

        DB::table('users')->where('is_admin', true)->update(['role' => 'admin']);
        DB::table('users')->orderBy('id')->get()->each(function ($user): void {
            DB::table('users')->where('id', $user->id)->update([
                'slug' => \Illuminate\Support\Str::slug($user->name) . '-' . $user->id,
            ]);
        });

        Schema::table('subscribers', function (Blueprint $table) {
            $table->string('unsubscribe_token')->nullable()->unique();
            $table->timestamp('unsubscribed_at')->nullable();
        });

        Schema::table('media', function (Blueprint $table) {
            $table->string('thumbnail_path')->nullable()->after('file_path');
        });

        Schema::create('post_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('snapshot');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_revisions');
        Schema::table('media', fn (Blueprint $table) => $table->dropColumn('thumbnail_path'));
        Schema::table('subscribers', fn (Blueprint $table) => $table->dropColumn(['unsubscribe_token', 'unsubscribed_at']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['role', 'slug', 'bio', 'avatar_path']));
    }
};
