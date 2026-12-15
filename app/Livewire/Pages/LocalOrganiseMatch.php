<?php

namespace App\Livewire\Pages;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Organise a Match — Free Local Cricket & Live Scorecard | CricWire')]
class LocalOrganiseMatch extends Component
{
    public function render()
    {
        return view('livewire.pages.local-organise-match');
    }
}
