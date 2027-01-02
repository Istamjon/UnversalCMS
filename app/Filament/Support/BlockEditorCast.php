<?php

namespace App\Filament\Support;

use App\Cms\Content\BlockDocument;
use App\Cms\Content\Blocks;
use Filament\Schemas\Components\StateCasts\Contracts\StateCast;

/** Bazadagi bloklar ro'yxati va muharrirdagi hujjat orasidagi o'girish. */
class BlockEditorCast implements StateCast
{
    /** @return array<int, array<string, mixed>> */
    public function get(mixed $state): array
    {
        return BlockDocument::is($state) ? BlockDocument::toBlocks($state) : (array) $state;
    }

    /** @return array<string, mixed> */
    public function set(mixed $state): array
    {
        // Hujjat ham qayta yig'iladi: zaxira nusxadagi eski ko'rinish va ortiqcha satrlar shunda tozalanadi.
        $blocks = $this->get($state);
        $media = Blocks::media($blocks);
        $doc = BlockDocument::fromBlocks($blocks);
        foreach ($doc['content'] as &$node) {
            if ($node['type'] === 'customBlock') {
                $node['attrs'] += BlockEditor::look($node['attrs']['id'], $node['attrs']['config'], $media);
            }
        }

        return $doc;
    }
}
