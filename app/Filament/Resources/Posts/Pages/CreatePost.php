<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Filament\Support\CreateEntry;

class CreatePost extends CreateEntry
{
    protected static string $resource = PostResource::class;
}
