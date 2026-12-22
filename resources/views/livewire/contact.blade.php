<div>
    <section class="page-hero"><div class="container"><p class="eyebrow">We're here to help</p><h1 class="display-5 fw-bold section-title">Let's start a conversation.</h1><p class="lead text-muted-portal page-intro mb-0">Have a question about the platform or pricing? Tell us a little about what you need.</p></div></section>
    <section class="section-space bg-white"><div class="container"><div class="row gx-4 gy-5">
        <div class="col-lg-4"><span class="feature-icon mb-4"><i class="bi bi-chat-square-text" aria-hidden="true"></i></span><h2 class="h3 fw-bold">We'd love to hear from you.</h2><p class="text-muted-portal">Share your question using the form. Your message will be available to the platform team.</p>@if(config('brand.support_email'))<p class="small mb-0"><strong>Support email:</strong> <a href="mailto:{{ config('brand.support_email') }}">{{ config('brand.support_email') }}</a></p>@endif<div class="contact-note mt-3"><i class="bi bi-shield-check me-2" aria-hidden="true"></i>Please don't include passwords or sensitive information.</div><p class="small text-muted-portal mt-3 mb-0">Verify the official legal and contact details before sharing purchase information.</p><a class="small" href="{{ route('legal') }}">View legal &amp; contact details</a></div>
        <div class="col-lg-7 offset-lg-1"><div class="card portal-card p-4 p-md-5">
            @if ($sent)<div class="alert alert-success" role="status">Thanks for reaching out. Your message has been received.</div>@endif
            <h2 class="h4 fw-bold mb-4">Send a message</h2>
            <form wire:submit="send">
                <div class="row"><div class="col-md-6"><x-form-input name="name" label="Full name" wire:model="name" autocomplete="name" maxlength="255" required /></div><div class="col-md-6"><x-form-input name="email" label="Email address" type="email" wire:model="email" autocomplete="email" maxlength="255" required /></div></div>
                <x-form-input name="subject" label="Subject" wire:model="subject" maxlength="255" required />
                <div class="mb-4"><label class="form-label fw-semibold small" for="message">How can we help?</label><textarea id="message" name="message" rows="5" maxlength="5000" wire:model="message" class="form-control @error('message') is-invalid @enderror" @error('message') aria-invalid="true" aria-describedby="message-error" @enderror required></textarea>@error('message') <div class="invalid-feedback" id="message-error">{{ $message }}</div> @enderror</div>
                <button class="btn btn-primary px-4 py-2" type="submit" wire:loading.attr="disabled">Send message <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></button>
            </form>
        </div></div>
    </div></div></section>
</div>
