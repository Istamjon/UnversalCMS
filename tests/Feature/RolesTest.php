<?php

namespace Tests\Feature;

use App\Cms\Access\Roles;
use App\Cms\Content\EntryService;
use App\Cms\Settings;
use App\Filament\Pages\EditRole;
use App\Filament\Pages\Roles as RolesPage;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Resources\Users\UserResource;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class RolesTest extends TestCase
{
    private function role(array $abilities, array $locales = [], string $name = 'Sinov roli'): string
    {
        return Roles::save($this->user(), null, compact('name', 'abilities', 'locales'));
    }

    public function test_builtin_roles_keep_their_rights_and_unknown_role_has_none(): void
    {
        $this->assertTrue($this->user('editor')->allows('content.publish'));
        $this->assertFalse($this->user('author')->allows('content.publish'));
        $this->assertFalse($this->user('admin')->allows('system.manage'));
        $this->assertSame([], $this->user('yoq')->abilities());
        $this->assertFalse($this->user('yoq')->canUseLocale('uz') && $this->user('yoq')->allows('content.view'));
    }

    public function test_role_is_created_in_the_panel_and_limits_sections_and_languages(): void
    {
        $this->actingAs($this->user());
        Livewire::test(EditRole::class, ['role' => 'new'])
            ->fillForm(['name' => 'Post yozuvchi', 'abilities' => ['content.edit:post', 'content.publish:post'], 'locales' => ['ru']])->call('save')->assertHasNoFormErrors();
        $slug = collect(Roles::all())->firstWhere('name', 'Post yozuvchi')['slug'];
        $user = $this->user($slug);

        $this->assertContains('content.view:post', $user->abilities());
        $this->actingAs($user)->get('/admin/posts')->assertOk();
        $this->actingAs($user)->get('/admin/posts/create')->assertOk();
        foreach (['pages', 'pages/create', 'roles', 'roles/new', 'users', 'settings', 'submissions'] as $url) {
            $this->actingAs($user)->get('/admin/'.$url)->assertForbidden();
        }
        $this->write($user, [], null, 'ru', 'post');
        foreach ([['uz', 'post'], ['ru', 'page']] as [$locale, $type]) {
            try {
                $this->write($user, [], null, $locale, $type);
                $this->fail("{$locale} {$type}");
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_own_and_seo_together_do_not_open_other_peoples_text(): void
    {
        $post = $this->write($this->user(), ['title' => 'Birovniki'], null, 'uz', 'post');
        $user = $this->user($this->role(['content.own:post', 'content.publish:post', 'seo.edit:post']));
        $this->write($user, ['title' => 'Buzildi', 'seo' => ['title' => 'Yangi']], $post->entry, 'uz', 'post');
        $this->assertSame('Birovniki', $post->fresh()->title);
        $this->assertSame('Yangi', $post->fresh()->seo['title']);
        $this->expectException(AuthorizationException::class);
        app(EntryService::class)->restore($user, $post->revisions()->firstOrFail());
    }

    public function test_nobody_gives_more_than_they_have(): void
    {
        $manager = $this->user($own = $this->role(['users.manage', 'content.edit:post'], ['ru'], 'Menejer'));
        $weak = $this->role(['content.own:post'], ['ru'], 'Kichik');
        foreach ([
            [null, ['system.manage'], ['ru']], [null, ['content.edit:page'], ['ru']], [null, ['content.own:post'], []], [null, ['content.own:post'], ['uz']],
            ['super_admin', ['content.view'], ['ru']], ['admin', ['content.view'], ['ru']], [$own, ['users.manage'], ['ru']],
        ] as [$slug, $abilities, $locales]) {
            try {
                Roles::save($manager, $slug, ['name' => 'X', 'abilities' => $abilities, 'locales' => $locales]);
                $this->fail(json_encode([$slug, $abilities, $locales]));
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }
        Roles::save($manager, $weak, ['name' => 'Kichik', 'abilities' => ['content.edit:post'], 'locales' => ['ru']]);

        $this->assertFalse($manager->can('update', $this->user('admin')));
        $this->assertFalse($manager->can('delete', $this->user()));
        $this->actingAs($manager);
        $this->assertSame(['menejer', 'kichik'], array_map(fn ($s) => preg_replace('/-\w{4}$/', '', $s), array_keys(UserResource::roles())));
        $form = ['name' => 'Y', 'email' => 'y@example.com', 'password' => 'Parol-12345', 'is_active' => true];
        Livewire::test(ManageUsers::class)->callAction('create', [...$form, 'role' => 'admin'])->assertHasActionErrors(['role']);
        Livewire::test(ManageUsers::class)->callAction('create', [...$form, 'role' => $weak])->assertHasNoActionErrors();
    }

    public function test_user_limited_by_language_cannot_create_unlimited_one(): void
    {
        $manager = $this->user($this->role(['users.manage', 'content.own'], [], 'Menejer'), ['locales' => ['ru']]);
        $role = $this->role(['content.own'], [], 'Yozuvchi');
        $this->actingAs($manager);
        $form = ['name' => 'Y', 'email' => 'y@example.com', 'password' => 'Parol-12345', 'is_active' => true, 'role' => $role];
        Livewire::test(ManageUsers::class)->callAction('create', [...$form, 'locales' => []])->assertHasActionErrors(['locales']);
        Livewire::test(ManageUsers::class)->callAction('create', [...$form, 'locales' => ['uz']])->assertHasActionErrors(['locales']);
        Livewire::test(ManageUsers::class)->callAction('create', [...$form, 'locales' => ['ru']])->assertHasNoActionErrors();
    }

    public function test_last_super_admin_cannot_be_lost(): void
    {
        $super = $this->user();
        foreach ([['role' => 'editor'], ['is_active' => false]] as $change) {
            try {
                $super->fresh()->update($change);
                $this->fail();
            } catch (ValidationException) {
                $this->assertTrue($super->fresh()->isSuperAdmin());
            }
        }
        $this->user();
        $super->fresh()->update(['role' => 'editor']);
        $this->assertSame('editor', $super->fresh()->role);
    }

    public function test_changed_role_resets_and_used_role_stays(): void
    {
        $super = $this->user();
        $this->actingAs($super);
        Roles::save($super, 'author', ['name' => 'Yozuvchi', 'abilities' => ['content.view:post']]);
        $this->assertFalse($this->user('author')->allows('content.own'));
        Livewire::test(RolesPage::class)->assertSee('Yozuvchi')->callAction('remove', arguments: ['role' => 'author']);
        $this->assertTrue($this->user('author')->allows('content.own'));

        $slug = $this->role(['content.view'], [], 'Kuzatuvchi');
        $member = $this->user($slug);
        Livewire::test(RolesPage::class)->callAction('remove', arguments: ['role' => $slug]);
        $this->assertNotNull(Roles::find($slug));
        $member->delete();
        Livewire::test(RolesPage::class)->callAction('remove', arguments: ['role' => $slug]);
        $this->assertNull(Roles::find($slug));
        $this->assertSame([], (array) Settings::get(Roles::KEY));
    }

    public function test_every_role_page_opens(): void
    {
        $this->actingAs($this->user());
        foreach (array_keys(Roles::all()) as $slug) {
            $this->get('/admin/roles/'.$slug)->assertOk();
        }
        $this->get('/admin/roles/new?from=editor')->assertOk();
        $this->get('/admin/roles/yoq')->assertNotFound();
        $this->get('/admin/users')->assertOk();
    }
}
