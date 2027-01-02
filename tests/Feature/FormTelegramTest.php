<?php

namespace Tests\Feature;

use App\Cms\Forms\FormSchema;
use App\Cms\Forms\TelegramBot;
use App\Cms\Forms\TelegramDelivery;
use App\Cms\Panel\Failures;
use App\Cms\Settings;
use App\Filament\Pages\SiteSettings;
use App\Filament\Resources\Forms\Pages\EditForm;
use App\Filament\Resources\Submissions\Pages\ManageSubmissions;
use App\Models\ApiKey;
use App\Models\Form;
use App\Models\FormSubmission;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class FormTelegramTest extends TestCase
{
    private const TOKEN = '123456789:AAabcdefghijklmnopqrstuvwxyz0123456';

    private function bot(array $extra = []): void
    {
        Settings::put(['telegram.token' => Crypt::encryptString(self::TOKEN), 'telegram.chats' => '1001, 1002', ...$extra]);
    }

    private function submit(array $data = [], string $url = '/forms/contact/submit')
    {
        return $this->postJson($url, ['_t' => Crypt::encryptString((string) (time() - 30)), 'locale' => 'ru', 'name' => 'Ali <b>', 'phone' => '+998901234567', 'message' => 'Salom & xayr', ...$data]);
    }

    private function ok(): array
    {
        return ['ok' => true, 'result' => []];
    }

    public function test_visitor_gets_the_answer_first_and_the_message_follows(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response($this->ok())]);
        $this->submit()->assertOk();
        $this->assertNull(FormSubmission::sole()->telegram);

        $this->bot();
        $this->submit()->assertOk();
        $s = FormSubmission::latest('id')->first();
        // Bu serverda javobni ajratib bo'lmaydi: xabarni brauzerning keyingi so'rovi yuboradi
        Http::assertNothingSent();
        $this->assertSame('wait', $s->telegram['state']);
        $this->post('/forms/pulse')->assertNoContent();
        $s->refresh();
        $this->assertSame(['sent', ['1001', '1002'], null], [$s->telegram['state'], $s->telegram['done'], $s->telegram_next_at]);
        Http::assertSent(fn (Request $r) => $r['chat_id'] === '1001' && str_contains($r['text'], '<b>Ismingiz:</b> Ali &lt;b&gt;') && str_contains($r['text'], 'Salom &amp; xayr') && $r['parse_mode'] === 'HTML');
        $this->post('/forms/pulse');
        Http::assertSentCount(2);

        // JS'siz va eski manzil
        $this->submit([], '/forms/contact')->assertOk();
        $this->assertSame('wait', FormSubmission::latest('id')->first()->telegram['state']);
        $this->submit(['website' => 'spam']);
        $this->assertSame(3, FormSubmission::count());
    }

    public function test_failed_message_is_retried_without_repeating_the_delivered_chat(): void
    {
        $this->bot();
        $down = true;
        Http::fake(function (Request $r) use (&$down) {
            return $r['chat_id'] === '1002' && $down ? Http::response(['ok' => false, 'error_code' => 429, 'description' => 'Too Many Requests', 'parameters' => ['retry_after' => 200]], 429) : Http::response($this->ok());
        });
        $this->submit();
        $this->post('/forms/pulse');
        $s = FormSubmission::sole();
        $this->assertSame(['wait', ['1001']], [$s->telegram['state'], $s->telegram['done']]);
        $this->assertTrue($s->telegram_next_at->gt(now()->addSeconds(190)));
        $this->assertNotNull(Failures::last(Failures::TELEGRAM));

        $down = false;
        $this->post('/forms/pulse');
        Http::assertSentCount(2);
        $this->travel(5)->minutes();
        // Ochiq sahifa odamni kutdirmaydi, panel so'rovi esa navbatni yuradi
        $this->get('/robots.txt');
        Http::assertSentCount(2);
        $this->get('/admin/login');
        $this->assertSame('sent', $s->fresh()->telegram['state']);
        Http::assertSentCount(3);
        $this->assertNull(Failures::last(Failures::TELEGRAM));
    }

    public function test_blocked_telegram_keeps_the_request_and_never_leaks_the_token(): void
    {
        $this->bot();
        Http::fake(fn () => throw new ConnectionException('cURL error 28: timed out for https://api.telegram.org/bot'.self::TOKEN.'/sendMessage'));
        $this->submit()->assertOk();
        $this->submit()->assertOk();
        $this->post('/forms/pulse')->assertNoContent();
        // Ulanib bo'lmasa, navbatdagilar ham birma-bir kutib o'tirmaydi
        [$a, $b] = FormSubmission::orderBy('id')->get()->all();
        $this->assertSame([1, 0], [$a->telegram['tries'], $b->telegram['tries']]);
        $this->assertTrue($b->telegram_next_at->isFuture());
        $this->assertStringNotContainsString('AAabc', json_encode([$a->telegram, Failures::last(Failures::TELEGRAM)]));
        $this->assertStringContainsString('api.telegram.org', TelegramDelivery::status($a)['error']);
        foreach (glob($this->tmp.'/logs/*') as $log) {
            $this->assertStringNotContainsString('AAabc', file_get_contents($log));
        }

        foreach (range(1, 16) as $i) {
            $this->travel(2)->days();
            TelegramDelivery::run();
        }
        $a->refresh();
        $this->assertSame(['failed', 8, null], [$a->telegram['state'], $a->telegram['tries'], $a->telegram_next_at]);

        app()->setLocale('uz');
        Livewire::actingAs($this->user())->test(ManageSubmissions::class)->assertSee('Yuborilmadi')->callTableAction('telegram', $a)->assertNotified('Yuborilmadi');
        $this->assertSame('wait', $a->fresh()->telegram['state']);
    }

    public function test_wrong_settings_stop_at_once_and_can_be_sent_again_by_hand(): void
    {
        $this->bot(['telegram.chats' => '1001']);
        $answers = [Http::response(['ok' => false, 'error_code' => 400, 'description' => 'Bad Request: chat not found'], 400), Http::response($this->ok())];
        Http::fake(function () use (&$answers) {
            return array_shift($answers);
        });
        $this->submit();
        $this->post('/forms/pulse');
        $s = FormSubmission::sole();
        $this->assertSame(['failed', null], [$s->telegram['state'], $s->telegram_next_at]);
        app()->setLocale('uz');
        $this->actingAs($this->user())->get('/admin')->assertSee('Yetib bormadi');
        Livewire::test(ManageSubmissions::class)->mountTableAction('read', $s)->assertSee('Chat topilmadi')->unmountTableAction()
            ->callTableAction('telegram', $s)->assertNotified('Yuborildi')->assertTableActionHidden('telegram', $s);
        $this->assertNull(Failures::last(Failures::TELEGRAM));
    }

    public function test_broken_template_and_moved_group_still_deliver(): void
    {
        $bot = new TelegramBot(self::TOKEN);
        Http::fake(fn (Request $r) => match (true) {
            isset($r['parse_mode']) && str_contains($r['text'], '<x>') => Http::response(['ok' => false, 'error_code' => 400, 'description' => "Bad Request: can't parse entities"], 400),
            $r['chat_id'] === '-5001' => Http::response(['ok' => false, 'error_code' => 400, 'description' => 'upgraded', 'parameters' => ['migrate_to_chat_id' => -1005001]], 400),
            default => Http::response($this->ok()),
        });
        $this->assertSame('', $bot->send('-5001/7', '<x>a &amp; b')['error']);
        $last = Http::recorded()->last()[0];
        $this->assertSame(['-1005001', 'a & b', 7], [$last['chat_id'], $last['text'], $last['message_thread_id']]);
    }

    public function test_template_fills_fields_and_long_answers_fit(): void
    {
        $s = FormSubmission::make(['name' => 'Ali', 'data' => [['key' => 'name', 'type' => 'name', 'label' => 'Ism', 'value' => 'Ali'], ['key' => 'izoh', 'type' => 'textarea', 'label' => 'Izoh', 'value' => str_repeat('<&', 2500)]]])->setRelation('form', Form::pick(null));
        $this->assertSame("Yangi: Ali\n<i>Aloqa formasi</i>", TelegramDelivery::text($s, "Yangi: {name}\n{yoq}\n<i>{form}</i>\n{page}"));
        foreach ([TelegramDelivery::TEMPLATE, str_repeat('{izoh} ', 200)] as $template) {
            $this->assertTrue(TelegramBot::fits($text = TelegramDelivery::text($s, $template)));
            $this->assertStringContainsString('...', $text);
        }
    }

    public function test_form_overrides_the_shared_bot_and_hides_it_from_others(): void
    {
        $this->bot();
        $form = Form::pick(null);
        $state = fn () => json_decode(json_encode(FormSchema::describe($form->fresh())), true);
        $edit = $state();
        $edit['settings']['telegram'] = ['on' => true, 'token' => '987654321:BBabcdefghijklmnopqrstuvwxyz0123456', 'chats' => '-100777/3 @kanal', 'template' => '{name}', 'saved' => false];
        $page = Livewire::actingAs($this->user())->test(EditForm::class, ['record' => $form->id]);
        $saved = $page->call('save', $edit)->assertNotified('Saqlandi')->effects['returns'][0]['state'];
        $this->assertSame(['', true, '-100777/3, @kanal'], [$saved['settings']['telegram']['token'], $saved['settings']['telegram']['saved'], $saved['settings']['telegram']['chats']]);
        $this->assertStringNotContainsString('BBabc', json_encode($form->fresh()->settings));
        $this->assertSame(['987654321:BBabcdefghijklmnopqrstuvwxyz0123456', ['-100777/3', '@kanal'], '{name}'], array_values(TelegramDelivery::config($form->fresh())));

        // Token yozilmasa qoladi, chiqarib tashlansa umumiy botga qaytadi
        $page->call('save', $state());
        $this->assertStringStartsWith('9876', TelegramDelivery::config($form->fresh())['token']);
        $bad = $state();
        $bad['settings']['telegram']['chats'] = 'xato!';
        $this->assertSame(['chats'], array_keys($page->call('save', $bad)->effects['returns'][0]['errors']));

        // Arizalarni ko'ra olmaydigan odam ularni boshqa chatga bura olmaydi
        Settings::put(['access.roles' => ['formachi' => ['name' => 'Formachi', 'abilities' => ['forms.manage'], 'locales' => []]]]);
        $steal = $state();
        $steal['settings']['telegram'] = ['on' => true, 'chats' => '666666', 'token' => ''];
        $other = Livewire::actingAs($this->user('formachi'))->test(EditForm::class, ['record' => $form->id])->assertDontSee('-100777')->assertDontSee('1001');
        $other->call('save', $steal)->assertNotified('Saqlandi');
        $this->assertSame('-100777/3, @kanal', $form->fresh()->settings['telegram']['chats']);
        $other->call('telegram', $steal)->assertForbidden();

        ApiKey::create(['name' => 'Next', 'prefix' => 'x', 'hash' => hash('sha256', 'kalit'), 'rate_limit' => 100]);
        $json = $this->withToken('kalit')->getJson('/api/v1/forms/contact')->assertOk()->getContent();
        $this->assertStringNotContainsString('100777', $json);

        $off = $state();
        $off['settings']['telegram']['on'] = false;
        $form->update(FormSchema::clean($off, $form->fresh())[0]);
        $this->assertNull(TelegramDelivery::config($form));
    }

    public function test_buttons_try_unsaved_settings_and_find_chats(): void
    {
        Http::fake(fn (Request $r) => str_ends_with($r->url(), 'getUpdates')
            ? Http::response(['ok' => true, 'result' => [['update_id' => 1, 'message' => ['chat' => ['id' => 55501, 'first_name' => 'Ali <i>']]], ['update_id' => 2, 'my_chat_member' => ['chat' => ['id' => -100222, 'title' => 'Savdo']]]]])
            : Http::response($r['chat_id'] === '4040' ? ['ok' => false, 'error_code' => 403, 'description' => 'Forbidden: bot was blocked'] : $this->ok()));
        $form = Form::pick(null);
        $state = json_decode(json_encode(FormSchema::describe($form)), true);
        $page = Livewire::actingAs($this->user())->test(EditForm::class, ['record' => $form->id]);
        $try = fn (array $t, bool $find = false) => $page->call('telegram', array_replace_recursive($state, ['settings' => ['telegram' => $t]]), $find)->effects['returns'][0];
        $this->assertSame(['error' => 'Bot tokenini yozing.'], $try([]));
        $this->assertSame([['id' => '55501', 'name' => 'Ali <i>'], ['id' => '-100222', 'name' => 'Savdo']], $try(['token' => self::TOKEN], true)['chats']);
        $this->assertSame(['sent' => ['55501']], $try(['token' => self::TOKEN, 'chats' => '55501']));
        $this->assertStringContainsString('/start', $try(['token' => self::TOKEN, 'chats' => '4040'])['error']);
        $this->assertSame(0, FormSubmission::count());

        $settings = Livewire::test(SiteSettings::class)->fillForm(['telegram__token' => 'xato'])->call('save')->assertHasFormErrors(['telegram__token']);
        $settings->fillForm(['telegram__token' => self::TOKEN, 'telegram__chats' => '55501'])->callAction(TestAction::make('testTelegram')->schemaComponent('telegramButtons', schema: 'form'))->assertNotified('Sinov xabari yuborildi.');
        $settings->call('save')->assertHasNoFormErrors()->assertSet('data.telegram__token', null);
        $this->assertSame(self::TOKEN, TelegramBot::decrypt(Settings::get('telegram.token')));
        $this->assertStringNotContainsString('AAabc', (string) json_encode(Settings::get('telegram.token')));
    }
}
