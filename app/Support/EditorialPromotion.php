<?php

namespace App\Support;

use App\Models\Post;
use App\Models\User;

class EditorialPromotion
{
    /**
     * Prevent non-editorial users from promoting posts, including through
     * crafted or stale Filament form submissions.
     */
    public static function protect(array $data, ?User $user, ?Post $post = null): array
    {
        if ($user?->canManageTaxonomy()) {
            return $data;
        }

        $data['is_featured'] = $post?->is_featured ?? false;
        $data['is_top_pick'] = $post?->is_top_pick ?? false;
        $data['sort_order'] = $post?->sort_order ?? 0;

        return $data;
    }
}
