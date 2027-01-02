<?php

namespace Tests\Feature;

use App\Cms\Settings;
use App\Cms\Theme\SiteCode;
use App\Cms\Theme\Tracking;
use App\Filament\Pages\TrackingSettings;
use App\Models\ApiKey;
use Livewire\Livewire;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    /** @return array<string, mixed> */
    private function config(string $url = '/'): array
    {
        preg_match('~<script id="cms-tracking" type="application/json">(.*?)</script>~s', $this->get($url)->assertOk()->getContent(), $m);

        return json_decode($m[1] ?? '[]', true);
    }

    public function test_id_is_taken_from_a_pasted_code(): void
    {
        $this->assertSame('G-ABC123XYZ9', Tracking::id('ga', '<script async src="https://www.googletagmanager.com/gtag/js?id=G-ABC123XYZ9"></script>'));
        $this->assertSame('GTM-ABCD123', Tracking::id('gtm', ' gtm-abcd123 '));
        $this->assertSame('98765432', Tracking::id('metrika', 'm[i].l=1*new Date(); ym(98765432, "init", {clickmap:true});'));
        $this->assertNull(Tracking::id('ga', 'UA-12345-1'));
        $this->assertNull(Tracking::id('ga', 'GTM-ABCD123'));
        $this->assertNull(Tracking::id('metrika', '"><script>'));
    }

    public function test_settings_reach_the_page_in_its_language(): void
    {
        $user = $this->user();
        $this->assertStringNotContainsString('cms-tracking', $this->get('/')->getContent());
        $policy = $this->write($user, ['title' => 'Maxfiylik', 'slug' => 'maxfiylik']);
        $this->write($user, ['title' => 'О нас', 'slug' => 'o-nas'], locale: 'ru');
        $this->actingAs($user);
        Livewire::test(TrackingSettings::class)->set('data.ga', 'xato')->call('save')->assertHasFormErrors(['ga']);
        Livewire::test(TrackingSettings::class)->set('data.ga', 'g-abc123xyz9')->set('data.metrika', '12345678')->set('data.consent', true)
            ->set('data.text.ru', 'Свой </script> текст')->set('data.policy_id', $policy->entry_id)->call('save')->assertHasNoFormErrors();
        auth()->logout();

        $uz = $this->config();
        $this->assertSame(['G-ABC123XYZ9', '12345678', ['statistics']], [$uz['ga'], $uz['metrika'], $uz['consent']['purposes']]);
        $this->assertStringContainsString('cookie ishlatamiz', $uz['consent']['text']);
        $this->assertSame(['label' => 'Maxfiylik', 'url' => '/maxfiylik'], $uz['consent']['policy']);
        $ru = $this->config('/ru/o-nas');
        $this->assertSame(['Свой </script> текст', 'Отклонить'], [$ru['consent']['text'], $ru['words']['reject']]);
        $this->get('/')->assertSee('href="#cookies"', false)->assertDontSee('googletagmanager.com', false);

        // Reklama turi faqat kerak bo'lganda so'raladi, ro'yxat o'zgarsa rozilik qayta olinadi
        Settings::put(['track.gtm' => 'GTM-ABCD123']);
        $new = $this->config();
        $this->assertSame(['statistics', 'marketing'], $new['consent']['purposes']);
        $this->assertNotSame($uz['consent']['version'], $new['consent']['version']);
    }

    public function test_counters_stay_out_of_preview_and_go_to_the_api(): void
    {
        Settings::put(['track.ga' => 'G-ABC123XYZ9']);
        $user = $this->user();
        $t = $this->write($user, ['title' => 'Sahifa', 'slug' => 'sahifa']);
        $this->assertNull($this->config('/sahifa')['consent']);
        $this->actingAs($user)->get('/preview/'.$t->id)->assertOk()->assertDontSee('cms-tracking');
        $this->get('/admin')->assertOk()->assertDontSee('cms-tracking');

        [, $key] = ApiKey::issue('Sinov');
        $this->getJson('/api/v1/site', ['Authorization' => 'Bearer '.$key])->assertOk()->assertJsonPath('data.tracking.ga', 'G-ABC123XYZ9')->assertJsonPath('data.tracking.consent', null);
    }

    public function test_gtm_needs_the_same_permission_as_custom_html(): void
    {
        Settings::put(['track.gtm' => 'GTM-OLD1234', SiteCode::HTML['head'] => '<script type="text/plain" data-consent="marketing">x()</script>']);
        $this->assertSame(['statistics', 'marketing'], Tracking::purposes());
        $this->assertFalse(TrackingSettings::canAccess());
        $this->actingAs($this->user('admin'));
        $this->assertFalse(TrackingSettings::canUseGtm());
        Livewire::test(TrackingSettings::class)->assertOk()->set('data.gtm', 'GTM-NEW5678')->call('save')->assertHasNoFormErrors();
        $this->assertSame('GTM-OLD1234', Settings::get('track.gtm'));
    }
}
