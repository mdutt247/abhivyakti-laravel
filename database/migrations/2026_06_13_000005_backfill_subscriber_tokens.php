<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('subscribers')->whereNull('unsubscribe_token')->orderBy('id')->eachById(function ($subscriber): void {
            DB::table('subscribers')->where('id', $subscriber->id)->update(['unsubscribe_token' => Str::random(48)]);
        });
    }

    public function down(): void {}
};
