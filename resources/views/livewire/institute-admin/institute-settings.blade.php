<div>
    @if (session('settings_status'))<div class="alert alert-success" role="status">{{ session('settings_status') }}</div>@endif
    <x-card title="Regional preferences">
        <form wire:submit="save">
            <div class="mb-3"><label class="form-label fw-semibold small" for="timezone">Timezone</label><select id="timezone" wire:model="timezone" class="form-select @error('timezone') is-invalid @enderror" @error('timezone') aria-invalid="true" aria-describedby="timezone-error" @enderror><option value="">Use application timezone ({{ $defaultTimezone }})</option>@foreach ($timezones as $timezoneOption)<option value="{{ $timezoneOption }}">{{ $timezoneOption }}</option>@endforeach</select>@error('timezone')<div class="invalid-feedback" id="timezone-error">{{ $message }}</div>@enderror<div class="form-text">Used for dates and monthly totals on your institute dashboard.</div></div>
            <x-form-input name="currency" label="Currency code" wire:model="currency" maxlength="3" placeholder="e.g. INR" />
            <p class="form-text mb-3">Optional three-letter code, saved for future financial features. No billing is configured.</p>
            <button type="submit" class="btn btn-primary px-4" wire:loading.attr="disabled">Save settings</button>
        </form>
    </x-card>
</div>
