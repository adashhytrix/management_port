<section class="auth-section"><div class="container"><div class="row justify-content-center"><div class="col-lg-6"><div class="card portal-card p-4 p-md-5">
    <span class="feature-icon mb-4"><i class="bi bi-envelope-check" aria-hidden="true"></i></span>
    <p class="eyebrow">Staff invitation</p>
    <h1 class="h2 fw-bold">Join {{ $invitation->organization?->name ?? 'your institute' }}</h1>
    <p class="text-muted-portal">Create a password for {{ $invitation->email }}. This single-use invitation expires {{ $invitation->expires_at->diffForHumans() }}.</p>
    <form wire:submit="accept">
        <x-form-input name="password" label="New password" type="password" wire:model="password" autocomplete="new-password" minlength="12" required />
        <x-form-input name="password_confirmation" label="Confirm password" type="password" wire:model="password_confirmation" autocomplete="new-password" minlength="12" required />
        <button class="btn btn-primary w-100 mt-2" type="submit" wire:loading.attr="disabled">Accept invitation</button>
    </form>
</div></div></div></div></section>
