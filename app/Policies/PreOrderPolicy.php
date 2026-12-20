<?php

namespace App\Policies;

use App\Models\PreOrder;
use App\Models\User;

class PreOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function viewHistory(User $user): bool
    {
        return true;
    }

    public function view(User $user, PreOrder $preOrder): bool
    {
        return (int) $preOrder->user_id === (int) $user->id
            || (int) $preOrder->pasar?->user_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, PreOrder $preOrder): bool
    {
        return false;
    }

    public function delete(User $user, PreOrder $preOrder): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}