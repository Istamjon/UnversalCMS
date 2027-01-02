<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Filament\Support\EditEntry;

class EditPost extends EditEntry
{
    protected static string $resource = PostResource::class;
}
