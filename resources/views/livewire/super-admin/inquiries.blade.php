<div>
    @forelse ($inquiries as $inquiry)
        <x-card class="mb-3" :title="$inquiry->subject" wire:key="inquiry-{{ $inquiry->id }}">
            <p class="small text-muted-portal mb-3">{{ $inquiry->name }} &middot; {{ $inquiry->email }} &middot; {{ $inquiry->created_at->format('M j, Y H:i') }}</p>
            <p class="inquiry-message mb-0">{{ $inquiry->message }}</p>
        </x-card>
    @empty
        <x-card><p class="text-muted-portal mb-0">No inquiries yet.</p></x-card>
    @endforelse
    <div class="mt-3">{{ $inquiries->links() }}</div>
</div>
