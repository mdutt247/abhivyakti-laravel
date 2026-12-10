<?php
namespace App\Policies;
use App\Models\Category;
use App\Models\User;
class CategoryPolicy {
    public function viewAny(User $user): bool { return $user->canManageTaxonomy(); }
    public function view(User $user, Category $category): bool { return $user->canManageTaxonomy(); }
    public function create(User $user): bool { return $user->canManageTaxonomy(); }
    public function update(User $user, Category $category): bool { return $user->canManageTaxonomy(); }
    public function delete(User $user, Category $category): bool { return $user->canManageTaxonomy(); }
}
