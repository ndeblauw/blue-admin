<?php

namespace Ndeblauw\BlueAdmin\Tests;

use Illuminate\Support\Facades\Blade;

class DeleteButtonTest extends TestCase
{
    use InteractsWithHtml;

    public function test_every_button_has_its_own_form(): void
    {
        $html = $this->html(Blade::render('<x-ba-delete-button action="/records/1" /><x-ba-delete-button action="/records/2" />'));

        $this->assertNull($html->querySelector('dialog'));

        $forms = iterator_to_array($html->querySelectorAll('form'));
        $this->assertSame(['/records/1', '/records/2'], array_map(fn ($form): ?string => $form->getAttribute('action'), $forms));

        foreach ($forms as $form) {
            $this->assertSame('post', strtolower($form->getAttribute('method')));
            $this->assertSame('DELETE', strtoupper($form->querySelector('input[name="_method"]')->getAttribute('value')));
            $this->assertNotNull($form->querySelector('input[name="_token"]'));
        }
    }

    public function test_the_button_is_an_icon_with_a_label_that_can_be_changed(): void
    {
        $html = $this->html(Blade::render('<x-ba-delete-button action="/x" button-text="Remove" />'));

        $button = $html->querySelector('button[aria-label="Remove"]');
        $this->assertNotNull($button);
        $this->assertSame('', trim($button->textContent));
    }
}
