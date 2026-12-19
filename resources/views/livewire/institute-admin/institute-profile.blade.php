<div>
    @if (session('profile_status'))<div class="alert alert-success" role="status">{{ session('profile_status') }}</div>@endif
    <x-card title="Institute details">
        <form wire:submit="save">
            <div class="row"><div class="col-md-6"><x-form-input name="name" label="Institute name" wire:model="name" maxlength="150" required /></div>
                <div class="col-md-6"><div class="mb-3"><label class="form-label fw-semibold small" for="type">Institute type</label><select id="type" wire:model="type" class="form-select @error('type') is-invalid @enderror" @error('type') aria-invalid="true" aria-describedby="type-error" @enderror required><option value="">Select a type</option>@foreach ($types as $instituteType)<option value="{{ $instituteType->value }}">{{ $instituteType->label() }}</option>@endforeach</select>@error('type')<div class="invalid-feedback" id="type-error">{{ $message }}</div>@enderror</div></div></div>
            <div class="row"><div class="col-md-6"><x-form-input name="contact_email" label="Contact email" type="email" wire:model="contact_email" maxlength="255" /></div><div class="col-md-6"><x-form-input name="phone" label="Phone" type="tel" wire:model="phone" maxlength="40" /></div></div>
            <x-form-input name="website" label="Website" type="url" wire:model="website" maxlength="255" placeholder="https://example.com" />
            <div class="mb-3"><label class="form-label fw-semibold small" for="address">Address</label><textarea id="address" wire:model="address" rows="3" maxlength="2000" class="form-control @error('address') is-invalid @enderror" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror></textarea>@error('address')<div class="invalid-feedback" id="address-error">{{ $message }}</div>@enderror</div>
            <button type="submit" class="btn btn-primary px-4" wire:loading.attr="disabled">Save profile</button>
        </form>
    </x-card>
</div>
