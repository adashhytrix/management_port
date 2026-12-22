<?php

namespace App\Livewire\SuperAdmin;

use App\Models\ContactInquiry;
use Livewire\Component;
use Livewire\WithPagination;

class Inquiries extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public function boot(): void
    {
        abort_unless(auth()->user()?->canAccessArea('super-admin'), 403);
    }

    public function markContacted(int $id): void
    {
        ContactInquiry::query()->findOrFail($id)->update(['status' => 'contacted']);
        session()->flash('inquiry_status', 'Inquiry marked as contacted.');
    }

    public function render()
    {
        return view('livewire.super-admin.inquiries', [
            'inquiries' => ContactInquiry::query()->latest('id')->paginate(10),
        ]);
    }
}
