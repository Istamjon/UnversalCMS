<?php

namespace Tests\Feature;

use App\Cms\Forms\FormCss;
use App\Cms\Forms\FormParts;
use App\Cms\Forms\FormSchema;
use App\Filament\Resources\Forms\Pages\EditForm;
use App\Models\ApiKey;
use App\Models\Form;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FormCssTest extends TestCase
{
    private function css(string $css): string
    {
        $result = FormCss::compile($css, 'x');
        $this->assertSame('', $result['error'], $css);

        return $result['css'];
    }

    public function test_every_rule_stays_inside_the_form(): void
    {
        foreach ([
            '.cms-form{padding:1px}' => '#form-x{padding:1px;}',
            'body, .cf-button:hover , * { color : red }' => '#form-x body,#form-x .cf-button:hover,#form-x *{color:red;}',
            '.cms-form-x{top:0}' => '#form-x .cms-form-x{top:0;}',
            ':is(a,b) > i{top:0}' => '#form-x :is(a,b) > i{top:0;}',
            '/* izoh } */.a{top:0;;}' => '#form-x .a{top:0;}',
            '@media (width < 600px){.a{top:0}}' => '@media (width < 600px){#form-x .a{top:0;}}',
            '.a{top:0;&:hover{top:1px}.b{top:2px}:not(&){top:3px}@media print{top:4px}}' => '#form-x .a{top:0;&:hover{top:1px;}& .b{top:2px;}& :not(&){top:3px;}@media print{top:4px;}}',
            '[data-field="a,b}"]{content:"</style><script>"}' => '#form-x [data-field="a,b}"]{content:"\3c /style>\3c script>";}',
            '@keyframes spin{from{top:0}50%,to{top:1px}}.a{animation:spin 1s;--spinner:1}' => '@keyframes form-x-spin{from{top:0;}50%,to{top:1px;}}#form-x .a{animation:form-x-spin 1s;--spinner:1;}',
            '@font-face{font-family:"My Font";src:url(/uploads/a.woff2)}.a{font:16px "My Font"}' => '@font-face{font-family:"form-x-My-Font";src:url("/uploads/a.woff2");}#form-x .a{font:16px "form-x-My-Font";}',
            '.sm\:a{top:0}' => '#form-x .sm\:a{top:0;}',
        ] as $in => $out) {
            $this->assertSame($out, $this->css($in));
        }
    }

    /** @return list<array{string, string}> */
    public static function bad(): array
    {
        return [
            [".a{\ntop:0", '} belgisi yetishmaydi'], ['.a{top:0}}body{top:0}', 'Ortiqcha }'], ["\n\n.a{color:red\nbackground:blue}", '3-qator'], ['.a{top}', 'xossa: qiymat'], ['.a{content:"x}', 'yopilmagan'],
            ['.a{top:0}/* x', 'Izoh'], ['@import url(https://x.uz/a.css);', '@import'], ['@layer a{.a{top:0}}', '@layer'], ['.a{background:url(javascript:alert(1))}', 'url()'], ['.a{background:url("http://x.uz/a.png")}', 'url()'],
            ['.a{background:\75rl(javascript:1)}', '\\'], ['.a{width:calc(1px}', ') belgisi'], ['.a{--x:{top:0}}', 'Selektor'], ['</style><script>alert(1)</script>', 'HTML'], ['.a', '{ belgisi'], ['{top:0}', 'Selektor'],
            [str_repeat(' ', FormCss::MAX + 1), 'uzun'], [str_repeat('.a{', 40), 'ichma-ich'], ["\xff", 'belgi'], ['.a{width:calc(1px;top:0}body{top:0})}', ') belgisi'],
        ];
    }

    #[DataProvider('bad')]
    public function test_unclear_code_is_refused_with_its_line(string $css, string $message): void
    {
        $result = FormCss::compile($css, 'x');
        $this->assertSame('', $result['css']);
        $this->assertStringContainsString($message, $result['error']);
    }

    public function test_code_is_previewed_saved_and_wins_over_the_preset(): void
    {
        $form = Form::pick(null);
        $state = json_decode(json_encode(FormSchema::describe($form)), true);
        $state['style'] = ['background' => '#ffffff', 'text' => '#dddddd', 'css' => '.cms-form{--cf-text:#eee}'];
        $page = Livewire::actingAs($this->user())->test(EditForm::class, ['record' => $form->id])->assertSee('codeEditorFormComponent', false);
        $seen = $page->call('preview', $state, 'uz')->effects['returns'][0];
        $this->assertSame('', $seen['error']);
        // Tuzatilgan rang faqat boshlang'ich qiymat, odamning kodi undan keyin va o'zgarmagan
        $this->assertMatchesRegularExpression('/<style>#form-contact\{--cf-bg:#ffffff;[^}]*\}#form-contact\{--cf-text:#eee;\}<\/style>/', $seen['html']);
        $this->assertStringNotContainsString(' style="', $seen['html']);
        $page->call('save', $state)->assertNotified('Saqlandi');

        $this->write($this->user(), ['slug' => 'aloqa', 'blocks' => [['type' => 'contact_form', 'data' => []]]]);
        $this->get('/aloqa')->assertOk()->assertSee('#form-contact{--cf-text:#eee;}', false);
        ApiKey::create(['name' => 'Next', 'prefix' => 'x', 'hash' => hash('sha256', 'kalit'), 'rate_limit' => 100]);
        $this->withToken('kalit')->getJson('/api/v1/forms/contact')->assertJsonPath('data.style.css', '#form-contact{--cf-text:#eee;}');

        $state['style']['css'] = ".a{top:0}\n}";
        $this->assertStringStartsWith('2-qator', $page->call('preview', $state, 'uz')->effects['returns'][0]['error']);
        $page->call('save', $state)->assertNotified('Saqlanmadi');
        $this->assertSame('.cms-form{--cf-text:#eee}', $form->fresh()->style['css']);
    }

    public function test_each_element_has_its_own_style_and_code_that_stay_inside_it(): void
    {
        $form = Form::pick(null);
        $state = json_decode(json_encode(FormSchema::describe($form)), true);
        $this->assertSame([], $state['style']['parts']);
        $state['style']['css'] = '.cf-button{color:#111}@keyframes pulse{to{opacity:.5}}';
        $state['style']['parts'] = [
            'button' => ['base' => ['color' => '#FFF', 'size' => 999, 'weight' => '700', 'shadow' => 'x', 'background' => 'red;}body{display:none'], 'hover' => ['background' => '#123456'], 'phone' => ['size' => '14'], 'dark' => ['color' => '#eee'], 'css' => "animation: pulse 1s;\n&:active { scale: .9 }"],
            'phone/input' => ['base' => ['hint' => '#777777', 'border' => 2]],
            'yoq/input' => ['base' => ['color' => '#000']], 'phone/button' => ['base' => ['color' => '#000']], 'x"]y' => ['css' => 'a:b'],
        ];
        $page = Livewire::actingAs($this->user())->test(EditForm::class, ['record' => $form->id])->assertOk();
        $page->call('save', $state)->assertNotified('Saqlandi');
        $saved = $form->fresh()->style['parts'];
        $this->assertSame(['button', 'phone/input'], array_keys($saved));
        // MySQL JSON kalitlarini o'z tartibida qaytaradi, CSS esa tartibga bog'liq emas
        $this->assertEquals(['color' => '#fff', 'size' => 72, 'weight' => '700'], $saved['button']['base']);
        $mixed = array_map(fn (array $look) => array_reverse(array_map(fn ($v) => is_array($v) ? array_reverse($v) : $v, $look)), array_reverse($saved));
        $this->assertSame(FormParts::compile($saved, 'contact'), FormParts::compile($mixed, 'contact'));

        $html = $page->call('preview', $state, 'uz', 'button|hover')->effects['returns'][0]['html'];
        $button = '#form-contact .cf-button:where(:not(.cf-back))';
        foreach ([
            $button.'{color:#fff;size' => false, $button.'{color:#fff;font-size:72px;font-weight:700;}' => true, $button.':where(:hover){filter:none;background-color:#123456;}' => true, $button.'{filter:none;background-color:#123456;}' => true,
            '@media(max-width:640px){'.$button.'{font-size:14px;}}' => true, $button.'{animation:form-contact-pulse 1s;&:active{scale:.9;}}' => true, '[data-field="phone"]' => true, 'body{' => false,
        ] as $css => $there) {
            $there ? $this->assertStringContainsString($css, $html) : $this->assertStringNotContainsString($css, $html);
        }
        // Umumiy kod elementnikidan keyin keladi, shuning uchun ustun
        $this->assertGreaterThan(strpos($html, 'scale:.9'), strpos($html, '.cf-button{color:#111;}'));

        foreach (['color:red} body{color:red' => '} belgisi', '/* ochiq' => 'yopilmagan', "a:b;\n@import 'x';" => '2-qator'] as $css => $message) {
            $state['style']['parts'] = ['button' => ['css' => $css]];
            $this->assertStringContainsString($message, ((array) $page->call('preview', $state, 'uz')->effects['returns'][0]['errors'])['part:button']);
        }
        $page->call('save', $state)->assertNotified('Saqlanmadi');
        $this->assertSame($saved, $form->fresh()->style['parts']);
        ApiKey::create(['name' => 'Next', 'prefix' => 'x', 'hash' => hash('sha256', 'kalit'), 'rate_limit' => 100]);
        $this->assertStringContainsString('font-size:72px', $this->withToken('kalit')->getJson('/api/v1/forms/contact')->assertJsonMissingPath('data.style.parts')->json('data.style.css'));
    }
}
