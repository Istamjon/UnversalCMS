<?php

namespace Tests\Feature;

use App\Cms\Content\EntryService;
use App\Cms\Menus;
use App\Cms\Theme\Site;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Menus\Pages\EditMenu;
use App\Filament\Resources\Menus\Pages\ManageMenus;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Entry;
use App\Models\Menu;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MenuTest extends TestCase
{
    private function link(string $url, array $label, array $children = [], bool $tab = false): array
    {
        return ['kind' => 'url', 'url' => $url, 'label' => $label, 'new_tab' => $tab, 'children' => $children];
    }

    private function menu(array $items, string $location = 'header'): Menu
    {
        return Menu::create(['name' => $location, 'location' => $location, 'items' => $items]);
    }

    private function labels(string $locale = 'uz', string $location = 'header'): array
    {
        return array_map(fn ($i) => $i['children'] ? [$i['label'] => array_column($i['children'], 'label')] : $i['label'], (new Site($locale))->menu($location));
    }

    public static function urls(): array
    {
        return [
            ['example.com', 'https://example.com'], ['example.com/a?b=1', 'https://example.com/a?b=1'], ['https://sayt.uz/x', 'https://sayt.uz/x'], ['/aloqa', '/aloqa'], ['aloqa', '/aloqa'], ['#contact', '#contact'],
            ['info@sayt.uz', 'mailto:info@sayt.uz'], ['+998 90 123-45-67', 'tel:+998901234567'], ['javascript:alert(1)', null], ['bu manzil emas!!', null], ['https://', null], ['', null], ['//evil.com', null],
        ];
    }

    #[DataProvider('urls')]
    public function test_typed_links_are_fixed_or_refused(string $typed, ?string $expected): void
    {
        $this->assertSame($expected, Menus::url($typed));
    }

    public function test_children_stay_on_the_site_when_the_parent_is_hidden_or_deleted(): void
    {
        $user = $this->user();
        $page = $this->write($user, ['title' => 'Ota', 'slug' => 'ota']);
        $this->menu([['kind' => 'entry', 'entry_id' => $page->entry_id, 'label' => [], 'children' => [$this->link('/a', ['uz' => 'Ichki'])]], $this->link('/b', ['uz' => 'Oxirgi'])]);
        $this->assertSame([['Ota' => ['Ichki']], 'Oxirgi'], $this->labels());
        $this->assertSame(['Ichki', 'Oxirgi'], $this->labels('ru'));

        app(EntryService::class)->delete($user, $page->entry);
        $this->assertSame(['Ichki', 'Oxirgi'], $this->labels());
    }

    public function test_menu_with_a_deleted_page_can_be_saved_and_shows_it(): void
    {
        $user = $this->user();
        $page = $this->write($user, ['title' => 'Ketgan']);
        $menu = $this->menu([['kind' => 'entry', 'entry_id' => $page->entry_id, 'label' => [], 'new_tab' => false, 'children' => []]]);
        $this->assertStringContainsString('Yuqori menyu', Menus::warning($page->entry, 'x'));
        app(EntryService::class)->delete($user, $page->entry);

        $info = Menus::describe($menu->items)[0]['info'];
        $this->assertTrue($info['gone']);
        $this->assertSame('Ketgan', $info['title']);
        Livewire::actingAs($user)->test(EditMenu::class, ['record' => $menu->id])->call('save', [...$menu->items, ['id' => 'b2'] + $this->link('sayt.uz', ['uz' => 'Sayt'])])->assertNotified('Saqlandi');
        $this->assertSame('https://sayt.uz', $menu->fresh()->items[1]['url']);
        $this->assertTrue(AuditLog::where('action', 'menu.updated')->exists());
    }

    public function test_opening_and_saving_keeps_an_old_menu_as_it_was(): void
    {
        $page = $this->write($this->user());
        $items = [
            ['kind' => 'entry', 'entry_id' => $page->entry_id, 'label' => ['ru' => 'О нас'], 'new_tab' => false, 'children' => [$this->link('https://example.com', ['uz' => 'A', 'en' => 'B'], [], true)]],
            ['kind' => 'archive', 'archive' => 'post', 'label' => [], 'new_tab' => false, 'children' => []],
        ];
        $menu = $this->menu($items);
        Livewire::actingAs($this->user())->test(EditMenu::class, ['record' => $menu->id])->call('save', json_decode(json_encode(Menus::describe($items)), true));
        // MySQL JSON kalitlarini o'z tartibida qaytaradi, shuning uchun tartib solishtirilmaydi
        $this->assertJsonStringEqualsJsonString(json_encode($items), json_encode($menu->fresh()->items));
    }

    public function test_bad_items_are_reported_and_nothing_is_saved(): void
    {
        $menu = $this->menu([]);
        [, $errors] = Menus::clean([['id' => 'a'] + $this->link('javascript:alert(1)', ['uz' => 'X']), ['id' => 'b'] + $this->link('/x', [], [['id' => 'c'] + $this->link('https://', ['uz' => 'Y'])])]);
        $this->assertSame(['a', 'b', 'c'], array_keys($errors));
        Livewire::actingAs($this->user())->test(EditMenu::class, ['record' => $menu->id])->call('save', [['id' => 'a'] + $this->link('', ['uz' => 'X'])])->assertNotified('Saqlanmadi');
        $this->assertSame([], $menu->fresh()->items);
        $this->assertSame([], Menus::clean([['kind' => 'yoq'], 'matn'])[0]);
        $deep = Menus::clean([$this->link('/1', ['uz' => '1'], [$this->link('/2', ['uz' => '2'], [$this->link('/3', ['uz' => '3'], [$this->link('/4', ['uz' => '4'])])])])])[0];
        $this->assertSame('/3', $deep[0]['children'][0]['children'][0]['url']);
        $this->assertSame([], $deep[0]['children'][0]['children'][0]['children']);
    }

    public function test_untranslated_link_falls_back_and_category_follows_its_language(): void
    {
        $category = CategoryResource::persist(new Category, ['t' => ['uz' => ['name' => 'Yangilik', 'slug' => 'yangilik']]]);
        $this->menu([$this->link('/a', ['uz' => 'Hamkor']), ['kind' => 'category', 'category_id' => $category->id, 'label' => []]]);

        $this->assertSame(['Hamkor'], $this->labels('ru'));
        $this->assertSame(['Hamkor', 'Yangilik'], $this->labels());
        $this->assertSame('/blog?category=yangilik', (new Site('uz'))->menu('header')[1]['url']);
        $this->get('/blog?category=yangilik')->assertOk()->assertSee('href="/blog?category=yangilik"', false);
    }

    public function test_footer_shows_children_and_new_tab(): void
    {
        $this->menu([$this->link('/a', ['uz' => 'Ota'], [$this->link('https://example.com', ['uz' => 'Bola'], [], true)])], 'footer');
        $this->get('/yoq')->assertNotFound()->assertSeeInOrder(['>Ota</a>', 'href="https://example.com"', 'target="_blank"', 'Bola'], false);
    }

    public function test_menu_page_rights_and_free_locations(): void
    {
        $menu = $this->menu([]);
        $this->actingAs($this->user('author'))->get("/admin/menus/{$menu->id}/edit")->assertForbidden();
        $this->flushSession();
        $this->actingAs($this->user('editor'))->get("/admin/menus/{$menu->id}/edit")->assertOk()->assertSee('Yuqori menyu');

        Livewire::test(EditMenu::class, ['record' => $menu->id])->callAction('rename', ['name' => 'Asosiy', 'location' => 'header'])->assertHasNoFormErrors();
        $this->assertSame('Asosiy', $menu->fresh()->name);
        $this->assertSame(['footer'], array_keys(Menus::freeLocations()));
        Livewire::test(ManageMenus::class)->callAction('create', ['name' => 'Past', 'location' => 'footer'])->assertHasNoFormErrors()->assertRedirect();
        Livewire::test(ManageMenus::class)->assertActionHidden('create');
    }

    public function test_catalog_lists_pages_posts_and_categories(): void
    {
        $user = $this->user();
        $this->write($user, ['title' => 'Biz haqimizda']);
        $this->write($user, ['title' => 'Qoralama post', 'status' => 'draft'], null, 'uz', 'post');
        $page = Livewire::actingAs($user)->test(EditMenu::class, ['record' => $this->menu([])->id])->instance();

        $this->assertSame(['Biz haqimizda'], array_column(array_column($page->catalog('page'), 'info'), 'title'));
        $posts = $page->catalog('post');
        $this->assertSame(['archive', 'entry'], array_column($posts, 'kind'));
        $this->assertSame([], $posts[1]['info']['live']);
        $this->assertSame([], $page->catalog('page', '100%'));
        $this->assertSame(1, Entry::where('type', 'page')->count());
    }

    public function test_third_level_reaches_the_header_footer_and_api(): void
    {
        $tree = [$this->link('/x', ['uz' => 'Xizmatlar'], [$this->link('/d', ['uz' => 'Dizayn'], [$this->link('/l', ['uz' => 'Logotip'])])])];
        $menu = $this->menu($tree);
        $this->menu($tree, 'footer');

        $html = preg_replace('/\s+/', ' ', $this->get('/yoq')->assertNotFound()->getContent());
        $this->assertSame(2, preg_match_all('~>Xizmatlar</a> <ul> ?<li class="has-sub" ?> <a href="/d" *>Dizayn</a> <ul> ?<li *> <a href="/l" *>Logotip</a>~', $html));
        $this->assertSame('Logotip', (new Site('uz'))->menu('header')[0]['children'][0]['children'][0]['label']);

        Livewire::actingAs($this->user())->test(EditMenu::class, ['record' => $menu->id])->call('save', json_decode(json_encode(Menus::describe($tree)), true))->assertNotified('Saqlandi');
        $this->assertJsonStringEqualsJsonString(json_encode($tree), json_encode($menu->fresh()->items));
    }
}
