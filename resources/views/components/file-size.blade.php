@props(['bytes'])

@php
    $bytes = max(0, (int) $bytes);
    $units = ['B', 'KB', 'MB', 'GB'];
    $power = $bytes > 0 ? min((int) floor(log($bytes, 1024)), count($units) - 1) : 0;
    $value = $bytes / (1024 ** $power);
    $formatted = number_format($value, $power === 0 ? 0 : 1, ',', '.');
@endphp

{{ $formatted }} {{ $units[$power] }}
