<?php

namespace App\Http\Controllers;

use App\Models\EntryTranslation;
use Illuminate\Http\Request;

class PreviewController extends Controller
{
    public function __invoke(Request $request, EntryTranslation $translation)
    {
        $user = $request->user();
        abort_unless($user->is_active && $user->allows('content.view'), 403);

        return response(SiteController::render($translation, preview: true), 200, ['Cache-Control' => 'no-store, private', 'X-Robots-Tag' => 'noindex']);
    }
}
