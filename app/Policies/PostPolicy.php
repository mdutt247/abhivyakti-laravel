<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function viewAny(User $user): bool { return $user->canEditContent(); }
    public function view(User $user, Post $post): bool { return $user->canManage($post); }
    public function create(User $user): bool { return $user->canEditContent(); }
    public function update(User $user, Post $post): bool { return $user->canManage($post); }
    public function delete(User $user, Post $post): bool { return $user->canManage($post); }
    public function restore(User $user, Post $post): bool { return $user->canManage($post); }
    public function forceDelete(User $user, Post $post): bool { return $user->role === 'admin'; }
}
