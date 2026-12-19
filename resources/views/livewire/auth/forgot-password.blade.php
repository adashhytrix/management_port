<div class="container py-5"><div class="row justify-content-center py-lg-5"><div class="col-md-8 col-lg-5 col-xl-4">
    <div class="card portal-card p-4 p-lg-5">
        <p class="eyebrow mb-2">Account recovery</p>
        <h1 class="h3 fw-bold">Forgot your password?</h1>
        <p class="text-muted-portal mb-4">Enter your email address and we'll send a reset link if an account exists.</p>
        @if ($sent)
            <div class="alert alert-success" role="status">If an account exists for this address, a reset link has been sent.</div>
        @endif
        <form wire:submit="sendLink">
            <x-form-input name="email" label="Email address" type="email" wire:model="email" autocomplete="email" required />
            <button type="submit" class="btn btn-primary w-100 py-2" wire:loading.attr="disabled">Send reset link</button>
        </form>
        <a class="small mt-3" href="{{ route('login') }}">Back to sign in</a>
    </div>
</div></div></div>
