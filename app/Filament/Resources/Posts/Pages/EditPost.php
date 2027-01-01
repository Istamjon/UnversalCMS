<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Support\EditEntry;
use App\Filament\Resources\Posts\PostResource;

class EditPost extends EditEntry
{
    protected static string $resource = PostResource::class;
}
