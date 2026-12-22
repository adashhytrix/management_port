<div>
    @if (session('settings_status'))<div class="alert alert-success" role="status">{{ session('settings_status') }}</div>@endif
    <div class="row g-4">
            <div class="col-xl-6"><x-card title="Default branding"><form wire:submit="saveBranding">
                <div class="mb-3"><span class="badge {{ $statuses['branding'] ? 'text-bg-success' : 'text-bg-warning' }}">{{ $statuses['branding'] ? 'Configured' : 'Needs setup' }}</span></div>
                <x-form-input name="brand_name" label="Platform name" wire:model="brand_name" maxlength="120" required />
                <x-form-input name="brand_official_url" label="Official website URL" type="url" wire:model="brand_official_url" maxlength="255" placeholder="https://example.com" required />
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold small" for="brand_logo_upload">Logo</label>
                        <div class="mb-2"><img src="{{ $brand_logo_upload?->temporaryUrl() ?? config('brand.logo_url', asset(config('brand.logo'))) }}" alt="Current logo" class="rounded border bg-white" style="width:72px;height:72px;object-fit:contain"></div>
                        <input id="brand_logo_upload" type="file" class="form-control @error('brand_logo_upload') is-invalid @enderror" wire:model="brand_logo_upload" accept="image/png,image/jpeg,image/webp">
                        @error('brand_logo_upload')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">PNG, JPG, or WebP. Maximum 2 MB.</div>
                        @if (str_starts_with(config('brand.logo'), 'storage/'))<button type="button" class="btn btn-sm btn-link text-danger px-0" wire:click="removeBrandAsset('brand_logo')" wire:confirm="Remove the custom logo?">Remove custom logo</button>@endif
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold small" for="brand_favicon_upload">Favicon</label>
                        <div class="mb-2"><img src="{{ $brand_favicon_upload?->temporaryUrl() ?? config('brand.favicon_url', asset(config('brand.favicon'))) }}" alt="Current favicon" class="rounded border bg-white" style="width:72px;height:72px;object-fit:contain"></div>
                        <input id="brand_favicon_upload" type="file" class="form-control @error('brand_favicon_upload') is-invalid @enderror" wire:model="brand_favicon_upload" accept="image/png,image/jpeg,image/webp,image/x-icon">
                        @error('brand_favicon_upload')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">PNG, JPG, WebP, or ICO. Maximum 512 KB.</div>
                        @if (str_starts_with(config('brand.favicon'), 'storage/'))<button type="button" class="btn btn-sm btn-link text-danger px-0" wire:click="removeBrandAsset('brand_favicon')" wire:confirm="Remove the custom favicon?">Remove custom favicon</button>@endif
                    </div>
                </div>
                <x-form-input name="brand_legal_name" label="Legal name" wire:model="brand_legal_name" maxlength="160" />
                <div class="row"><div class="col-md-6"><x-form-input name="brand_support_email" label="Support email" type="email" wire:model="brand_support_email" /></div><div class="col-md-6"><x-form-input name="brand_sales_email" label="Sales email" type="email" wire:model="brand_sales_email" /></div></div>
                <div class="row"><div class="col-md-6"><x-form-input name="brand_phone" label="Contact phone" wire:model="brand_phone" maxlength="40" /></div><div class="col-md-6"><x-form-input name="brand_whatsapp" label="WhatsApp number" wire:model="brand_whatsapp" maxlength="16" placeholder="+919876543210" /></div></div>
                <x-form-input name="brand_gstin" label="GSTIN" wire:model="brand_gstin" maxlength="20" />
                <div class="d-flex justify-content-end"><button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveBranding">Save branding</button></div>
            </form></x-card></div>
            <div class="col-xl-6"><x-card title="Email / SMTP"><form wire:submit="saveMail">
                <div class="mb-3"><span class="badge {{ $statuses['mail'] ? 'text-bg-success' : 'text-bg-warning' }}">{{ $statuses['mail'] ? 'Configured' : 'Needs setup' }}</span></div>
                <x-form-input name="mail_host" label="SMTP host" wire:model="mail_host" required />
                <div class="row"><div class="col-md-4"><x-form-input name="mail_port" label="Port" type="number" wire:model="mail_port" min="1" max="65535" required /></div><div class="col-md-4 mb-3"><label class="form-label fw-semibold small" for="mail_scheme">Scheme</label><select id="mail_scheme" class="form-select" wire:model="mail_scheme"><option value="smtp">smtp</option><option value="smtps">smtps</option></select></div><div class="col-md-4 d-flex align-items-center pt-md-4"><div class="form-check form-switch"><input class="form-check-input" id="mail_require_tls" type="checkbox" wire:model="mail_require_tls"><label class="form-check-label" for="mail_require_tls">Require TLS</label></div></div></div>
                <div class="row"><div class="col-md-6"><x-form-input name="mail_username" label="Username" wire:model="mail_username" /></div><div class="col-md-6"><x-form-input name="mail_password" label="Password" type="password" wire:model="mail_password" autocomplete="new-password" placeholder="{{ in_array('mail_password', $configuredSecrets, true) ? 'Saved — leave blank to keep' : '' }}" /></div></div>
                <div class="row"><div class="col-md-6"><x-form-input name="mail_from_address" label="From address" type="email" wire:model="mail_from_address" required /></div><div class="col-md-6"><x-form-input name="mail_from_name" label="From name" wire:model="mail_from_name" required /></div></div>
                <div class="d-flex justify-content-end"><button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveMail">Save SMTP</button></div>
            </form></x-card></div>
            <div class="col-xl-6"><x-card title="Razorpay billing"><form wire:submit="saveRazorpay">
                <div class="mb-3"><span class="badge {{ $statuses['razorpay'] ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $statuses['razorpay'] ? 'Configured' : 'Needs setup or disabled' }}</span></div>
                <div class="form-check form-switch mb-3"><input class="form-check-input" id="razorpay_enabled" type="checkbox" wire:model.live="razorpay_enabled"><label class="form-check-label fw-semibold" for="razorpay_enabled">Enable online billing</label></div>
                <x-form-input name="razorpay_key_id" label="Key ID" wire:model="razorpay_key_id" :required="$razorpay_enabled" />
                <x-form-input name="razorpay_key_secret" label="Key secret" type="password" wire:model="razorpay_key_secret" autocomplete="new-password" placeholder="{{ in_array('razorpay_key_secret', $configuredSecrets, true) ? 'Saved — leave blank to keep' : '' }}" />
                <x-form-input name="razorpay_webhook_secret" label="Webhook secret" type="password" wire:model="razorpay_webhook_secret" autocomplete="new-password" placeholder="{{ in_array('razorpay_webhook_secret', $configuredSecrets, true) ? 'Saved — leave blank to keep' : '' }}" />
                <div class="d-flex justify-content-end"><button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveRazorpay">Save Razorpay</button></div>
            </form></x-card></div>
            <div class="col-xl-6"><x-card title="WhatsApp reminders"><form wire:submit="saveWhatsApp">
                <div class="mb-3"><span class="badge {{ $statuses['whatsapp'] ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $statuses['whatsapp'] ? 'Configured' : 'Needs setup or disabled' }}</span></div>
                <div class="form-check form-switch mb-3"><input class="form-check-input" id="whatsapp_enabled" type="checkbox" wire:model.live="whatsapp_enabled"><label class="form-check-label fw-semibold" for="whatsapp_enabled">Enable WhatsApp sender</label></div>
                <div class="row"><div class="col-md-6"><x-form-input name="whatsapp_api_version" label="API version" wire:model="whatsapp_api_version" placeholder="v24.0" :required="$whatsapp_enabled" /></div><div class="col-md-6"><x-form-input name="whatsapp_phone_number_id" label="Phone number ID" wire:model="whatsapp_phone_number_id" :required="$whatsapp_enabled" /></div></div>
                <x-form-input name="whatsapp_token" label="Access token" type="password" wire:model="whatsapp_token" autocomplete="new-password" placeholder="{{ in_array('whatsapp_token', $configuredSecrets, true) ? 'Saved — leave blank to keep' : '' }}" />
                <x-form-input name="whatsapp_allowed_templates" label="Allowed templates" wire:model="whatsapp_allowed_templates" placeholder="fee_reminder:en_US" :required="$whatsapp_enabled" />
                <x-form-input name="whatsapp_daily_limit" label="Daily send limit" type="number" wire:model="whatsapp_daily_limit" min="1" max="100000" required />
                <div class="d-flex justify-content-end"><button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveWhatsApp">Save WhatsApp</button></div>
            </form></x-card></div>
        </div>
    <div class="d-flex flex-wrap justify-content-end mt-4"><button type="button" class="btn btn-outline-danger" wire:click="restoreDefaults" wire:confirm="Remove all database overrides and return to server environment defaults?">Restore environment defaults</button></div>
</div>
