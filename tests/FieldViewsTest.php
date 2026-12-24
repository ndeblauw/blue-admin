<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Dom\HTMLDocument;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Ndeblauw\BlueAdmin\FormDataBinder;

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
