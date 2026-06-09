@extends('components.layouts.app')

@section('title', 'Add Project Planning')

@section('content')

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('projects.index') }}" class="text-surface-400 hover:text-teal-600">Projects</a>
    <svg class="w-3 h-3 text-surface-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m9 18 6-6-6-6"/></svg>
    <a href="{{ route('projects.planning') }}" class="text-surface-400 hover:text-teal-600">Planning</a>
    <svg class="w-3 h-3 text-surface-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m9 18 6-6-6-6"/></svg>
    <span class="text-surface-700 font-medium">Add New</span>
</div>

<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold text-surface-900">Add Project Planning</h1>
</div>

<form method="POST" action="{{ route('projects.planning.store') }}" enctype="multipart/form-data" class="space-y-6">
@csrf

<x-card>
    <x-slot name="header">Planning Details</x-slot>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <x-form-input label="Department" name="department" type="select" required>
            <option value="">Select Department</option>
            @foreach($departments as $d)
                <option value="{{ $d['dept_id'] }}">{{ $d['dept_desc'] }}</option>
            @endforeach
        </x-form-input>

        <x-form-input label="Supervisor" name="supervisor_id" type="select" required>
            <option value="">Select Supervisor</option>
            @foreach($users as $u)
                <option value="{{ $u['user_id'] }}">{{ $u['full_name'] }}</option>
            @endforeach
        </x-form-input>

        <x-form-input label="Project / GL Code" name="sub_acc_id" type="select" required>
            <option value="">Select Project Code</option>
            @foreach($projects as $p)
                <option value="{{ $p['sub_account_code_id'] }}">{{ $p['sub_account_code_desc'] }}</option>
            @endforeach
        </x-form-input>

        <x-form-input label="Responsible Persons" name="msg_user" type="text" placeholder="Comma-separated user IDs" />

        <x-form-input label="Target Hours" name="target_hours" type="number" value="0" required />

        <x-form-input label="Start Date" name="start_date" type="date" value="{{ date('Y-m-d') }}" required />

        <x-form-input label="Due Date" name="due_date" type="date" value="{{ date('Y-m-d', strtotime('+30 days')) }}" required />
    </div>

    <div class="mt-4">
        <x-form-input label="Remarks" name="remarks" type="textarea" rows="3" placeholder="Planning remarks..." />
    </div>

    <div class="mt-4">
        <x-form-input label="Planning Image" name="img" type="file" accept="image/*" />
    </div>
</x-card>

{{-- Planned Items Section --}}
<x-card>
    <x-slot name="header">
        <div class="flex items-center justify-between w-full">
            <span>Planned Items</span>
            <button type="button" onclick="addRow()" class="inline-flex items-center gap-1 px-3 py-1.5 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-xs font-semibold">
                + Add Row
            </button>
        </div>
    </x-slot>

    <div id="items-container" class="space-y-3">
        <div class="item-row grid grid-cols-2 sm:grid-cols-6 gap-2" data-row="0">
            <select name="item_id[]" class="w-full px-3 py-2 border border-surface-200 rounded-lg text-sm" required>
                <option value="">Select Item</option>
                @foreach($items as $item)
                    <option value="{{ $item['item_id'] }}">{{ $item['item_code'] }} - {{ $item['item_desc'] }}</option>
                @endforeach
            </select>

            <select name="process[]" class="w-full px-3 py-2 border border-surface-200 rounded-lg text-sm" required>
                <option value="">Select Process</option>
                @foreach($processes as $pr)
                    <option value="{{ $pr['value_id'] }}">{{ $pr['value_set_description'] }}</option>
                @endforeach
            </select>

            <input type="number" name="quantity[]" placeholder="Quantity" min="0" value="0" class="w-full px-3 py-2 border border-surface-200 rounded-lg text-sm" />

            <input type="number" name="time[]" placeholder="Time (hrs)" min="0" step="0.01" value="0" class="w-full px-3 py-2 border border-surface-200 rounded-lg text-sm" />

            <input type="number" name="rate[]" placeholder="Rate" min="0" step="0.01" value="0" class="w-full px-3 py-2 border border-surface-200 rounded-lg text-sm" />

            <div class="flex items-center gap-1">
                <input type="number" name="total[]" placeholder="Total" readonly class="w-full px-3 py-2 border border-surface-200 rounded-lg text-sm bg-surface-50" />
                <button type="button" onclick="this.closest('.item-row').remove()" class="p-2 text-danger-500 hover:bg-danger-50 rounded-lg shrink-0">
                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
    </div>

    <input type="hidden" name="total_input" id="total_input" value="1" />
</x-card>

<div class="flex items-center gap-3">
    <button type="submit" class="inline-flex items-center gap-2 px-6 py-3 bg-teal-600 hover:bg-teal-700 text-white font-semibold rounded-xl shadow-sm">
        <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
        Save Planning
    </button>
    <a href="{{ route('projects.planning') }}" class="px-6 py-3 text-surface-600 hover:text-surface-800 font-semibold rounded-xl hover:bg-surface-100">Cancel</a>
</div>

</form>

@push('scripts')
<script>
let rowCount = 1;
function addRow() {
    rowCount++;
    const container = document.getElementById('items-container');
    const template = container.querySelector('.item-row').cloneNode(true);
    template.setAttribute('data-row', rowCount);
    // Clear values
    template.querySelectorAll('input').forEach(i => { i.value = i.type === 'number' ? '0' : ''; });
    template.querySelectorAll('select').forEach(s => { s.selectedIndex = 0; });
    container.appendChild(template);
    document.getElementById('total_input').value = rowCount;
}
// Calculate totals on input change
document.getElementById('items-container').addEventListener('input', function(e) {
    const row = e.target.closest('.item-row');
    if (!row) return;
    const quantity = parseFloat(row.querySelector('input[name="quantity[]"]')?.value || 0);
    const time = parseFloat(row.querySelector('input[name="time[]"]')?.value || 0);
    const rate = parseFloat(row.querySelector('input[name="rate[]"]')?.value || 0);
    const process = row.querySelector('select[name="process[]"]')?.value;
    const total = process === '38' ? quantity * rate : time * rate;
    const totalInput = row.querySelector('input[name="total[]"]');
    if (totalInput) totalInput.value = total.toFixed(2);
});
</script>
@endpush

@endsection
