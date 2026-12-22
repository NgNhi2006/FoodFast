@props(['height' => '360px', 'speed' => 1, 'hue' => 0])

@once
    @vite('resources/js/threeui.js')
@endonce

<div
    {{ $attributes->merge(['style' => 'height: '.$height.'; overflow: hidden; background: #294e3e;']) }}
    data-threeui-horizon
    data-speed="{{ $speed }}"
    data-hue="{{ $hue }}"
    aria-hidden="true"
></div>
