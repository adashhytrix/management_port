<div class="container py-5"><div class="row justify-content-center py-lg-5"><div class="col-md-8 col-lg-5 col-xl-4">
    <div class="card portal-card p-4 p-lg-5">
        <p class="eyebrow mb-2">Account recovery</p>
        <h1 class="h3 fw-bold mb-4">Choose a new password</h1>
        <form wire:submit="resetPassword">
            <x-form-input name="email" label="Email address" type="email" wire:model="email" autocomplete="email" required />
            <x-form-input name="password" label="New password" type="password" wire:model="password" autocomplete="new-password" minlength="12" required />
            <x-form-input name="password_confirmation" label="Confirm password" type="password" wire:model="password_confirmation" autocomplete="new-password" minlength="12" required />
            <button type="submit" class="btn btn-primary w-100 py-2" wire:loading.attr="disabled">Reset password</button>
        </form>
        <a class="small mt-3" href="{{ route('login') }}">Back to sign in</a>
    </div>
</div></div></div>
