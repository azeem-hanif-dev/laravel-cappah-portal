@extends('components.layouts.app')

@section('title', 'Employee Loans')

@section('content')
@php
    $employee = $employee ?? [];
    $loans = $loans ?? [];
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('hr.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">HR</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <a href="{{ route('hr.employees') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Employees</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">{{ $employee['full_name'] ?? $employee['name'] ?? 'Employee' }} - Loans</span>
</div>

<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">Loan Records</h1>
        <p class="text-sm text-surface-500 mt-1">{{ $employee['full_name'] ?? $employee['name'] ?? 'Employee' }}</p>
    </div>
    <x-button variant="primary" size="sm" icon="plus">Add Loan</x-button>
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">
    @php
        $totalAmount = collect($loans)->sum(function($l) { return floatval($l['amount'] ?? 0); });
        $totalPaid = collect($loans)->sum(function($l) { return floatval($l['paid'] ?? $l['paid_amount'] ?? 0); });
        $activeLoans = collect($loans)->filter(function($l) {
            return strtolower($l['status'] ?? '') === 'active' || strtolower($l['status'] ?? '') === 'pending';
        })->count();
    @endphp
    <x-stat-card title="Total Loans" :value="'Rs. ' . number_format($totalAmount)" icon="briefcase" color="primary" />
    <x-stat-card title="Total Paid" :value="'Rs. ' . number_format($totalPaid)" icon="check-circle" color="success" />
    <x-stat-card title="Active Loans" :value="$activeLoans" icon="clock" color="warning" />
</div>

<x-card padding="p-0" class="overflow-hidden">
    <x-data-table
        :headers="[
            'loan_type' => 'Loan Type',
            'amount' => 'Amount',
            'paid' => 'Paid',
            'balance' => 'Balance',
            'installments' => 'Installments',
            'start_date' => 'Start Date',
            'status' => 'Status',
        ]"
        :rows="collect($loans)->map(function($l, $i) {
            return [
                'loan_type' => $l['loan_type'] ?? $l['type'] ?? 'N/A',
                'amount' => 'Rs. ' . number_format($l['amount'] ?? 0),
                'paid' => 'Rs. ' . number_format($l['paid'] ?? $l['paid_amount'] ?? 0),
                'balance' => 'Rs. ' . number_format(($l['amount'] ?? 0) - ($l['paid'] ?? $l['paid_amount'] ?? 0)),
                'installments' => ($l['installments_paid'] ?? '0') . '/' . ($l['total_installments'] ?? '0'),
                'start_date' => $l['start_date'] ?? $l['loan_date'] ?? 'N/A',
                'status' => $l['status'] ?? 'Active',
            ];
        })->toArray()"
    />
</x-card>

@if(!empty($loans))
    @foreach($loans as $index => $loan)
        @if(!empty($loan['installment_schedule']))
            <x-modal id="installmentModal{{ $index }}" title="Installment Schedule - {{ $loan['loan_type'] ?? 'Loan' }}" size="lg" x-ref="installmentModal{{ $index }}">
                <div class="space-y-3">
                    <div class="flex justify-between text-sm">
                        <span class="text-surface-500">Total Amount:</span>
                        <span class="font-semibold text-surface-800">Rs. {{ number_format($loan['amount'] ?? 0) }}</span>
                    </div>
                    <div class="border-t border-surface-100 pt-3">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-xs font-medium text-surface-400 uppercase tracking-wider">
                                    <th class="text-left py-2">#</th>
                                    <th class="text-left py-2">Due Date</th>
                                    <th class="text-right py-2">Amount</th>
                                    <th class="text-center py-2">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-surface-100">
                                @foreach($loan['installment_schedule'] as $inst)
                                    <tr>
                                        <td class="py-2 text-surface-700">{{ $inst['installment_no'] ?? $loop->iteration }}</td>
                                        <td class="py-2 text-surface-700">{{ $inst['due_date'] ?? 'N/A' }}</td>
                                        <td class="py-2 text-right font-medium text-surface-800">Rs. {{ number_format($inst['amount'] ?? 0) }}</td>
                                        <td class="py-2 text-center">
                                            @php
                                                $instStatus = $inst['status'] ?? 'Pending';
                                                $instVariant = match(strtolower($instStatus)) {
                                                    'paid' => 'success',
                                                    'pending' => 'warning',
                                                    default => 'default'
                                                };
                                            @endphp
                                            <x-badge variant="{{ $instVariant }}" size="xs">{{ $instStatus }}</x-badge>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <x-slot name="footer">
                    <x-button variant="outline" size="sm" @@click="$refs.installmentModal{{ $index }}.open = false">Close</x-button>
                </x-slot>
            </x-modal>
        @endif
    @endforeach
@endif

@if(empty($loans))
    <div class="mt-6">
        <x-empty-state icon="briefcase" title="No loan records" description="No loan records found for this employee." />
    </div>
@endif

@endsection
