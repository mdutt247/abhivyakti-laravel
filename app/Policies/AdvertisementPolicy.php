<?php

namespace App\Policies;

use App\Models\Advertisement;
use App\Models\User;

class AdvertisementPolicy
{
    public function viewAny(User $user): bool { return in_array($user->role, ['admin', 'editor'], true); }
    public function view(User $user, Advertisement $advertisement): bool { return $this->viewAny($user); }
    public function create(User $user): bool { return $this->viewAny($user); }
    public function update(User $user, Advertisement $advertisement): bool { return $this->viewAny($user); }
    public function delete(User $user, Advertisement $advertisement): bool { return $user->role === 'admin'; }
}
