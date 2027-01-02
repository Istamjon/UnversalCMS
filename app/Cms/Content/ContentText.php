<?php

namespace App\Cms\Content;

use App\Models\Media;
use Illuminate\Support\Str;

/**
 * Bloklardagi matnni o'qiydi: SEO bahosi, qisqa matn, meta description va kalit so'zlar shundan olinadi.
 * Saqlanmagan formadagi holat bilan ham ishlaydi: u yerda bloklar ro'yxati emas, muharrirning hujjati bo'ladi.
 */
class ContentText
{
    /** Ko'p uchraydigan, lekin ma'no bermaydigan so'zlar. */
    private const STOP = 'bilan uchun ham boyicha turli qachonki shuningdek yoki lekin ammo agar bunda bular ular bizning sizning ularning hamda kerak mumkin qilish qilib qiladi boladi bolib bolgan bolsa esa eng juda har barcha hamma yana keyin oldin orqali haqida shuning shunday bunday qanday nima nimani qachon qayerda yerda faqat hali endi biroq chunki sababli tomonidan qadar kabi singari bor yoq emas edi ekan deb dan '
        .'этот эта эти если когда также который которая которые чтобы только очень можно нужно быть были будет есть наши ваши свой свои через после перед между более менее всех всего этого того для как что или при без над под они мы вы его '
        .'this that these those with from your have will which when where what into about they them their there been were more most also than then only other some such very just can our you and the for are not';

    /** @param array<int|string, mixed> $blocks */
    public function __construct(private array $blocks) {}

    /** @param array<int|string, mixed>|null $blocks */
    public static function of(?array $blocks): self
    {
        if (BlockDocument::is($blocks)) {
            $blocks = BlockDocument::toBlocks($blocks);
        }

        return new self(array_map(fn ($block) => is_array($block) ? ['type' => $block['type'] ?? '', 'data' => self::render((array) ($block['data'] ?? []))] : [], array_values($blocks ?? [])));
    }

    /** Hujjat daraxtlari o'rniga HTML qo'yilgan bloklar. @return list<array<string, mixed>> */
    public function blocks(): array
    {
        return $this->blocks;
    }

    public function html(): string
    {
        $out = '';
        foreach ($this->blocks as $block) {
            $out .= self::gather($block['data'] ?? []);
        }

        return $out;
    }

    public function plain(): string
    {
        return self::strip($this->html());
    }

    public static function strip(string $html): string
    {
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5);

        return trim((string) preg_replace(['/[\s\x{00a0}]+/u', '/ (?=[.,!?;:])/u'], [' ', ''], $text));
    }

    /** Faqat gaplardan iborat matn: sarlavha va ro'yxat nomlari qisqa matnga tushmaydi. */
    public function prose(): string
    {
        preg_match_all('~<(p|blockquote)\b[^>]*>(.*?)</\1>~is', $this->html(), $found);
        $text = self::strip(implode(' ', array_map(fn ($p) => '<p>'.$p.'</p>', $found[2])));

        return $text !== '' ? $text : $this->plain();
    }

    public function words(): int
    {
        return (int) preg_match_all('/[\p{L}\p{N}][\p{L}\p{N}\'’‘ʻʼ`-]*/u', $this->plain());
    }

    public function headings(): int
    {
        return (int) preg_match_all('~<h[2-6]\b~i', $this->html());
    }

    public function links(): int
    {
        return (int) preg_match_all('~<a\b[^>]*href=~i', $this->html());
    }

    /** Matndagi alt matnsiz rasmlar soni. */
    public function imagesWithoutAlt(string $locale): int
    {
        preg_match_all('~<img\b[^>]*>~i', $this->html(), $found);
        $bad = count(array_filter($found[0], fn ($img) => ! preg_match('~\balt="[^"]+"~i', $img)));
        foreach (Blocks::media($this->blocks) as $media) {
            $bad += $media->isImage() && $media->altFor($locale) === '' ? 1 : 0;
        }

        return $bad;
    }

    /** Kontentdagi birinchi rasm: asosiy rasm uchun taklif. */
    public function firstImage(): ?Media
    {
        foreach ($this->blocks as $block) {
            $ids = [];
            array_walk_recursive($block, function ($value, $key) use (&$ids, $block) {
                if (is_numeric($value) && ($key === 'media_id' || (is_int($key) && isset($block['data']['media_ids'])))) {
                    $ids[] = (int) $value;
                }
            });
            $media = $ids ? Media::whereIn('id', $ids)->where('mime', 'like', 'image/%')->get()->sortBy(fn (Media $m) => array_search($m->id, $ids, true))->first() : null;
            if (! $media && preg_match('~<img\b[^>]*src="([^"]+)"~i', self::gather($block['data'] ?? []), $m)) {
                $media = Media::where('path', 'like', '%'.addcslashes(basename((string) parse_url($m[1], PHP_URL_PATH)), '%_\\'))->first();
            }
            if ($media) {
                return $media;
            }
        }

        return null;
    }

    /** Butun gaplardan iborat qisqa matn. Sig'masa, so'z chegarasida kesiladi. */
    public function summary(int $max): string
    {
        $text = $this->prose();
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $out = '';
        foreach (preg_split('/(?<=[.!?…])\s+/u', $text) ?: [] as $sentence) {
            if (mb_strlen($out.' '.$sentence) > $max) {
                break;
            }
            $out = trim($out.' '.$sentence);
        }

        return mb_strlen($out) >= $max * 0.75 ? $out : rtrim(Str::limit($text, $max - 1, '', true), ' ,;:-').'…';
    }

    /** Eng ko'p uchragan so'zlar. Qo'shimchalar farqi bitta so'z deb sanaladi, sarlavhadagi so'z og'irroq. @return list<string> */
    public function keywords(string $title, int $limit = 6): array
    {
        $stop = array_flip(explode(' ', self::STOP));
        $score = $forms = [];
        foreach ([[$title, 4], [$this->plain(), 1]] as [$text, $weight]) {
            preg_match_all('/[\p{L}][\p{L}\'’‘ʻʼ`-]{3,}/u', mb_strtolower($text), $found);
            foreach ($found[0] as $word) {
                $plain = self::normal($word);
                if (isset($stop[$plain])) {
                    continue;
                }
                $stem = self::stem($plain);
                $score[$stem] = ($score[$stem] ?? 0) + $weight;
                $forms[$stem][$word] = ($forms[$stem][$word] ?? 0) + 1;
            }
        }
        $score = array_filter($score, fn ($n) => $n > 1);
        arsort($score);

        return array_map(function ($stem) use ($forms) {
            $words = array_map(strval(...), array_keys($forms[$stem]));
            usort($words, fn ($a, $b) => mb_strlen($a) <=> mb_strlen($b));

            return $words[0];
        }, array_slice(array_keys($score), 0, $limit));
    }

    /** Kalit so'z matnda bormi: apostrof turi, katta-kichik harf va qo'shimcha farq qilmaydi. */
    public static function contains(string $text, string $keyword): bool
    {
        $words = array_filter(explode(' ', self::normal($keyword)));

        return $words !== [] && str_contains(' '.self::normal($text), ' '.implode(' ', [...array_slice($words, 0, -1), self::stem(end($words))]));
    }

    /** Solishtirish uchun sodda ko'rinish: kichik harf, apostrofsiz, belgilar o'rniga bo'sh joy. */
    public static function normal(string $text): string
    {
        $text = str_replace(["'", '’', '‘', 'ʻ', 'ʼ', '`'], '', mb_strtolower($text));

        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text));
    }

    public static function stem(string $word): string
    {
        $short = (string) preg_replace('/(?:lar|ler)?(?:imiz|ingiz|i|si)?(?:ning|ni|ga|da|dan)?$|(?:ами|ями|ого|его|ому|ему|ов|ев|ей|ах|ях|ам|ям|ый|ий|ая|яя|ое|ые|ие|а|я|ы|и|у|ю|е|о)$|(?:ing|es|s)$/u', '', $word, 1);

        return mb_strlen($short) >= 4 ? $short : $word;
    }

    /** @param array<int|string, mixed> $data @return array<int|string, mixed> */
    private static function render(array $data): array
    {
        foreach ($data as $key => $value) {
            if ($key === 'html' && is_array($value)) {
                $data[$key] = ($value['type'] ?? '') === 'doc' ? EditorRenderer::make($value)->toUnsafeHtml() : '';
            } elseif (is_array($value)) {
                $data[$key] = self::render($value);
            }
        }

        return $data;
    }

    /** @param array<int|string, mixed> $data */
    private static function gather(array $data): string
    {
        $out = '';
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $out .= self::gather($value);
            } elseif (is_string($value) && trim($value) !== '') {
                $out .= match ($key) {
                    'html' => $value,
                    'title', 'question' => '<h2>'.e($value).'</h2>',
                    'text' => '<p>'.e($value).'</p>',
                    'caption', 'label', 'value', 'author', 'role' => '<span>'.e($value).'</span>',
                    'url', 'button_url', 'second_url' => '<a href="'.e($value).'"></a>',
                    default => '',
                };
            }
        }

        return $out;
    }
}
