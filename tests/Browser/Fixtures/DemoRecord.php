<?php

namespace Ndeblauw\BlueAdmin\Tests\Browser\Fixtures;

use Illuminate\Database\Eloquent\Model;

class DemoRecord extends Model
{
    protected $guarded = [];

    public static function filled(): self
    {
        $record = new self([
            'title' => 'Horizon "Europe" & más',
            'summary' => "Line 1\r\nLine 2",
            'active' => true,
            'status' => 2,
            'owner' => 3,
            'category_id' => 1,
            'kind' => 2,
            'day' => '2027-01-31',
            'hour' => '09:30:00',
            'starts_at' => '2027-01-31 09:30:00',
            'token_id' => 42,
            'locked' => 'Read only',
            'locked_flag' => true,
        ]);

        $selected = collect([['id' => 1], ['id' => 3]]);

        return $record
            ->setRelation('flags', $selected)
            ->setRelation('tags', $selected)
            ->setRelation('locked_tags', $selected);
    }
}
