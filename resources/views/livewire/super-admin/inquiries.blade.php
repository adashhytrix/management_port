<div>
    @if (session('inquiry_status'))<div class="alert alert-success" role="status">{{ session('inquiry_status') }}</div>@endif
    @forelse ($inquiries as $inquiry)
        <x-card class="mb-3" :title="$inquiry->subject" wire:key="inquiry-{{ $inquiry->id }}">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3"><p class="small text-muted-portal mb-0">{{ $inquiry->name }} &middot; {{ $inquiry->email }} &middot; {{ $inquiry->created_at->format('M j, Y H:i') }}</p><span class="badge {{ $inquiry->status === 'contacted' ? 'text-bg-success' : 'text-bg-primary' }}">{{ $inquiry->status === 'contacted' ? 'Contacted' : 'New' }}</span></div>
            <p class="inquiry-message mb-0">{{ $inquiry->message }}</p>
            @if ($inquiry->status !== 'contacted')
                <button type="button" class="btn btn-sm btn-outline-primary mt-3" wire:click="markContacted({{ $inquiry->id }})">Mark contacted</button>
            @endif
        </x-card>
    @empty
        <x-card><p class="text-muted-portal mb-0">No inquiries yet.</p></x-card>
    @endforelse
    <div class="mt-3">{{ $inquiries->links() }}</div>
</div>
