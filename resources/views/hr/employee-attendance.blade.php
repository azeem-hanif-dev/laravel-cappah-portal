@extends('components.layouts.app')

@section('title', 'Employee Attendance')

@section('content')
@php
    $employee = $employee ?? [];
    $attendanceRecords = $attendanceRecords ?? [];
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('hr.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">HR</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <a href="{{ route('hr.employees') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Employees</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">{{ $employee['full_name'] ?? $employee['name'] ?? 'Employee' }} - Attendance</span>
</div>

<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">Attendance Records</h1>
        <p class="text-sm text-surface-500 mt-1">{{ $employee['full_name'] ?? $employee['name'] ?? 'Employee' }}</p>
    </div>
</div>

@php
    $presentCount = collect($attendanceRecords)->where('status', 'Present')->count();
    $absentCount = collect($attendanceRecords)->where('status', 'Absent')->count();
    $lateCount = collect($attendanceRecords)->where('status', 'Late')->count();
    $totalDays = count($attendanceRecords);
    $attendanceRate = $totalDays > 0 ? round(($presentCount / $totalDays) * 100, 1) : 0;
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
    <x-stat-card title="Attendance Rate" :value="$attendanceRate . '%'" icon="user-check" color="primary" />
    <x-stat-card title="Present" :value="$presentCount" icon="check-circle" color="success" />
    <x-stat-card title="Late" :value="$lateCount" icon="clock" color="warning" />
    <x-stat-card title="Absent" :value="$absentCount" icon="x-circle" color="danger" />
</div>

<x-card padding="p-0" class="overflow-hidden">
    <x-data-table
        :headers="[
            'date' => 'Date',
            'in_time' => 'In Time',
            'out_time' => 'Out Time',
            'status' => 'Status',
        ]"
        :rows="collect($attendanceRecords)->map(function($a) {
            return [
                'date' => $a['date'] ?? $a['attendance_date'] ?? 'N/A',
                'in_time' => $a['in_time'] ?? $a['check_in'] ?? 'N/A',
                'out_time' => $a['out_time'] ?? $a['check_out'] ?? 'N/A',
                'status' => $a['status'] ?? 'N/A',
            ];
        })->toArray()"
    />
</x-card>

@if(empty($attendanceRecords))
    <div class="mt-6">
        <x-empty-state icon="calendar" title="No attendance records" description="No attendance records found for this employee." />
    </div>
@endif

@endsection
