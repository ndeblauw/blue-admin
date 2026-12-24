<?php

namespace Ndeblauw\BlueAdmin\Tests\Browser\Fixtures;

use Livewire\Component;

class DeleteList extends Component
{
    /** @var array<int, int> */
    public array $ids = [1, 2, 3];

    public function reverse(): void
    {
        $this->ids = array_reverse($this->ids);
    }

    public function render(): string
    {
        return <<<'BLADE'
            <div>
                <button type="button" wire:click="reverse">Reverse</button>
                <ul>
                    @foreach($ids as $id)
                        <li>Record {{ $id }} <x-ba-delete-button :action="'/demo/'.$id" /></li>
                    @endforeach
                </ul>
            </div>
            BLADE;
    }
}
