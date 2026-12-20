<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait HasPostModeration
{
    public const ACTIVE_POSTS_SCOPE = 'activePosts';

    protected static function bootHasPostModeration(): void
    {
        static::addGlobalScope(static::ACTIVE_POSTS_SCOPE, fn (Builder $query) =>
            $query->whereNull($query->qualifyColumn('moderated_at')));
    }

    public function initializeHasPostModeration(): void
    {
        $this->mergeCasts(['moderated_at' => 'datetime']);
        $this->mergeHidden(['moderated_at', 'moderation_reason', 'moderated_by', 'moderator_name', 'moderated_owner_name']);
    }
}