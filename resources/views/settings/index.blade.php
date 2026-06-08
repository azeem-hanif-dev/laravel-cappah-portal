@extends('components.layouts.app')

@section('content')
    @section('title', 'Settings')<h1 class="text-2xl font-bold text-surface-900 mb-6">Settings</h1>
    <div class="max-w-2xl space-y-6">
        <x-card><x-slot name="header">General Settings</x-slot><form class="space-y-4"><x-form-input label="Company Name" name="company" value="CAPPAH Enterprise"/><x-form-input label="Time Zone" name="timezone" type="select"><option>UTC-5 (Eastern)</option><option>UTC+0 (GMT)</option><option>UTC+5 (Pakistan)</option></x-form-input><x-form-input label="Date Format" name="date_format" type="select"><option>MM/DD/YYYY</option><option>DD/MM/YYYY</option><option>YYYY-MM-DD</option></x-form-input><div class="flex justify-end"><x-button variant="primary" size="sm">Save Changes</x-button></div></form></x-card>
        <x-card><x-slot name="header">Notification Preferences</x-slot><div class="space-y-3">@foreach([['label'=>'Email Notifications','desc'=>'Receive email alerts for important updates'],['label'=>'Push Notifications','desc'=>'Browser notifications for real-time alerts'],['label'=>'SMS Alerts','desc'=>'Text message for critical issues']] as $n)<label class="flex items-center justify-between py-3 border-b border-surface-100 last:border-0 cursor-pointer"><div><p class="text-sm font-medium text-surface-700">{{$n['label']}}</p><p class="text-xs text-surface-400">{{$n['desc']}}</p></div><input type="checkbox" class="w-5 h-5 rounded-lg border-surface-300 text-primary-600 focus:ring-primary-500/20" checked/></label>@endforeach</div></x-card>
    </div>

@endsection
