<?php

namespace App\Cms\Content;

use Illuminate\Support\Arr;

/**
 * Yozuv bazada bloklar ro'yxati bo'lib turadi: matn bloklari va qolganlari. Sayt, API va eski yozuvlar shunga tayanadi.
 * Muharrirda esa bu bitta hujjat: matn oddiy satrlar, boshqa bloklar uning ichidagi "customBlock" bo'ladi.
 */
class BlockDocument
{
    /** Satr ichida turadigan bo'laklar: hujjatning eng yuqorisida paragrafsiz tura olmaydi. */
    private const INLINE = ['text', 'image', 'hardBreak', 'mention', 'mergeTag'];

    public static function is(mixed $state): bool
    {
        return is_array($state) && ($state['type'] ?? null) === 'doc';
    }

    /** @param array<int|string, mixed>|null $blocks @return array{type: string, content: list<array<string, mixed>>} */
    public static function fromBlocks(?array $blocks): array
    {
        $nodes = [];
        foreach ($blocks ?? [] as $block) {
            if (! is_array($block) || blank($block['type'] ?? null)) {
                continue;
            }
            $data = (array) ($block['data'] ?? []);
            if ($block['type'] === 'text') {
                array_push($nodes, ...self::textNodes($data['html'] ?? null));
            } else {
                $nodes[] = ['type' => 'customBlock', 'attrs' => ['id' => (string) $block['type'], 'config' => $data ?: ['title' => null]]];
            }
        }

        return ['type' => 'doc', 'content' => self::spaced($nodes)];
    }

    /** @param array<string, mixed> $doc @return list<array{type: string, data: array<string, mixed>}> */
    public static function toBlocks(array $doc): array
    {
        $blocks = $text = [];
        // Blok yonidagi bo'sh satrlar faqat yozish uchun turadi, matnga qo'shilib ketmaydi.
        $flush = function (bool $last = false) use (&$blocks, &$text) {
            while ($text && $blocks && self::isBlank($text[0])) {
                array_shift($text);
            }
            while ($text && ! $last && self::isBlank(Arr::last($text))) {
                array_pop($text);
            }
            if (array_filter($text, fn (array $node) => ! self::isBlank($node))) {
                $blocks[] = ['type' => 'text', 'data' => ['html' => EditorRenderer::make(['type' => 'doc', 'content' => $text])->toUnsafeHtml()]];
            }
            $text = [];
        };
        foreach ($doc['content'] ?? [] as $node) {
            if (! is_array($node)) {
                continue;
            }
            // Iqtibos, ro'yxat yoki jadval ichiga tushib qolgan blok yo'qolmaydi: shu bo'lakdan keyin alohida turadi.
            $inside = [];
            $node = self::take($node, $inside);
            if ($node) {
                $text[] = $node;
            }
            foreach ($inside as $block) {
                $flush();
                $blocks[] = $block;
            }
        }
        $flush(true);

        return $blocks;
    }

    /** Bo'sh satr: unda matn ham, rasm ham yo'q. @param array<string, mixed> $node */
    public static function isBlank(array $node): bool
    {
        return ($node['type'] ?? '') === 'paragraph' && empty($node['content']);
    }

    /** @param list<array<string, mixed>> $found */
    private static function take(array $node, array &$found): ?array
    {
        if (($node['type'] ?? '') === 'customBlock') {
            $id = $node['attrs']['id'] ?? null;
            if (is_string($id) && $id !== '') {
                $found[] = ['type' => $id, 'data' => json_decode((string) json_encode($node['attrs']['config'] ?? []), true) ?: []];
            }

            return null;
        }
        if (is_array($node['content'] ?? null)) {
            $left = [];
            foreach ($node['content'] as $child) {
                if (is_array($child) && $child = self::take($child, $found)) {
                    $left[] = $child;
                }
            }
            if ($node['content'] && ! $left) {
                return null;
            }
            $node['content'] = $left;
        }

        return $node;
    }

    /** @return list<array<string, mixed>> */
    private static function textNodes(mixed $html): array
    {
        // Eski zaxira nusxada matn HTML emas, tayyor hujjat bo'lishi mumkin.
        $nodes = self::is($html) ? ($html['content'] ?? []) : (is_string($html) && trim($html) !== '' ? (EditorRenderer::make($html)->toArray()['content'] ?? []) : []);
        $out = [];
        $open = false;
        foreach ($nodes as $node) {
            if (! in_array($node['type'] ?? '', self::INLINE, true)) {
                $out[] = $node;
                $open = false;
            } elseif ($open) {
                $out[array_key_last($out)]['content'][] = $node;
            } else {
                $out[] = ['type' => 'paragraph', 'content' => [$node]];
                $open = true;
            }
        }

        return $out;
    }

    /** Blokdan oldin, keyin va ikki blok orasida yozish uchun satr bo'ladi. Bo'sh qolsa, saqlanmaydi. */
    private static function spaced(array $nodes): array
    {
        $line = ['type' => 'paragraph'];
        $isBlock = fn (?array $node) => ! $node || $node['type'] === 'customBlock';
        $out = [];
        foreach ($nodes as $node) {
            if ($node['type'] === 'customBlock' && $isBlock(Arr::last($out))) {
                $out[] = $line;
            }
            $out[] = $node;
        }

        return $isBlock(Arr::last($out)) ? [...$out, $line] : $out;
    }
}
