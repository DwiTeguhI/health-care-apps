@props(['name' => 'user'])
@php
    $iconMap = [
        'briefcase' => 'lucide-briefcase',
        'circle-check' => 'lucide-circle-check',
        'circle-x' => 'lucide-circle-x',
        'close' => 'lucide-x',
        'dashboard' => 'lucide-layout-dashboard',
        'info' => 'lucide-info',
        'key-round' => 'lucide-key-round',
        'mail' => 'lucide-mail',
        'map-pin-pen' => 'lucide-map-pin',
        'menu' => 'lucide-menu',
        'phone-call' => 'lucide-phone-call',
        'stethoscope' => 'lucide-stethoscope',
        'user-circle-round' => 'lucide-circle-user',
        'user' => 'lucide-user',
    ];

    $directFileIcon = $iconMap[$name] ?? 'lucide-' . $name;
@endphp
<x-dynamic-component :component="$directFileIcon" {{ $attributes }} />