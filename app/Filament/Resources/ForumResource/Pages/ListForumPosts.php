<?php

namespace App\Filament\Resources\ForumResource\Pages;

use App\Filament\Resources\ForumResource;
use App\Filament\Support\HasModerationTabs;
use Filament\Resources\Pages\ListRecords;

class ListForumPosts extends ListRecords
{
    use HasModerationTabs;

    protected static string $resource = ForumResource::class;
}