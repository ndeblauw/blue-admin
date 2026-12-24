<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Ndeblauw\BlueAdmin\FormDataBinder;
use PHPUnit\Framework\Attributes\DataProvider;

class FieldViewsTest extends TestCase
{
    use InteractsWithHtml;

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('b', 32)));
    }

    public function test_text_and_textarea_are_flux_fields(): void
    {
        $html = $this->field('<x-ba-text name="title" /><x-ba-textarea name="summary" />');

        $this->assertNotNull($html->querySelector('[data-flux-field] input[data-flux-control][name="title"]'));
        $this->assertNotNull($html->querySelector('[data-flux-field] [data-flux-textarea][name="summary"]'));
    }

    public function test_rich_text_uses_the_flux_editor_whatever_the_old_config_says(): void
    {
        config()->set('blue-admin.flux', false);
        config()->set('blue-admin.ckeditor', true);

        $html = $this->field('<x-ba-textarea name="body" rte /><x-ba-textarea name="intro" rte h2h3 />');

        $this->assertCount(2, $html->querySelectorAll('ui-editor[data-ba-editor="html"]'));
        $this->assertCount(4, $html->querySelectorAll('ui-editor[name="body"] [data-ba-heading] option:not([hidden])'));
        $this->assertCount(3, $html->querySelectorAll('ui-editor[name="intro"] [data-ba-heading] option:not([hidden])'));
        $this->assertNull($html->querySelector('script[src*="cdn"]'));
    }

    /** @return array<string, array{string}> */
    public static function labelledFields(): array
    {
        return [
            'text' => ['<x-ba-text name="field" />'],
            'textarea' => ['<x-ba-textarea name="field" />'],
            'rich text' => ['<x-ba-textarea name="field" rte />'],
            'boolean' => ['<x-ba-boolean name="field" />'],
            'checkboxes' => ['<x-ba-checkboxes name="field" :options="[1 => \'One\']" />'],
            'radio buttons' => ['<x-ba-radiobuttons name="field" :options="[1 => \'One\']" />'],
            'select' => ['<x-ba-select name="field" :options="[1 => \'One\']" />'],
            'searchable select' => ['<x-ba-select-searchbox name="field" :options="[1 => \'One\']" />'],
            'tags' => ['<x-ba-tagselect name="field" :options="[1 => \'One\']" />'],
            'belongs to' => ['<x-ba-belongsto name="field" :options="[1 => \'One\']" />'],
            'date' => ['<x-ba-datepicker name="field" />'],
            'info' => ['<x-ba-info label="Field" value="One" />'],
            'upload' => ['<x-ba-mediafile name="field" />'],
            'rich text with images' => ['<x-ba-tinymceimage name="field" />'],
        ];
    }

    #[DataProvider('labelledFields')]
    public function test_labels_are_left_of_the_field_unless_configured_on_top(string $tag): void
    {
        $this->assertSame(['left'], $this->labelPositions($tag));

        config()->set('blue-admin.layout.labels', 'top');
        $this->assertSame(['top'], $this->labelPositions($tag));
    }

    public function test_label_and_comment_may_contain_html_and_errors_are_escaped(): void
    {
        $blade = '<x-ba-text name="title" label="A <b>bold</b> label" comment="A <i>slanted</i> comment" />';

        $html = $this->field($blade);
        $this->assertSame(['bold'], $this->texts($html, '[data-flux-label] b'));
        $this->assertSame(['slanted'], $this->texts($html, '[data-flux-description] i'));

        $html = $this->field($blade, errors: ['title' => '<script>x</script>']);
        $this->assertSame(['<script>x</script>'], $this->texts($html, '[data-flux-error]'));
        $this->assertNull($html->querySelector('[data-flux-description]'));
    }

    public function test_required_and_disabled_are_passed_on(): void
    {
        $input = $this->field('<x-ba-text name="title" id="my-title" type="email" placeholder="Hint" required disabled />')->querySelector('input');

        $this->assertTrue($input->hasAttribute('required'));
        $this->assertTrue($input->hasAttribute('disabled'));
        $this->assertSame('my-title', $input->id);
        $this->assertSame('email', $input->getAttribute('type'));
        $this->assertSame('Hint', $input->getAttribute('placeholder'));
    }

    public function test_a_textarea_shows_entities_as_typed(): void
    {
        $html = $this->field('<x-ba-textarea name="summary" />', new FieldRecord(['summary' => '&lt;b&gt;']));

        $this->assertSame(['&lt;b&gt;'], $this->texts($html, 'textarea'));
    }

    /** @return array<string, array{mixed, array<int, string>, ?string}> */
    public static function currentValues(): array
    {
        return [
            'false' => [false, [1 => 'Yes', 0 => 'No'], '0'],
            'enum' => [FieldKind::Agency, ['funding' => 'Funding', 'agency' => 'Agency'], 'agency'],
            'decimal' => ['10.00', [5 => 'Five', 10 => 'Ten'], '10'],
            'null next to a zero option' => [null, [0 => 'Zero', 1 => 'One'], null],
            'missing from the options' => [9, [1 => 'One', 2 => 'Two'], '9'],
        ];
    }

    /** @param array<int|string, string> $options */
    #[DataProvider('currentValues')]
    public function test_saving_without_changes_keeps_the_value(mixed $value, array $options, ?string $selected): void
    {
        $record = new FieldRecord(['kind' => $value]);
        View::share('demoOptions', $options);

        $select = $this->field('<x-ba-select name="kind" :options="$demoOptions" />', $record);
        $this->assertSame([$selected ?? ''], $this->values($select, 'select[name="kind"] option[selected]'));

        $radios = $this->field('<x-ba-radiobuttons name="kind" :options="$demoOptions" />', $record);
        $this->assertSame($selected === null ? [] : [$selected], $this->values($radios, 'ui-radio-group[name="kind"] ui-radio[checked]'));
    }

    public function test_a_select_can_offer_an_empty_option(): void
    {
        $html = $this->field('<x-ba-select name="kind" :options="[1 => \'One\']" allow-null-option />', new FieldRecord(['kind' => 1]));

        $this->assertSame(['', '1'], $this->values($html, 'option'));
        $this->assertSame(['1'], $this->values($html, 'option[selected]'));
    }

    public function test_a_boolean_keeps_its_value_until_flux_is_loaded(): void
    {
        $record = new FieldRecord(['active' => true]);

        $hidden = $this->field('<x-ba-boolean name="active" />', $record)->querySelector('input[type="hidden"][name="active"]');
        $this->assertSame('1', $hidden->getAttribute('value'));
        $this->assertTrue($hidden->hasAttribute('x-init'));

        $html = $this->field('<x-ba-boolean name="active" disabled />', $record);
        $hidden = $html->querySelector('input[type="hidden"][name="active"]');
        $this->assertSame('1', $hidden->getAttribute('value'));
        $this->assertFalse($hidden->hasAttribute('x-init'));
        $this->assertFalse($html->querySelector('ui-checkbox')->hasAttribute('name'));
    }

    /** @return array<string, array{string, string}> */
    public static function multiValueFields(): array
    {
        return [
            'tags' => ['ba-tagselect', 'ui-pillbox ui-option[selected]'],
            'checkboxes' => ['ba-checkboxes', 'ui-checkbox-group ui-checkbox[checked]'],
        ];
    }

    #[DataProvider('multiValueFields')]
    public function test_cleared_values_stay_cleared_after_a_validation_error(string $tag, string $selected): void
    {
        View::share('demoOptions', [1 => 'One', 2 => 'Two', 3 => 'Three']);
        $record = $this->recordWithTags(1, 3);
        $old = ['title' => 'x', '_blueadmin_form' => '1'];

        $this->assertSame(['1', '3'], $this->values($this->field("<x-{$tag} name=\"tags\" :options=\"\$demoOptions\" />", $record), $selected));
        $this->assertSame([], $this->values($this->field("<x-{$tag} name=\"tags\" :options=\"\$demoOptions\" />", $record, $old), $selected));
        $this->assertSame(['1', '3'], $this->values($this->field("<x-{$tag} name=\"tags\" :options=\"\$demoOptions\" disabled />", $record, $old), $selected));
    }

    #[DataProvider('multiValueFields')]
    public function test_old_input_of_another_form_does_not_clear_the_values(string $tag, string $selected): void
    {
        View::share('demoOptions', [1 => 'One', 3 => 'Three']);

        $html = $this->field("<x-{$tag} name=\"tags\" :options=\"\$demoOptions\" />", $this->recordWithTags(1, 3), ['publish_note' => 'x']);

        $this->assertSame(['1', '3'], $this->values($html, $selected));
    }

    public function test_a_text_field_shows_a_boolean_as_a_number(): void
    {
        $html = $this->field('<x-ba-text name="active" />', new FieldRecord(['active' => true]));

        $this->assertSame(['1'], $this->values($html, 'input[name="active"]'));
    }

    public function test_an_option_without_a_key_is_selected_for_an_empty_value(): void
    {
        View::share('demoOptions', ['' => 'None', 1 => 'One']);
        $record = new FieldRecord(['kind' => null]);

        $select = $this->field('<x-ba-select name="kind" :options="$demoOptions" />', $record);
        $this->assertSame(['None'], $this->texts($select, 'option[selected]'));

        $radios = $this->field('<x-ba-radiobuttons name="kind" :options="$demoOptions" />', $record);
        $this->assertSame([''], $this->values($radios, 'ui-radio[checked]'));
    }

    #[DataProvider('multiValueFields')]
    public function test_a_value_missing_from_the_options_is_kept(string $tag, string $selected): void
    {
        View::share('demoOptions', [1 => 'One']);

        $html = $this->field("<x-{$tag} name=\"tags\" :options=\"\$demoOptions\" />", $this->recordWithTags(9));

        $this->assertSame(['9'], $this->values($html, $selected));
        $this->assertSame(['9'], $this->values($html, 'input[type="hidden"][name="tags[]"]'));
    }

    #[DataProvider('multiValueFields')]
    public function test_values_can_be_preset_on_a_create_form(string $tag, string $selected): void
    {
        View::share('demoOptions', [1 => 'One', 2 => 'Two']);

        $this->assertSame(['2'], $this->values($this->field("<x-{$tag} name=\"tags\" :values=\"[2]\" :options=\"\$demoOptions\" />"), $selected));
        $this->assertSame([], $this->values($this->field("<x-{$tag} name=\"tags\" :options=\"\$demoOptions\" />"), $selected));
    }

    /** @return array<int, ?string> */
    private function labelPositions(string $tag): array
    {
        $positions = [];

        foreach ($this->field($tag)->querySelectorAll('[data-label-position]') as $field) {
            $this->assertNotNull($field->querySelector('[data-label-position] > [data-flux-label]'));
            $this->assertSame($field->getAttribute('data-label-position') === 'left', $field->classList->contains('sm:grid'));
            $positions[] = $field->getAttribute('data-label-position');
        }

        return $positions;
    }

    private function recordWithTags(int ...$ids): FieldRecord
    {
        return (new FieldRecord)->setRelation('tags', collect($ids)->map(fn (int $id): array => ['id' => $id]));
    }

    /** @return array<int, ?string> */
    private function values(HTMLDocument $html, string $selector): array
    {
        return array_map(
            fn (Element $element): ?string => $element->getAttribute('value'),
            iterator_to_array($html->querySelectorAll($selector)),
        );
    }

    /**
     * @param string $blade
     * @param ?Model $record
     * @param array<string, mixed> $old
     * @param array<string, string> $errors
     */
    private function field(string $blade, ?Model $record = null, array $old = [], array $errors = []): HTMLDocument
    {
        $request = Request::create($record ? 'demo/1/edit' : 'demo/create');
        $session = $this->app['session.store'];
        $session->forget('_old_input');

        if ($old) {
            $session->flashInput($old);
        }

        $request->setLaravelSession($session);
        $this->app->instance('request', $request);

        View::share('errors', (new ViewErrorBag)->put('default', new MessageBag($errors)));

        $binder = $this->app->make(FormDataBinder::class);
        $binder->bind($record);

        try {
            return $this->html('<body>'.Blade::render($blade).'</body>');
        } finally {
            $binder->pop();
        }
    }
}

class FieldRecord extends Model
{
    protected $guarded = [];
}

enum FieldKind: string
{
    case Funding = 'funding';
    case Agency = 'agency';
}
