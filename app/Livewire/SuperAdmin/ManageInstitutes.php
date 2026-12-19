<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Institute;
use Livewire\Component;
use Livewire\WithPagination;

class ManageInstitutes extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public function boot(): void
    {
        abort_unless(auth()->user()?->canAccessArea('super-admin'), 403);
    }

    public function setActive(int $id, bool $active): void
    {
        Institute::query()->findOrFail($id)->update(['is_active' => $active]);
        session()->flash('institute_status', $active ? 'Institute activated.' : 'Institute deactivated.');
    }

    public function render()
    {
        return view('livewire.super-admin.manage-institutes', [
            'institutes' => Institute::query()->orderBy('name')->orderBy('id')->paginate(10),
        ]);
    }
}
