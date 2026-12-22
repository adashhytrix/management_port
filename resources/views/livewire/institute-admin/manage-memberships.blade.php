<div>
    @if (session('membership_status')) <div class="alert alert-success" role="status">{{ session('membership_status') }}</div> @endif
    <x-card title="Assign membership" class="mb-4">
        <form wire:submit="assign">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="member_id" class="form-label fw-semibold small">{{ auth()->user()->institute->memberLabel(false) }}</label>
                    <select id="member_id" class="form-select @error('student_id') is-invalid @enderror" wire:model="student_id" required>
                        <option value="">Select a {{ Str::lower(auth()->user()->institute->memberLabel(false)) }}</option>@foreach ($students as $student)<option value="{{ $student->id }}">{{ $student->name }} ({{ $student->id }})</option>@endforeach
                    </select>
                    @error('student_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label for="membership_plan_id" class="form-label fw-semibold small">Plan</label>
                    <select id="membership_plan_id" class="form-select @error('membership_plan_id') is-invalid @enderror" wire:model="membership_plan_id" required>
                        <option value="">Select a plan</option>@foreach ($plans as $plan)<option value="{{ $plan->id }}">{{ $plan->name }} — {{ $plan->duration_days }} days, {{ $plan->currency }} {{ $plan->price }}</option>@endforeach
                    </select>
                    @error('membership_plan_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6"><x-form-input name="starts_on" label="Start date" type="date" wire:model="starts_on" required /></div>
            </div>
            <p class="small text-muted-portal">The start date counts as day one. Overlapping memberships are not allowed. No payment is recorded.</p>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">Assign membership</button>
        </form>
    </x-card>
    <x-card title="Membership assignments">
        <x-table><thead><tr><th scope="col">{{ auth()->user()->institute->memberLabel(false) }}</th><th scope="col">Plan</th><th scope="col">Dates (inclusive)</th><th scope="col">Price</th><th scope="col">Action</th></tr></thead><tbody>
            @forelse ($memberships as $membership)
                <tr wire:key="membership-{{ $membership->id }}">
                    <td>{{ $membership->student->name }} @if($membership->student->trashed()) <span class="badge text-bg-secondary">Deleted</span> @endif</td>
                    <td>{{ $membership->plan_name }} ({{ $membership->duration_days }} days)</td>
                    <td>{{ $membership->starts_on->format('Y-m-d') }} to {{ $membership->ends_on->format('Y-m-d') }}</td>
                    <td>{{ $membership->currency }} {{ $membership->price }}</td>
                    <td><button type="button" class="btn btn-sm btn-outline-danger" wire:click="delete({{ $membership->id }})" wire:confirm="Permanently delete this membership assignment?">Delete</button></td>
                </tr>
            @empty <tr><td colspan="5" class="text-muted-portal py-4">No memberships assigned yet.</td></tr> @endforelse
        </tbody></x-table>
        <div class="mt-3">{{ $memberships->links() }}</div>
    </x-card>
</div>
