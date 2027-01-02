<?php

namespace App\Cms\Install;

use App\Cms\Content\EntryService;
use App\Cms\Content\Urls;
use App\Cms\Languages;
use App\Cms\Settings;
use App\Enums\EntryType;
use App\Models\Entry;
use App\Models\Menu;
use App\Models\User;

/** Bo'sh sayt o'rniga tahrirlashga tayyor bosh sahifa, "Biz haqimizda", "Aloqa" va bitta post. */
class DemoContent
{
    public function __construct(private EntryService $entries) {}

    public function create(User $user): void
    {
        $home = $about = $contact = null;
        foreach (array_intersect(Languages::codes(), array_keys(self::texts())) as $locale) {
            $t = self::texts()[$locale];
            $contact = $this->page($user, $contact, $locale, $t['contact'], [
                ['type' => 'contact_form', 'data' => ['title' => $t['form'], 'text' => $t['form_text']]],
            ]);
            $about = $this->page($user, $about, $locale, $t['about'], [
                ['type' => 'text', 'data' => ['html' => $t['about_html']]],
                ['type' => 'faq', 'data' => ['title' => $t['faq'], 'items' => $t['faq_items']]],
            ]);
            $contactUrl = Urls::localePrefix($locale).'/'.$t['contact'][1];
            $home = $this->page($user, $home, $locale, $t['home'], [
                ['type' => 'hero', 'data' => ['title' => $t['hero'], 'text' => $t['hero_text'], 'button_label' => $t['contact'][0], 'button_url' => $contactUrl]],
                ['type' => 'features', 'data' => ['title' => $t['services'], 'items' => $t['service_items']]],
                ['type' => 'entries', 'data' => ['title' => $t['news'], 'type' => 'post', 'limit' => 3]],
                ['type' => 'cta', 'data' => ['title' => $t['cta'], 'text' => $t['cta_text'], 'button_label' => $t['contact'][0], 'button_url' => $contactUrl]],
            ]);
            $post = $this->entries->save($user, EntryType::Post, $post ?? null, $locale, ['user_id' => $user->id], [
                'title' => $t['post'][0], 'slug' => $t['post'][1], 'excerpt' => $t['post'][2], 'status' => 'published',
                'blocks' => [['type' => 'text', 'data' => ['html' => $t['post_html']]]], 'seo' => [],
            ])->entry;
        }
        if (! $home) {
            return;
        }

        Settings::put(['site.home_id' => $home->id]);
        $item = fn (Entry $e) => ['kind' => 'entry', 'entry_id' => $e->id, 'label' => [], 'new_tab' => false, 'children' => []];
        $items = [$item($about), ['kind' => 'archive', 'archive' => 'post', 'label' => [], 'new_tab' => false, 'children' => []], $item($contact)];
        Menu::whereIn('location', ['header', 'footer'])->get()->each->update(['items' => $items]);
    }

    private function page(User $user, ?Entry $entry, string $locale, array $text, array $blocks): Entry
    {
        return $this->entries->save($user, EntryType::Page, $entry, $locale, ['user_id' => $user->id], [
            'title' => $text[0], 'slug' => $text[1], 'excerpt' => $text[2], 'status' => 'published', 'blocks' => $blocks, 'seo' => [],
        ])->entry;
    }

    private static function texts(): array
    {
        $items = fn (array $rows) => array_map(fn ($r) => ['title' => $r[0], 'text' => $r[1]], $rows);
        $faq = fn (array $rows) => array_map(fn ($r) => ['question' => $r[0], 'html' => "<p>{$r[1]}</p>"], $rows);

        return [
            'uz' => [
                'home' => ['Bosh sahifa', 'bosh-sahifa', 'Kompaniyangiz nima qilishini bir-ikki gapda yozing.'],
                'hero' => 'Kompaniyangiz nima qilishini shu yerga yozing', 'hero_text' => 'Bu namuna matn. Uni Sahifalar bo\'limida o\'zgartiring.',
                'services' => 'Xizmatlar', 'service_items' => $items([['Birinchi xizmat', 'Mijoz nima oladi va qancha vaqtda, qisqacha yozing.'], ['Ikkinchi xizmat', 'Har bir bandga alohida sahifa havolasini qo\'shish mumkin.'], ['Uchinchi xizmat', 'Keraksiz bandni o\'chirib tashlang.']]),
                'news' => 'Yangiliklar', 'cta' => 'Savolingiz bormi?', 'cta_text' => 'Yozib qoldiring, javob beramiz.',
                'about' => ['Biz haqimizda', 'biz-haqimizda', 'Kompaniya tarixi, jamoa va ish tartibi.'], 'about_html' => '<h2>Kompaniya haqida</h2><p>Qachon ish boshlagansiz, kimlar bilan ishlaysiz va nimani yaxshi bilasiz, shu yerda yozing.</p>',
                'faq' => 'Ko\'p so\'raladigan savollar', 'faq_items' => $faq([['Buyurtma qanday beriladi?', 'Javobingizni shu yerga yozing.'], ['To\'lov qanday amalga oshiriladi?', 'Javobingizni shu yerga yozing.']]),
                'contact' => ['Aloqa', 'aloqa', 'Biz bilan bog\'lanish.'], 'form' => 'Xabar qoldiring', 'form_text' => 'Ish kunlarida javob beramiz.',
                'post' => ['Saytimiz ishga tushdi', 'saytimiz-ishga-tushdi', 'Bu birinchi namuna post.'], 'post_html' => '<p>Bu postni tahrirlang yoki o\'chirib, o\'zingiznikini yozing.</p>',
            ],
            'ru' => [
                'home' => ['Главная', 'glavnaya', 'Опишите в одном-двух предложениях, чем занимается компания.'],
                'hero' => 'Напишите здесь, чем занимается компания', 'hero_text' => 'Это пример текста. Измените его в разделе страниц.',
                'services' => 'Услуги', 'service_items' => $items([['Первая услуга', 'Коротко: что получает клиент и в какие сроки.'], ['Вторая услуга', 'К каждому пункту можно добавить ссылку на страницу.'], ['Третья услуга', 'Лишний пункт просто удалите.']]),
                'news' => 'Новости', 'cta' => 'Есть вопрос?', 'cta_text' => 'Напишите нам, мы ответим.',
                'about' => ['О компании', 'o-kompanii', 'История компании, команда и порядок работы.'], 'about_html' => '<h2>О компании</h2><p>Расскажите, когда вы начали работу, с кем работаете и что умеете лучше всего.</p>',
                'faq' => 'Частые вопросы', 'faq_items' => $faq([['Как сделать заказ?', 'Напишите здесь ваш ответ.'], ['Как проходит оплата?', 'Напишите здесь ваш ответ.']]),
                'contact' => ['Контакты', 'kontakty', 'Как с нами связаться.'], 'form' => 'Оставьте сообщение', 'form_text' => 'Отвечаем в рабочие дни.',
                'post' => ['Наш сайт запущен', 'nash-sayt-zapushchen', 'Это первая пробная запись.'], 'post_html' => '<p>Отредактируйте эту запись или удалите её и напишите свою.</p>',
            ],
            'en' => [
                'home' => ['Home', 'home', 'Say what your company does in a sentence or two.'],
                'hero' => 'Say what your company does here', 'hero_text' => 'This is sample text. Change it in the Pages section.',
                'services' => 'Services', 'service_items' => $items([['First service', 'What the client gets, and how soon.'], ['Second service', 'Each item can link to its own page.'], ['Third service', 'Delete the items you do not need.']]),
                'news' => 'News', 'cta' => 'Have a question?', 'cta_text' => 'Write to us and we will reply.',
                'about' => ['About us', 'about', 'Our history, team and way of working.'], 'about_html' => '<h2>About the company</h2><p>Tell visitors when you started, who you work with and what you do best.</p>',
                'faq' => 'Common questions', 'faq_items' => $faq([['How do I place an order?', 'Write your answer here.'], ['How does payment work?', 'Write your answer here.']]),
                'contact' => ['Contact', 'contact', 'How to reach us.'], 'form' => 'Leave a message', 'form_text' => 'We reply on working days.',
                'post' => ['Our website is live', 'our-website-is-live', 'This is the first sample post.'], 'post_html' => '<p>Edit this post, or delete it and write your own.</p>',
            ],
        ];
    }
}
