<?php
namespace App\Policies;
use App\Models\MenuItem;
use App\Models\User;
class MenuItemPolicy {
    public function viewAny(User $user): bool { return in_array($user->role, ['admin', 'editor'], true); }
    public function view(User $user, MenuItem $menuItem): bool { return $this->viewAny($user); }
    public function create(User $user): bool { return $this->viewAny($user); }
    public function update(User $user, MenuItem $menuItem): bool { return $this->viewAny($user); }
    public function delete(User $user, MenuItem $menuItem): bool { return $this->viewAny($user); }
}
