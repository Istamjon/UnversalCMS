<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Support\CreateEntry;
use App\Filament\Resources\Posts\PostResource;

class CreatePost extends CreateEntry
{
    protected static string $resource = PostResource::class;
}
