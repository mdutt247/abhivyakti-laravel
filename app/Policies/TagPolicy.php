<?php
namespace App\Policies;
use App\Models\Tag;
use App\Models\User;
class TagPolicy {
    public function viewAny(User $user): bool { return $user->canManageTaxonomy(); }
    public function view(User $user, Tag $tag): bool { return $user->canManageTaxonomy(); }
    public function create(User $user): bool { return $user->canManageTaxonomy(); }
    public function update(User $user, Tag $tag): bool { return $user->canManageTaxonomy(); }
    public function delete(User $user, Tag $tag): bool { return $user->canManageTaxonomy(); }
}
