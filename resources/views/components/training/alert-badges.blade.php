@props(['alerts'])
@php
    $sortedAlerts = collect($alerts)->sortBy(fn ($alert) => str_contains(mb_strtolower($alert->label), 'bentrok') ? 1 : 0);
@endphp
@foreach ($sortedAlerts as $alert)
    @php($isConflict = str_contains(mb_strtolower($alert->label), 'bentrok'))
    <span @class([
        'badge',
        'subtle-info' => $isConflict,
        'danger' => ! $isConflict && $alert->severity() === \App\Domain\Administration\AlertSeverity::Critical,
        'warning' => ! $isConflict && $alert->severity() === \App\Domain\Administration\AlertSeverity::Warning,
        'blue' => ! $isConflict && $alert->severity() === \App\Domain\Administration\AlertSeverity::Notice,
    ]) title="{{ $alert->detail }}">{{ $isConflict ? 'ℹ' : ($alert->severity() === \App\Domain\Administration\AlertSeverity::Critical ? '⛔' : '⚠') }} {{ $alert->label }}<span class="sr-only">. {{ $alert->detail }}</span></span>
@endforeach
