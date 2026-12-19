<div class="auth-section"><div class="container"><div class="row gx-4 gy-5 align-items-center">
    <div class="col-lg-5"><p class="eyebrow">Your next chapter starts here</p><h1 class="display-5 fw-bold section-title">Make space for what matters.</h1><p class="lead text-muted-portal">Create an institute workspace and start with the essentials for your team.</p><div class="register-benefits"><p><i class="bi bi-check-circle-fill" aria-hidden="true"></i> A dedicated institute workspace</p><p><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Separate administrator and staff areas</p><p><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Built to grow with your organization</p></div></div>
    <div class="col-lg-6 offset-lg-1"><div class="card portal-card p-4 p-md-5"><h2 class="h3 fw-bold">Create your account</h2><p class="text-muted-portal mb-4">You'll be the administrator of your new institute.</p>
        <form wire:submit="register">
            <x-form-input name="institute" label="Institute name" wire:model="institute" maxlength="150" autocomplete="organization" required />
            <div class="mb-3"><label class="form-label fw-semibold small" for="type">Institute type</label><select id="type" name="type" wire:model="type" class="form-select @error('type') is-invalid @enderror" @error('type') aria-invalid="true" aria-describedby="type-error" @enderror required><option value="">Select a type</option>@foreach ($types as $instituteType)<option value="{{ $instituteType->value }}">{{ $instituteType->label() }}</option>@endforeach</select>@error('type')<div class="invalid-feedback" id="type-error">{{ $message }}</div>@enderror</div>
            <div class="row"><div class="col-md-6"><x-form-input name="name" label="Your name" wire:model="name" maxlength="255" autocomplete="name" required /></div><div class="col-md-6"><x-form-input name="email" label="Email address" type="email" wire:model="email" maxlength="255" autocomplete="email" required /></div></div>
            <x-form-input name="password" label="Password" type="password" wire:model="password" autocomplete="new-password" minlength="12" maxlength="72" required />
            <x-form-input name="password_confirmation" label="Confirm password" type="password" wire:model="password_confirmation" autocomplete="new-password" minlength="12" maxlength="72" required />
            <p class="small text-muted-portal">Choose a password with 12 to 72 characters.</p>
            <button type="submit" class="btn btn-primary w-100 py-2" wire:loading.attr="disabled">Create workspace <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></button>
        </form>
        <p class="small text-muted-portal mt-4 mb-0 text-center">Already have an account? <a href="{{ route('login') }}" class="fw-semibold">Sign in</a></p>
    </div></div>
</div></div></div>
