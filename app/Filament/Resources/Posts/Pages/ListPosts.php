<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Filament\Support\ListEntries;

class ListPosts extends ListEntries
{
    protected static string $resource = PostResource::class;
}
