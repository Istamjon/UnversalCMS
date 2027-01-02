<?php

namespace App\Cms\Content;

use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Tiptap\Core\Extension;
use Tiptap\Marks\Highlight;

/** Muharrir hujjati bilan HTML orasidagi o'girish. Oddiysidan farqi: matn foni istalgan rangda saqlanadi. */
class EditorRenderer extends RichContentRenderer
{
    public function getTipTapPhpExtensions(): array
    {
        return array_map(
            fn (Extension $extension) => $extension instanceof Highlight ? new Highlight(['multicolor' => true]) : $extension,
            parent::getTipTapPhpExtensions(),
        );
    }
}
