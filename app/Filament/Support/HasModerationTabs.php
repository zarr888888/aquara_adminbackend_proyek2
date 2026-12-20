<?php

namespace App\Filament\Support;

use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

trait HasModerationTabs
{
    public function getTabs(): array
    {
        $model = static::getResource()::getModel();
        $tabs = ['aktif' => Tab::make('Aktif')];
        if (Gate::allows('viewModerationHistory', $model)) {
            $tabs['riwayat'] = Tab::make('Riwayat Moderasi')
                ->modifyQueryUsing(function (Builder $query) use ($model): Builder {
                    Gate::authorize('viewModerationHistory', $model);

                    return $query->withoutGlobalScope($model::ACTIVE_POSTS_SCOPE)
                        ->whereNotNull($query->qualifyColumn('moderated_at'));
                });
        }

        return $tabs;
    }
}