<?php

namespace Tests\Feature;

use App\Cms\Forms\Captcha;
use App\Cms\Forms\FormFiles;
use App\Cms\Forms\FormSchema;
use App\Cms\Panel\Failures;
use App\Cms\Settings;
use App\Filament\Pages\Security;
use App\Models\ApiKey;
use App\Models\Form;
use App\Models\FormSubmission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class FormFileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function resume(array $file = []): Form
    {
        $data = FormSchema::template('resume');
        $data['steps'][0]['fields'][3] = [...$data['steps'][0]['fields'][3], ...$file];

        return Form::create(['key' => 'rezyume', 'name' => 'Rezyume', ...$data, 'style' => []]);
    }

    private function answers(array $more = []): array
    {
        return ['_t' => Crypt::encryptString((string) (time() - 30)), 'locale' => 'uz', 'name' => 'Ali', 'phone' => '+998901234567', 'consent' => '1', ...$more];
    }

    /** Haqiqiy fayl: soxta faylning turi ichidan emas, nomidan olinadi. */
    private function file(string $name, string $content): UploadedFile
    {
        file_put_contents($path = tempnam($this->tmp, 'f'), $content);

        return new UploadedFile($path, $name, null, null, true);
    }

    private function pdf(string $name = 'Ali Valiyev <cv>.PDF'): UploadedFile
    {
        return $this->file($name, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");
    }

    private function send(array $more): mixed
    {
        return $this->post('/forms/rezyume/submit', $this->answers($more), ['Accept' => 'application/json']);
    }

    public function test_file_is_kept_privately_and_only_staff_downloads_it(): void
    {
        $this->resume();
        $this->send([])->assertStatus(422)->assertJsonPath('errors.resume.0', 'Faylni tanlang.');
        $this->send(['resume' => [$this->pdf()]])->assertOk();

        $s = FormSubmission::sole();
        [$file] = FormFiles::of($s);
        $this->assertSame('Ali Valiyev cv.pdf', $file['name']);
        $this->assertMatchesRegularExpression('~^forms/\d{4}-\d\d/\w{40}$~', $file['path']);
        Storage::disk('local')->assertExists($file['path']);

        $url = route('submission.file', ['submission' => $s, 'index' => 0], false);
        $this->get($url)->assertRedirect('/admin/login');
        $this->actingAs($this->user('author'))->get($url)->assertForbidden();
        $this->actingAs($this->user());
        $this->get($url)->assertOk()->assertDownload($file['name'])->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('submission.file', ['submission' => $s, 'index' => 5], false))->assertNotFound();
        $this->view('filament.submission', ['s' => $s])->assertSee($url, false)->assertSee('1 KB');

        $s->delete();
        Storage::disk('local')->assertMissing($file['path']);
    }

    public function test_wrong_files_are_refused_and_nothing_is_stored(): void
    {
        $this->resume(['size' => 1, 'count' => 2, 'accept' => ['document', 'image']]);
        $bad = fn (mixed $files) => $this->send(['resume' => $files])->assertStatus(422)->json('errors.resume.0');

        $this->assertStringContainsString('Bu turdagi fayl olinmaydi', $bad([$this->file('virus.php', '<?php echo 1;')]));
        $this->assertStringContainsString('Bu turdagi fayl olinmaydi', $bad([$this->file('rezyume.pdf', '<!doctype html><html><script>alert(1)</script></html>')]));
        $this->assertStringContainsString('Bu turdagi fayl olinmaydi', $bad([$this->file('rasm.jpg', '<?php echo 1;')]));
        $this->assertSame('Fayl 1 MB dan oshmasin.', $bad([UploadedFile::fake()->create('katta.pdf', 1500, 'application/pdf')]));
        $this->assertSame('Ko\'pi bilan 2 ta fayl.', $bad([$this->pdf(), $this->pdf(), $this->pdf()]));
        $this->assertNotEmpty($bad('matn'));
        // Server fayl chegarasidan o'tgan yuklash
        $this->assertSame('Fayl 1 MB dan oshmasin.', $bad([new UploadedFile($this->pdf()->getPathname(), 'a.pdf', 'application/pdf', UPLOAD_ERR_INI_SIZE, true)]));
        $this->assertSame([0, []], [FormSubmission::count(), Storage::disk('local')->allFiles()]);

        // Bosqich tekshiruvida fayl so'ralmaydi
        $this->postJson('/forms/rezyume/step', $this->answers(['step' => 0]))->assertOk();
        // Robot yuborgani saqlanmaydi
        $this->send(['resume' => [$this->pdf()], 'website' => 'x'])->assertOk();
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_file_goes_with_the_letter_and_through_the_api(): void
    {
        config(['mail.default' => 'array']);
        $this->resume(['count' => 2]);
        Settings::put(['contact.recipient' => 'men@example.com']);
        [, $key] = ApiKey::issue('t');
        $this->getJson('/api/v1/forms/rezyume', ['X-Api-Key' => $key])->assertOk()->assertJsonPath('data.steps.0.fields.3.count', 2)->assertJsonPath('data.steps.0.fields.3.accept.0', 'pdf');
        $this->post('/api/v1/forms/rezyume', ['values' => ['name' => 'Ali', 'phone' => '+998901234567', 'consent' => '1', 'resume' => $this->pdf('cv.pdf')]], ['X-Api-Key' => $key, 'Accept' => 'application/json'])->assertOk();

        $letter = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('cv.pdf', $letter->getAttachments()[0]->getFilename());
        $this->assertStringContainsString('Rezyume: cv.pdf (1 KB)', $letter->getTextBody());
    }

    public function test_page_shows_the_file_input_with_its_limits(): void
    {
        $form = $this->resume(['size' => 1]);
        $this->write($this->user(), ['title' => 'Ish', 'slug' => 'ish', 'blocks' => [['type' => 'contact_form', 'data' => ['title' => 'Ariza', 'form_id' => $form->id]]]]);
        $this->get('/ish')->assertOk()->assertSee('enctype="multipart/form-data"', false)->assertSee('name="resume[]"', false)->assertSee('accept=".pdf,.doc', false)
            ->assertSee('data-size="1048576"', false)->assertSee('PDF, DOCX, XLSX, PPTX, 1 MB gacha')->assertDontSee('cf-captcha');

        [$clean, $errors] = FormSchema::clean(json_decode(json_encode(FormSchema::describe($this->resumeWith(['accept' => ['exe'], 'size' => 999, 'count' => 99]))), true));
        $this->assertSame([[], ['document'], 10, 5], [$errors, ...array_values(array_intersect_key($clean['steps'][0]['fields'][3], array_flip(['accept', 'size', 'count'])))]);
    }

    private function resumeWith(array $file): Form
    {
        return tap(Form::firstWhere('key', 'rezyume'), function (Form $form) use ($file) {
            $steps = $form->steps;
            $steps[0]['fields'][3] = [...$steps[0]['fields'][3], ...$file];
            $form->steps = $steps;
        });
    }

    public function test_captcha_is_checked_with_the_service_but_never_loses_an_answer(): void
    {
        Settings::put(['captcha.provider' => 'turnstile', 'captcha.key' => 'sayt-kaliti', 'captcha.secret' => Crypt::encryptString('maxfiy')]);
        $answers = fn (array $more = []) => ['_t' => Crypt::encryptString((string) (time() - 30)), 'name' => 'Ali', 'phone' => '+998901234567', 'message' => 'Salom', ...$more];
        $this->write($this->user(), ['title' => 'Aloqa', 'slug' => 'aloqa', 'blocks' => [['type' => 'contact_form', 'data' => []]]]);
        $this->get('/aloqa')->assertSee('data-key="sayt-kaliti"', false)->assertDontSee('maxfiy');

        $reply = ['success' => true];
        Http::fake(['challenges.cloudflare.com/*' => function () use (&$reply) {
            return $reply === null ? Http::response('', 503) : Http::response($reply);
        }]);
        foreach (['/forms/contact/submit', '/forms/contact'] as $url) {
            $this->postJson($url, $answers())->assertStatus(422)->assertJsonPath('message', 'Robot emasligingizni tasdiqlang.');
        }
        Http::assertNothingSent();
        $this->postJson('/forms/contact/submit', $answers(['cf-turnstile-response' => 'belgi']))->assertOk();
        Http::assertSent(fn ($r) => $r['secret'] === 'maxfiy' && $r['response'] === 'belgi');
        $this->assertSame(1, FormSubmission::count());

        $reply = ['success' => false, 'error-codes' => ['timeout-or-duplicate']];
        $this->postJson('/forms/contact/submit', $answers(['cf-turnstile-response' => 'eski']))->assertStatus(422);
        $this->assertNull(Failures::last(Failures::CAPTCHA));

        // Xizmat ishlamasa yoki kalit eskirsa, ariza o'tadi va panelda ogohlantirish chiqadi
        foreach ([null, ['success' => false, 'error-codes' => ['invalid-input-secret']]] as $reply) {
            $this->postJson('/forms/contact/submit', $answers(['cf-turnstile-response' => 'x']))->assertOk();
            $this->assertNotNull(Failures::last(Failures::CAPTCHA));
        }
        $this->assertSame(3, FormSubmission::count());
    }

    public function test_captcha_keys_are_saved_encrypted_and_checked(): void
    {
        $this->actingAs($this->user());
        Http::fake(['www.google.com/*' => Http::sequence([Http::response(['success' => false, 'error-codes' => ['invalid-input-secret']]), Http::response(['success' => false, 'error-codes' => ['invalid-input-response']])])]);
        $page = Livewire::test(Security::class)->set('data.provider', 'recaptcha')->set('data.key', 'ochiq')->call('save')->assertHasFormErrors(['secret']);
        $page->set('data.secret', 'notogri')->call('save')->assertHasFormErrors(['secret']);
        $page->set('data.secret', 'togri')->call('save')->assertHasNoFormErrors()->assertSet('data.secret', '');
        $this->assertSame(['provider' => 'recaptcha', 'key' => 'ochiq', 'secret' => 'togri'], Captcha::config());
        $this->assertNotSame('togri', Settings::get('captcha.secret'));

        // Bo'sh qoldirilsa, kalit o'zgarmaydi, o'chirilsa captcha so'ralmaydi
        $page->set('data.key', 'yangi')->call('save')->assertHasNoFormErrors();
        $this->assertSame('togri', Captcha::config()['secret']);
        $page->set('data.provider', null)->call('save')->assertHasNoFormErrors();
        $this->assertNull(Captcha::config());
    }
}
