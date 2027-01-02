<?php

namespace Tests\Feature;

use App\Cms\Panel\Desk;
use App\Cms\Panel\Failures;
use App\Cms\Settings;
use App\Filament\Resources\Submissions\Pages\ManageSubmissions;
use App\Filament\Widgets\Overview;
use App\Models\FormSubmission;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    private function desk(User $user): Desk
    {
        $this->actingAs($user);

        return new Desk($user);
    }

    private function urls(Desk $desk): array
    {
        $urls = $desk->recent()->map(fn ($t) => Desk::editUrl($t))->all();
        foreach ($desk->queues() as $queue) {
            array_push($urls, ...array_column($queue['links'], 'url'));
            foreach ($queue['rows'] as $row) {
                array_push($urls, ...(isset($row['add']) ? array_column($row['add'], 'url') : [$row['url']]));
            }
        }

        return array_values(array_unique($urls));
    }

    public function test_author_sees_only_own_work_and_every_link_opens(): void
    {
        $editor = $this->user('editor');
        $author = $this->user('author');
        $this->write($editor, ['title' => 'Birovniki']);
        $this->write($editor, ['title' => 'Birovning tekshiruvi', 'status' => 'review']);
        $this->write($author, ['title' => 'Qoralamam', 'status' => 'draft'], null, 'uz', 'post');
        $this->write($author, ['title' => 'Yuborganim', 'status' => 'review'], null, 'uz', 'post');

        $desk = $this->desk($author);
        $queues = $desk->queues();
        $this->assertSame(['drafts', 'sent', 'missing'], array_keys($queues));
        $this->assertSame([1, 1, 2], array_column($queues, 'count'));
        $this->assertSame(['Qoralamam', 'Yuborganim'], $desk->recent()->pluck('title')->sort()->values()->all());
        $this->assertNotEmpty($urls = $this->urls($desk));
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/admin')->assertOk()->assertDontSee('Birovniki')->assertDontSee('Sayt holati')->assertDontSee('Saytni ishga tushirish');
    }

    public function test_language_limit_applies_to_reviews_and_translations(): void
    {
        $admin = $this->user();
        $page = $this->write($admin, ['title' => 'Sahifa', 'status' => 'review']);
        $this->write($admin, ['title' => 'Страница', 'slug' => 'stranitsa', 'status' => 'review'], $page->entry, 'ru');
        $this->write($admin, ['title' => 'Tarjimasiz']);

        $desk = $this->desk($this->user('editor', ['locales' => ['ru']]));
        $queues = $desk->queues();
        $this->assertSame(['Страница'], array_column($queues['review']['rows'], 'title'));
        $this->assertSame(1, $queues['missing']['count']);
        $this->assertSame(['ru'], array_column($queues['missing']['rows'][0]['add'], 'locale'));
        $this->assertSame(['Страница'], $desk->recent()->pluck('title')->all());
    }

    public function test_scheduled_text_is_not_counted_as_live(): void
    {
        $user = $this->user();
        $this->write($user, ['title' => 'Hozir']);
        $this->write($user, ['title' => 'Keyin', 'published_at' => now()->addWeek()->format('Y-m-d H:i:s')]);

        $page = $this->desk($user)->published()[0];
        $this->assertSame(2, $page['total']);
        $this->assertSame(1, $page['live']['uz']);
    }

    public function test_new_submissions_show_the_total_and_open_directly(): void
    {
        foreach (range(1, 7) as $i) {
            FormSubmission::create(['name' => "Mijoz {$i}", 'email' => "m{$i}@example.com", 'message' => 'Salom', 'locale' => 'uz', 'status' => 'new']);
        }
        $queue = $this->desk($this->user())->queues()['submissions'];
        $this->assertSame(7, $queue['count']);
        $this->assertCount(Desk::LIMIT, $queue['rows']);
        $this->get('/admin')->assertOk()->assertSee('Hammasi (7)');

        parse_str((string) parse_url($queue['rows'][0]['url'], PHP_URL_QUERY), $query);
        Livewire::withQueryParams($query)->test(ManageSubmissions::class)->assertSet('defaultTableAction', 'read')->assertSet('defaultTableActionRecord', (string) FormSubmission::max('id'));
    }

    public function test_setup_list_and_site_state(): void
    {
        $user = $this->user();
        $this->get('/admin');
        $desk = $this->desk($user);
        $this->assertSame([false, false, false, false, false], array_column($desk->setup(), 'done'));
        $this->get('/admin')->assertOk()->assertSee('Saytni ishga tushirish')->assertSee('Logotipni yuklang');
        Settings::put(['org.phone' => '+998']);
        $this->assertTrue($desk->setup()[1]['done']);
        Livewire::test(Overview::class)->call('hideSetup')->assertDontSee('Saytni ishga tushirish');
        $this->assertSame([], $desk->setup());

        $state = fn () => array_column($desk->health(), 'state', 'label');
        $this->assertSame('warn', $state()['Pochta']);
        Failures::record(Failures::MAIL, 'xato');
        $this->assertSame('bad', $state()['Pochta']);
        $this->assertArrayNotHasKey('Zaxira nusxa', array_column((new Desk(tap($this->user('admin'), fn ($u) => $this->actingAs($u))))->health(), 'state', 'label'));
        $this->assertSame([], (new Desk($this->user('editor')))->health());
    }
}
