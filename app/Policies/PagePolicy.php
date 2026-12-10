<?php
namespace App\Policies;
use App\Models\Page;
use App\Models\User;
class PagePolicy {
    public function viewAny(User $user): bool { return in_array($user->role, ['admin', 'editor'], true); }
    public function view(User $user, Page $page): bool { return $this->viewAny($user); }
    public function create(User $user): bool { return $this->viewAny($user); }
    public function update(User $user, Page $page): bool { return $this->viewAny($user); }
    public function delete(User $user, Page $page): bool { return $user->role === 'admin'; }
}
