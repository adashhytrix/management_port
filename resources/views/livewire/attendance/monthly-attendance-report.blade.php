<div>
    <x-card title="Monthly attendance report">
        <form wire:submit="loadReport" class="row align-items-end mb-3">
            <div class="col-sm-4"><x-form-input name="month" label="Month" type="month" wire:model="month" required /></div>
            <div class="col-sm-auto mb-3"><button class="btn btn-outline-primary" type="submit" wire:loading.attr="disabled">Show report</button></div>
        </form>
        <p class="small text-muted-portal">Totals for {{ $reportMonth }} include only recorded attendance. Unmarked days are not counted.</p>
        <x-table>
            <thead><tr><th scope="col">{{ auth()->user()->institute->memberLabel(false) }}</th><th scope="col">Present</th><th scope="col">Absent</th><th scope="col">Leave</th></tr></thead>
            <tbody>
                @forelse ($students as $student)
                    <tr wire:key="report-{{ $student->id }}">
                        <td>{{ $student->name }} <span class="small text-muted-portal">#{{ $student->id }}</span>
                            @if($student->trashed()) <span class="badge text-bg-secondary">Deleted</span> @endif
                        </td>
                        <td>{{ $student->present_count }}</td><td>{{ $student->absent_count }}</td><td>{{ $student->leave_count }}</td>
                    </tr>
                @empty <tr><td colspan="4" class="text-muted-portal py-4">No students or recorded attendance for this month.</td></tr> @endforelse
            </tbody>
        </x-table>
        <div class="mt-3">{{ $students->links() }}</div>
    </x-card>
</div>
