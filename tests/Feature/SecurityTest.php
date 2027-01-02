<?php

namespace Tests\Feature;

use App\Cms\Settings;
use App\Filament\Pages\MyProfile;
use App\Filament\Pages\Security;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\AuditLog;
use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\Pages\Login;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    private function withCode(User $user): AppAuthentication
    {
        $app = AppAuthentication::make()->recoverable();
        $app->saveSecret($user, $app->generateSecret());
        $app->saveRecoveryCodes($user, ['zaxira-kod-1', 'zaxira-kod-2']);

        return $app;
    }

    public function test_login_asks_for_the_code_or_a_recovery_code(): void
    {
        $user = $this->user();
        $user->update(['password' => 'parol-parol-123']);
        $app = $this->withCode($user);
        $this->assertStringNotContainsString($user->getAppAuthenticationSecret(), DB::table('users')->where('id', $user->id)->value('app_authentication_secret'));
        $this->assertArrayNotHasKey('app_authentication_secret', $user->fresh()->toArray());

        $login = fn () => Livewire::test(Login::class)->set('data.email', $user->email)->set('data.password', 'parol-parol-123')->call('authenticate');
        $page = $login()->assertSee('Kodni kiriting');
        $this->assertGuest();
        $page->set('data.multiFactor.app.code', '000000')->call('authenticate');
        $this->assertGuest();
        $page->set('data.multiFactor.app.code', $app->getCurrentCode($user))->call('authenticate');
        $this->assertAuthenticatedAs($user);

        auth()->logout();
        $login()->set('data.multiFactor.app.useRecoveryCode', true)->set('data.multiFactor.app.recoveryCode', 'zaxira-kod-1')->call('authenticate');
        $this->assertAuthenticatedAs($user);
        $this->assertCount(1, $user->fresh()->getAppAuthenticationRecoveryCodes());
    }

    public function test_required_code_blocks_the_panel_until_it_is_set_up(): void
    {
        $this->actingAs($user = $this->user());
        $this->get('/admin')->assertOk();
        Livewire::test(Security::class)->set('data.two_factor', true)->call('save')->assertHasNoFormErrors();
        $this->assertTrue(Settings::get('security.two_factor'));

        $setup = filament()->getSetUpRequiredMultiFactorAuthenticationUrl();
        $this->get('/admin')->assertRedirect($setup);
        $this->get('/admin/profile')->assertRedirect($setup);
        $this->get($setup)->assertOk()->assertSee('Ikki bosqichli kirishni yoqing');
        $this->withCode($user);
        $this->get('/admin')->assertOk();
    }

    public function test_code_is_set_up_with_a_qr_in_the_profile(): void
    {
        $user = $this->user();
        $this->actingAs($user);
        $this->assertStringStartsWith('data:image/', AppAuthentication::make()->generateQrCodeDataUri('ABCDEFGHIJKLMNOP'));
        Livewire::test(MyProfile::class)->assertOk()->assertSee('Kod beradigan ilova')->assertSee('Ikki bosqichli kirish');
    }

    public function test_administrator_resets_the_code_but_not_of_a_stronger_user(): void
    {
        $boss = $this->user();
        $admin = $this->user('admin');
        $author = $this->user('author');
        foreach ([$boss, $admin, $author] as $user) {
            $this->withCode($user);
        }
        $this->actingAs($admin);
        Livewire::test(ManageUsers::class)->assertTableActionHidden('resetTwoFactor', $boss)->assertTableActionHidden('resetTwoFactor', $admin)
            ->callTableAction('resetTwoFactor', $author);

        $this->assertFalse($author->fresh()->hasTwoFactor());
        $this->assertTrue($boss->fresh()->hasTwoFactor());
        $log = AuditLog::latest('id')->first();
        $this->assertSame(['user.twofactor_off', $author->email], [$log->action, $log->subject]);
    }
}
