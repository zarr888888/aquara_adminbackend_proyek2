<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Pasar;
use App\Support\PostModeration;
use Illuminate\Auth\Access\HandlesAuthorization;

class PasarPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $this->viewModerationHistory($user) || $user->can('view_any_pasar');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Pasar $pasar): bool
    {
        return $pasar->moderated_at !== null
            ? $this->viewModerationHistory($user)
            : ($this->viewModerationHistory($user) || $user->can('view_pasar'));
    }

    public function moderate(User $user, Pasar $pasar): bool
    {
        return $this->viewModerationHistory($user);
    }

    public function viewModerationHistory(User $user): bool
    {
        return $user->hasAnyRole(PostModeration::ROLES);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_pasar');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Pasar $pasar): bool
    {
        return $user->can('update_pasar');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Pasar $pasar): bool
    {
        return $user->can('delete_pasar');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_pasar');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, Pasar $pasar): bool
    {
        return $user->can('force_delete_pasar');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_pasar');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, Pasar $pasar): bool
    {
        return $user->can('restore_pasar');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_pasar');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, Pasar $pasar): bool
    {
        return $user->can('replicate_pasar');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_pasar');
    }
}
