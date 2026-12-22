<div>
    @if (session('attendance_status')) <div class="alert alert-success" role="status">{{ session('attendance_status') }}</div> @endif
    <x-card title="Daily attendance" class="mb-4">
        <form wire:submit="loadRoster" class="mb-3">
            <div class="row">
                <div class="col-md-4"><x-form-input name="date" label="Attendance date" type="date" wire:model="date" :max="$today" required /></div>
                <div class="col-md-5"><x-form-input name="search" label="Student name (optional)" type="search" wire:model="search" maxlength="255" /></div>
                <div class="col-md-3 d-flex align-items-center mb-3">
                    <button class="btn btn-outline-primary" type="submit" wire:confirm="Loading a roster discards unsaved changes on this page. Continue?" wire:loading.attr="disabled">Load roster</button>
                </div>
            </div>
        </form>
        @error('attendance') <div class="alert alert-danger" role="alert">{{ $message }}</div> @enderror
        @error('loadedDate') <div class="alert alert-danger" role="alert">{{ $message }}</div> @enderror
        <p class="small text-muted-portal">Showing {{ $loadedDate }}@if($loadedSearch !== '') for “{{ $loadedSearch }}”@endif.
            Unmarked students are not counted as absent. Bulk actions affect only this page; save before changing pages.
        </p>
        <div class="d-flex flex-wrap gap-2 mb-3" aria-label="Bulk attendance actions">
            @foreach ($statuses as $status)
                <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="markAll('{{ $status->value }}')" wire:loading.attr="disabled" @disabled(count($roster) === 0)>Mark listed {{ strtolower($status->label()) }}</button>
            @endforeach
        </div>
        <form wire:submit="save">
            <x-table>
                <thead><tr><th scope="col">{{ auth()->user()->institute->memberLabel(false) }}</th><th scope="col">Attendance</th></tr></thead>
                <tbody>
                    @forelse ($roster as $student)
                        <tr wire:key="attendance-{{ $student['id'] }}">
                            <td>{{ $student['name'] }} <span class="small text-muted-portal">#{{ $student['id'] }}</span></td>
                            <td>
                                <label for="attendance-{{ $student['id'] }}" class="visually-hidden">Attendance for {{ $student['name'] }}, student {{ $student['id'] }}</label>
                                <select id="attendance-{{ $student['id'] }}" class="form-select" wire:model="marks.{{ $student['key'] }}">
                                    <option value="" @disabled($originalMarks[$student['key']] !== '')>Unmarked</option>
                                    @foreach ($statuses as $status)<option value="{{ $status->value }}">{{ $status->label() }}</option>@endforeach
                                </select>
                            </td>
                        </tr>
                    @empty <tr><td colspan="2" class="text-muted-portal py-4">No matching active students or members.</td></tr> @endforelse
                </tbody>
            </x-table>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                <button class="btn btn-primary" type="submit" wire:loading.attr="disabled" @disabled(count($roster) === 0)>Save attendance</button>
                <div class="d-flex align-items-center gap-2">
                    <span class="small text-muted-portal">Page {{ $pageNumber }} of {{ $lastPage }} · {{ $total }} students</span>
                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="previousPage" wire:confirm="Changing pages discards unsaved changes on this page. Continue?" @disabled($pageNumber <= 1)>Previous</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="nextPage" wire:confirm="Changing pages discards unsaved changes on this page. Continue?" @disabled($pageNumber >= $lastPage)>Next</button>
                </div>
            </div>
        </form>
    </x-card>
</div>
