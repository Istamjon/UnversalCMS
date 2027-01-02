<?php

namespace Tests\Feature;

use App\Cms\Forms\FormSchema;
use App\Cms\Forms\FormStyle;
use App\Cms\Settings;
use App\Cms\Theme\Site;
use App\Filament\Resources\Forms\FormResource;
use App\Filament\Resources\Forms\Pages\EditForm;
use App\Filament\Resources\Forms\Pages\ManageForms;
use App\Filament\Resources\Submissions\Pages\ManageSubmissions;
use App\Models\ApiKey;
use App\Models\Form;
use App\Models\FormSubmission;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class FormTest extends TestCase
{
    private function project(array $settings = []): Form
    {
        $data = FormSchema::template('project');

        return Form::create(['key' => 'loyiha', 'name' => 'Loyiha', 'steps' => $data['steps'], 'settings' => [...$data['settings'], ...$settings], 'style' => []]);
    }

    private function token(): array
    {
        return ['_t' => Crypt::encryptString((string) (time() - 30)), 'locale' => 'uz'];
    }

    private function state(Form $form): array
    {
        return json_decode(json_encode(FormSchema::describe($form)), true);
    }

    public function test_block_without_a_form_shows_the_standard_one_and_old_address_still_works(): void
    {
        $this->write($this->user(), ['title' => 'Aloqa', 'slug' => 'aloqa', 'blocks' => [['type' => 'contact_form', 'data' => ['title' => 'Yozing']]]]);
        $this->get('/aloqa')->assertOk()->assertSee('action="/forms/contact/submit"', false)->assertSee('name="message"', false)->assertSee('Telefon yoki email yetarli.');

        $this->postJson('/forms/contact', [...$this->token(), 'name' => 'Ali', 'phone' => '+998901234567', 'message' => 'Eski tema'])->assertOk();
        $this->postJson('/forms/contact/submit', [...$this->token(), 'name' => 'Vali', 'email' => 'v@example.com', 'message' => 'Yangi'])->assertOk()->assertJson(['ok' => true]);
        $this->assertSame(['Eski tema', 'Yangi'], FormSubmission::orderBy('id')->pluck('message')->all());
        $this->postJson('/forms/contact/submit', [...$this->token(), 'name' => 'Vali', 'message' => 'Aloqasiz'])->assertStatus(422)->assertJsonPath('errors.phone.0', 'Email yoki telefon raqamini yozing.');
    }

    public function test_every_step_is_checked_on_the_server_and_the_answers_are_kept_with_their_labels(): void
    {
        Mail::fake();
        $form = $this->project();
        $step = fn (int $n, array $data) => $this->postJson('/forms/loyiha/step', ['step' => $n, 'locale' => 'ru', ...$data]);
        $step(0, [])->assertStatus(422)->assertJsonPath('errors.service.0', 'Выберите вариант.')->assertJsonMissingPath('errors.name');
        $step(0, ['service' => 'o9'])->assertStatus(422);
        $step(0, ['service' => 'o1'])->assertOk();
        $step(1, ['start' => '31.12.2027'])->assertStatus(422)->assertJsonPath('errors.start.0', 'Неверная дата.');
        $this->assertSame(0, FormSubmission::count());

        // Oxirgi yuborishda oldingi bosqich ham qayta tekshiriladi
        $last = [...$this->token(), 'name' => 'Ali', 'phone' => '+998901234567', 'consent' => '1'];
        $this->postJson('/forms/loyiha/submit', $last)->assertStatus(422)->assertJson(['step' => 0]);
        $this->postJson('/forms/loyiha/submit', [...$last, 'service' => 'o2', 'budget' => '5000', 'extra' => 'x'])->assertOk();

        $saved = FormSubmission::sole();
        $this->assertSame([$form->id, 'Ali', '+998901234567', 'Byudjet: 5000'], [$saved->form_id, $saved->name, $saved->phone, explode(', ', $saved->message)[1]]);
        $this->assertSame(['Qaysi xizmat kerak?' => 'Mavjudini yaxshilash', 'Byudjet' => '5000'], array_slice(array_column($saved->extra(), 'value', 'label'), 0, 2));

        $form->delete();
        $this->assertNull($saved->fresh()->form_id);
        $this->assertCount(2 + 3, $saved->fresh()->data);
    }

    public function test_bots_and_wrong_types_do_not_get_through(): void
    {
        $this->project();
        $good = ['service' => 'o1', 'name' => 'Ali', 'phone' => '+998901234567', 'consent' => '1', 'locale' => 'uz'];
        $this->postJson('/forms/loyiha/submit', $good)->assertOk();
        $this->postJson('/forms/loyiha/submit', [...$good, '_t' => ['x']])->assertOk();
        $this->postJson('/forms/loyiha/submit', [...$good, ...$this->token(), 'website' => 'spam'])->assertOk();
        $this->assertSame(0, FormSubmission::count());
        $this->postJson('/forms/loyiha/submit', [...$good, ...$this->token(), 'name' => ['a' => 'b'], 'phone' => ['1']])->assertStatus(422)->assertJsonStructure(['errors' => ['name', 'phone']]);
        $this->postJson('/forms/yoq/submit', $good)->assertNotFound();
    }

    public function test_form_works_without_javascript_and_can_open_a_page_after_sending(): void
    {
        $this->project(['redirect' => ['uz' => '/rahmat']]);
        $good = [...$this->token(), 'service' => 'o1', 'name' => 'Ali', 'phone' => '+998901234567', 'consent' => '1'];
        $this->post('/forms/loyiha/submit', $good)->assertRedirect('/rahmat');
        $this->post('/forms/loyiha/submit', [...$good, 'name' => ''])->assertStatus(422)->assertSee('Ismingiz: Bu maydonni to\'ldiring.');
        $this->postJson('/forms/loyiha/submit', $good)->assertJson(['redirect' => '/rahmat']);
    }

    public function test_numbers_and_multiple_choice_are_checked(): void
    {
        $field = fn (string $type, array $with) => [...FormSchema::blank($type, $type), ...$with];
        Form::create(['key' => 'son', 'name' => 'Son', 'settings' => [], 'style' => [], 'steps' => [['title' => [], 'fields' => [$field('number', ['min' => 1, 'max' => 10]), $field('checks', ['required' => true])]]]]);
        $send = fn (array $data) => $this->postJson('/forms/son/submit', [...$this->token(), ...$data]);
        $send(['number' => '11', 'checks' => ['o1']])->assertStatus(422)->assertJsonPath('errors.number.0', 'Eng katta qiymat: 10.');
        $send(['number' => '5'])->assertStatus(422)->assertJsonStructure(['errors' => ['checks']]);
        $send(['number' => '5', 'checks' => ['o1', 'o7']])->assertStatus(422)->assertJsonPath('errors.checks.0', 'Ro\'yxatdan tanlang.');
        $send(['number' => '5', 'checks' => ['o1', 'o2']])->assertOk();
        $this->assertSame('Birinchi, Ikkinchi', FormSubmission::sole()->data[1]['value']);
    }

    public function test_builder_saves_what_it_shows_and_cleans_bad_input(): void
    {
        $form = $this->project();
        $page = Livewire::actingAs($this->user())->test(EditForm::class, ['record' => $form->id])->assertOk();
        $before = $form->fresh()->steps;
        $page->call('save', $this->state($form));
        $this->assertEquals($before, $form->fresh()->steps);

        $state = $this->state($form);
        $state['steps'][0]['fields'] = [
            ['type' => 'email', 'key' => 'website', 'label' => ['uz' => 'Pochta', 'xx' => 'yo\'q'], 'span' => 7], ['type' => 'hack', 'key' => 'a'], ['type' => 'text', 'key' => 'name', 'label' => ['uz' => 'Takror'], 'span' => '6'],
        ];
        $page->call('save', $state)->assertNotified('Saqlandi');
        $steps = $form->fresh()->steps;
        $this->assertSame([['email_1', 12, ['uz' => 'Pochta']], ['name', 6, ['uz' => 'Takror']]], array_map(fn ($f) => [$f['key'], $f['span'], $f['label']], $steps[0]['fields']));
        $keys = array_column($form->fresh()->fields(), 'key');
        $this->assertSame($keys, array_unique($keys));

        $bad = $this->state($form->fresh());
        $bad['steps'][0]['fields'][0]['label'] = [];
        $bad['steps'][1]['fields'] = [];
        $bad['settings'] = ['recipients' => 'a@b.uz, xato', 'redirect' => ['uz' => 'javascript:alert(1)']];
        [, $errors] = FormSchema::clean($bad);
        $this->assertSame(['email_1', 'step-1', 'recipients', 'redirect'], array_keys($errors));
        $page->call('save', $bad)->assertNotified('Saqlanmadi');
        $this->assertEquals($steps, $form->fresh()->steps);
    }

    public function test_form_recipients_get_the_mail_and_only_request_managers_can_change_them(): void
    {
        config(['mail.default' => 'array']);
        $form = $this->project(['recipients' => 'bir@example.com, ikki@example.com']);
        $this->postJson('/forms/loyiha/submit', [...$this->token(), 'service' => 'o3', 'name' => 'Ali', 'phone' => '+998901234567', 'consent' => '1'])->assertOk();
        $mail = app('mailer')->getSymfonyTransport()->messages()->first()->getOriginalMessage();
        $this->assertSame(['bir@example.com', 'ikki@example.com'], array_map(fn ($a) => $a->getAddress(), $mail->getTo()));
        $this->assertStringContainsString('Qaysi xizmat kerak?: Maslahat', $mail->getTextBody());

        Settings::put(['access.roles' => ['formachi' => ['name' => 'Formachi', 'abilities' => ['forms.manage'], 'locales' => []]]]);
        $state = $this->state($form);
        $state['settings']['recipients'] = 'begona@example.com';
        Livewire::actingAs($this->user('formachi'))->test(EditForm::class, ['record' => $form->id])->assertDontSee('bir@example.com')->call('save', $state);
        $this->assertSame('bir@example.com, ikki@example.com', $form->fresh()->settings['recipients']);
    }

    public function test_panel_access_create_copy_and_delete(): void
    {
        $this->actingAs($this->user('author'))->get('/admin/forms')->assertForbidden();
        $form = Form::pick(null);
        $this->get('/preview/form/'.$form->id.'/uz')->assertForbidden();
        $this->flushSession();
        $this->actingAs($this->user('editor'))->get('/admin/forms')->assertOk()->assertSee('Aloqa formasi');
        $this->get('/preview/form/'.$form->id.'/ru')->assertOk()->assertSee('Отправить')->assertSee('data-preview', false);

        Livewire::test(ManageForms::class)->callAction('create', ['name' => 'Qo\'ng\'iroq', 'template' => 'callback'])->assertHasNoFormErrors()->assertRedirect();
        $new = Form::latest('id')->first();
        $this->assertSame(['qongiroq', 2], [$new->key, count($new->fields())]);
        Livewire::test(ManageForms::class)->callTableAction('copy', $new)->assertTableActionHidden('delete', $form)->callTableAction('delete', $new);
        $this->assertSame(['contact', 'qongiroq-2'], Form::orderBy('id')->pluck('key')->all());
        $this->assertFalse(FormResource::canDelete($form));
    }

    public function test_requests_can_be_read_and_exported_with_their_own_fields(): void
    {
        $this->project();
        $this->postJson('/forms/loyiha/submit', [...$this->token(), 'service' => 'o1', 'budget' => '=1+1', 'name' => 'Ali', 'phone' => '+998901234567', 'consent' => '1'])->assertOk();
        $old = FormSubmission::create(['name' => 'Eski', 'phone' => '1', 'message' => 'Eski ariza']);
        $new = FormSubmission::where('name', 'Ali')->sole();
        $page = Livewire::actingAs($this->user())->test(ManageSubmissions::class)->assertCanSeeTableRecords([$old, $new])
            ->filterTable('form_id', $new->form_id)->assertCanNotSeeTableRecords([$old])->assertCanSeeTableRecords([$new])->resetTableFilters();
        $page->mountTableAction('read', $new)->assertSee('Qaysi xizmat kerak?')->assertSee('Yangi loyiha')->unmountTableAction()->mountTableAction('read', $old)->assertSee('Eski ariza')->unmountTableAction();
        $page->selectTableRecords([$old->id, $new->id])->callAction([['name' => 'export', 'context' => ['table' => true, 'bulk' => true]]]);
        $csv = base64_decode(data_get($page->effects, 'download.content'));
        $this->assertStringContainsString('Byudjet', $csv);
        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringContainsString('Eski ariza', $csv);
    }

    public function test_style_colours_stay_readable_and_cannot_inject_css(): void
    {
        $site = new Site('uz');
        foreach (['#ffffff', '#081d54', '#808080', '#ffee00', '#c0392b'] as $background) {
            foreach (['#ffffff', '#000000', '#777777', '#ff0000'] as $colour) {
                $v = FormStyle::variables(['background' => $background, 'text' => $colour, 'field' => $colour, 'border' => $colour, 'accent' => $colour], $site);
                foreach ([['text', 'bg', 4.5], ['muted', 'bg', 4.5], ['bad', 'bg', 4.5], ['ok', 'bg', 4.5], ['field-text', 'field', 4.5], ['placeholder', 'field', 4.5], ['on-accent', 'accent', 4.5], ['border', 'bg', 3], ['accent', 'bg', 3]] as [$a, $b, $min]) {
                    $this->assertGreaterThanOrEqual($min, FormStyle::contrast($v[$a], $v[$b]), "{$background} {$colour} {$a}");
                }
            }
        }
        $this->assertSame([], FormStyle::variables(['text' => '#eeeeee', 'accent' => 'red;}body{display:none'], $site));
        $this->assertSame(['text'], array_keys(FormStyle::corrections(['background' => '#ffffff', 'text' => '#dddddd'], $site)));

        $form = $this->project();
        $state = $this->state($form);
        $state['style'] = ['background' => '#081d54', 'fields' => 'x" onload="'];
        $state['steps'][0]['fields'][0]['label']['uz'] = '<script>alert(1)</script>';
        $html = Livewire::actingAs($this->user())->test(EditForm::class, ['record' => $form->id])->call('preview', $state, 'uz')->effects['returns'][0]['html'];
        $this->assertStringContainsString('--cf-bg:#081d54', $html);
        $this->assertStringContainsString('cf-outline', $html);
        $this->assertStringNotContainsString('<script>alert', $html);
    }

    public function test_headless_site_reads_a_form_and_sends_answers(): void
    {
        $form = $this->project();
        ApiKey::create(['name' => 'Next', 'prefix' => 'x', 'hash' => hash('sha256', 'kalit'), 'rate_limit' => 100]);
        $this->getJson('/api/v1/forms/loyiha')->assertUnauthorized();
        $this->withToken('kalit')->getJson('/api/v1/forms/loyiha?locale=ru')->assertOk()->assertJsonPath('data.steps.0.title', 'Проект')->assertJsonPath('data.steps.0.fields.0.options.1.label', 'Доработка существующего')->assertJsonMissingPath('data.recipients');
        $this->getJson('/api/v1/forms')->assertOk()->assertJsonCount(2, 'data');
        $this->postJson('/api/v1/forms/loyiha', ['step' => 1, 'values' => []])->assertOk();
        $this->postJson('/api/v1/forms/loyiha', ['values' => ['service' => 'o1']])->assertStatus(422)->assertJson(['step' => 2]);
        $good = ['service' => 'o1', 'name' => 'Ali', 'email' => 'a@example.com', 'consent' => true];
        $this->postJson('/api/v1/forms/loyiha', ['values' => [...$good, 'website' => 'x']])->assertOk();
        $this->postJson('/api/v1/forms/loyiha', ['locale' => 'ru', 'page' => 'https://sayt.uz/ru', 'values' => $good])->assertOk();
        $this->assertSame('https://sayt.uz/ru', FormSubmission::sole()->page_url);

        $this->write($this->user(), ['slug' => 'loyiha', 'blocks' => [['type' => 'contact_form', 'data' => ['form_id' => $form->id]]]]);
        $this->getJson('/api/v1/entries/page/loyiha')->assertOk()->assertJsonPath('data.blocks.0.data.form.key', 'loyiha');
    }
}
