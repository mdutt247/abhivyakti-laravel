<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'editor'], true);
    }

    public function view(User $user, Comment $comment): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Comment $comment): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Comment $comment): bool
    {
        return $user->role === 'admin';
    }
}
