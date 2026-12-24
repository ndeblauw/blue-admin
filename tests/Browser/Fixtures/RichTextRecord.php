<?php

namespace Ndeblauw\BlueAdmin\Tests\Browser\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Ndeblauw\BlueAdmin\Traits\HasRichText;
use Spatie\MediaLibrary\HasMedia;

class RichTextRecord extends Model implements HasMedia
{
    use HasRichText;

    public const HTML = '<h4>Small</h4><p style="text-align: center">Centre</p><p style="text-align: justify">Wide</p>'
        .'<figure class="image image-style-side"><a href="https://a.be"><img src="/a.png" alt="A" width="10"></a><figcaption>Caption</figcaption></figure>'
        .'<p>In <img src="/b.png" alt="B" style="width:20px"> text <a href="https://a.be/page">link</a></p>'
        .'<iframe src="https://example.invalid/video" width="300" allowfullscreen=""></iframe>'
        .'<table><tbody><tr><th>Head</th></tr><tr><td>Cell</td></tr></tbody></table>';

    protected $guarded = [];

    protected array $richText = ['markdown'];

    public static function filled(): self
    {
        return new self([
            'html' => self::HTML,
            'markdown' => "## Title\n\nSome **bold** text\n\n![Alt](/a.png \"Caption\")",
            'locked' => '<p>Read only</p>',
        ]);
    }
}
