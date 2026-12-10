<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;

class MediaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canEditContent();
    }

    public function view(User $user, Media $media): bool
    {
        return $user->role !== 'author' || $media->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->canEditContent();
    }

    public function update(User $user, Media $media): bool
    {
        return $this->view($user, $media);
    }

    public function delete(User $user, Media $media): bool
    {
        return $this->view($user, $media) && ! $media->isAttached();
    }
}
