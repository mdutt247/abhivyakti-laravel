<?php

namespace App\Policies;

use App\Models\GuestSubmission;
use App\Models\User;

class GuestSubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'editor'], true);
    }

    public function view(User $user, GuestSubmission $submission): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, GuestSubmission $submission): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, GuestSubmission $submission): bool
    {
        return $user->role === 'admin';
    }
}
