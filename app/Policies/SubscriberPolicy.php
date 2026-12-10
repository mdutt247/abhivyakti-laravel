<?php
namespace App\Policies;
use App\Models\Subscriber;
use App\Models\User;
class SubscriberPolicy {
    public function viewAny(User $user): bool { return in_array($user->role, ['admin', 'editor'], true); }
    public function view(User $user, Subscriber $subscriber): bool { return $this->viewAny($user); }
    public function update(User $user, Subscriber $subscriber): bool { return $this->viewAny($user); }
    public function delete(User $user, Subscriber $subscriber): bool { return $user->role === 'admin'; }
}
