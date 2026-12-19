<?php

namespace App\Livewire;

use Livewire\Component;

class WorkspaceWelcome extends Component
{
    public string $title;

    public string $message;

    public function render()
    {
        return view('livewire.workspace-welcome');
    }
}
