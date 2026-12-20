<?php

namespace App\Policies;

use App\Models\CommunityPost;
use App\Models\User;
use App\Support\PostModeration;

class CommunityPostPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->viewModerationHistory($user);
    }

    public function view(User $user, CommunityPost $post): bool
    {
        return $this->viewModerationHistory($user);
    }

    public function moderate(User $user, CommunityPost $post): bool
    {
        return $this->viewModerationHistory($user);
    }

    public function viewModerationHistory(User $user): bool
    {
        return $user->hasAnyRole(PostModeration::ROLES);
    }
}