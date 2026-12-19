<div class="container py-5">
    <div class="row justify-content-center py-lg-5">
        <div class="col-md-8 col-lg-5 col-xl-4">
            <div class="card portal-card p-4 p-lg-5">
                <p class="eyebrow mb-2">Welcome back</p>
                <h1 class="h3 fw-bold">Sign in to your account</h1>
                <p class="text-muted-portal mb-4">Enter your credentials to continue.</p>
                @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
                <form wire:submit="login">
                    <x-form-input name="email" label="Email address" type="email" wire:model="email" autocomplete="username" required />
                    <x-form-input name="password" label="Password" type="password" wire:model="password" autocomplete="current-password" required />
                    <div class="text-end mb-3"><a href="{{ route('password.request') }}" class="small">Forgot password?</a></div>
                    <div class="form-check mb-4"><input class="form-check-input" type="checkbox" id="remember" wire:model="remember"><label class="form-check-label" for="remember">Remember me</label></div>
                    <button class="btn btn-primary w-100 py-2" type="submit" wire:loading.attr="disabled">Sign in</button>
                </form>
            </div>
        </div>
    </div>
</div>
