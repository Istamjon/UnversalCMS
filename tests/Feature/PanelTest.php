<?php

namespace Tests\Feature;

use App\Cms\Media\MediaUsage;
use App\Cms\Settings;
use App\Filament\Pages\MyProfile;
use App\Filament\Pages\SiteSettings;
use App\Filament\Resources\Media\Pages\ManageMedia;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Submissions\Pages\ManageSubmissions;
use App\Models\FormSubmission;
use App\Models\Media;
use App\Providers\AppServiceProvider;
use Filament\Actions\Testing\TestAction;
use Filament\Auth\Notifications\ResetPassword;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PanelTest extends TestCase
{
    private function media(string $name = 'a.jpg', string $mime = 'image/jpeg'): Media
    {
        return Media::create(['name' => $name, 'path' => '2027/01/'.$name, 'mime' => $mime, 'size' => 10]);
    }

    public function test_profile_checks_and_saves_password(): void
    {
        $user = $this->user();
        $user->update(['password' => 'eski-parol-123']);
        $this->actingAs($user);
        $page = Livewire::test(MyProfile::class)->assertOk()->assertSee('Shaxsiy ma');

        $page->set('data.password', 'qisqa')->set('data.passwordConfirmation', 'boshqa')->set('data.currentPassword', 'xato')->call('save')
            ->assertHasFormErrors(['password', 'passwordConfirmation', 'currentPassword']);
        $page->set('data.password', 'yangi-parol-123')->set('data.passwordConfirmation', 'yangi-parol-123')->set('data.currentPassword', 'eski-parol-123')
            ->set('data.name', 'Yangi ism')->call('save')->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('yangi-parol-123', $user->fresh()->password));
        $this->assertSame('Yangi ism', $user->fresh()->name);
    }

    public function test_image_is_picked_from_the_library_and_detached(): void
    {
        $user = $this->user();
        $this->actingAs($user);
        [$first, $second] = [$this->media('a.jpg'), $this->media('b.jpg')];
        $t = $this->write($user, ['blocks' => [['type' => 'gallery', 'data' => ['media_ids' => [$first->id, $second->id]]]]]);
        $page = Livewire::withQueryParams(['lang' => 'uz'])->test(EditPage::class, ['record' => $t->entry_id]);

        $page->callAction(TestAction::make('select')->schemaComponent('media_id'), ['selection' => (string) $second->id])->assertHasNoActionErrors();
        $this->assertEquals($second->id, $page->get('data.media_id'));

        // Galereya blokining oynasi: rasm olib tashlanadi, qolgani blokka qaytadi.
        $config = $page->get('data.blocks')['content'][1]['attrs']['config'];
        $page->mountAction(TestAction::make('customBlock')->schemaComponent('blocks')->arguments(['id' => 'gallery', 'mode' => 'edit', 'at' => 2, 'config' => $config]));
        $page->call('mountAction', 'detach', ['id' => $first->id], ['schemaComponent' => 'mountedActionSchema0.media_ids']);
        $this->assertEquals([$second->id], array_values($page->get('mountedActions.0.data.media_ids')));
        $page->callMountedAction()->assertHasNoActionErrors();
        $attrs = collect($page->effects['dispatches'])->firstWhere('name', 'run-rich-editor-commands')['params']['commands'][1]['arguments'][1];
        $page->set('data.blocks.content.1.attrs', $attrs)->call('save')->assertHasNoFormErrors();
        $this->assertEquals([$second->id], $t->fresh()->blocks[0]['data']['media_ids']);
    }

    public function test_usage_is_found_in_gallery_text_seo_and_settings(): void
    {
        $user = $this->user();
        [$gallery, $text, $seo, $logo, $free] = array_map(fn ($n) => $this->media($n.'.jpg'), ['gal', 'matn', 'seo', 'logo', 'bosh']);
        $this->write($user, [
            'blocks' => [
                ['type' => 'gallery', 'data' => ['media_ids' => [(string) $gallery->id]]],
                ['type' => 'text', 'data' => ['html' => '<p><img src="/media/'.$text->path.'" alt=""></p>']],
            ],
            'seo' => ['og_media_id' => $seo->id],
        ]);
        Settings::put(['site.logo_id' => $logo->id]);

        $this->assertSame([1, 1, 1, 0, 0], array_map(MediaUsage::entries(...), [$gallery, $text, $seo, $logo, $free]));
        $this->assertTrue(MediaUsage::isUsed($logo));
        $this->assertFalse(MediaUsage::isUsed($free));
        $this->assertStringContainsString('Sayt sozlamalarida', MediaUsage::warning($logo));
    }

    public function test_several_files_are_uploaded_and_deleted_together(): void
    {
        Storage::fake('media');
        $this->actingAs($this->user());
        $page = Livewire::test(ManageMedia::class);
        $page->callAction('upload', ['files' => [UploadedFile::fake()->image('bir.jpg', 40, 30), UploadedFile::fake()->image('ikki.png', 40, 30)]])->assertHasNoActionErrors();
        $this->assertSame(2, Media::count());

        $page->selectTableRecords(Media::pluck('id')->all())->callAction([['name' => 'delete', 'context' => ['table' => true, 'bulk' => true]]]);
        $this->assertSame(0, Media::count());
    }

    public function test_submissions_are_found_by_phone_and_email(): void
    {
        $this->actingAs($this->user());
        $a = FormSubmission::create(['name' => 'Ali', 'phone' => '+998901234567', 'message' => 'x']);
        $b = FormSubmission::create(['name' => 'Vali', 'email' => 'vali@example.com', 'message' => 'y']);

        Livewire::test(ManageSubmissions::class)->searchTable('90123')->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b])
            ->searchTable('vali@')->assertCanSeeTableRecords([$b])->assertCanNotSeeTableRecords([$a]);
    }

    public function test_mail_settings_are_validated_and_switched_off(): void
    {
        $this->actingAs($this->user());
        Livewire::test(SiteSettings::class)->set('data.mail__mailer', 'smtp')->set('data.mail__host', 'smtp.example.com')->set('data.mail__port', 99999)
            ->call('save')->assertHasFormErrors(['mail__port', 'mail__from']);

        config(['mail.default' => 'smtp']);
        Settings::put(['mail.mailer' => 'log']);
        AppServiceProvider::applySettings();
        $this->assertSame('log', config('mail.default'));
        $this->assertStringStartsWith('Foydalanuvchi nomi yoki parol', SiteSettings::mailHint('Failed to authenticate on SMTP server'));
    }

    public function test_password_mail_is_in_uzbek(): void
    {
        app()->setLocale('uz');
        $notification = new ResetPassword('token');
        $notification->url = 'https://example.com/tiklash';
        $mail = $notification->toMail($this->user());

        $this->assertSame('Parolni tiklash', $mail->subject);
        $html = (string) $mail->render();
        foreach (['Hello', 'Regards', 'trouble clicking', 'All rights'] as $english) {
            $this->assertStringNotContainsString($english, $html);
        }
    }
}
