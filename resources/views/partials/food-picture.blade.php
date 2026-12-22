@php($frame=\App\Support\FoodImage::frame($filename ?? null))
<span data-food-picture class="food-picture {{ $pictureClass ?? '' }} {{ $frame?'is-tile':'' }}" @if($frame) style="--tile-column:{{ $frame['column'] }};--tile-row:{{ $frame['row'] }};--tile-zoom:{{ $frame['zoom'] }};--tile-origin:{{ $frame['origin'] }}" @endif>
<span class="food-tile-window"><img @if(!empty($imageId)) id="{{ $imageId }}" @endif src="{{ \App\Support\FoodImage::url($filename ?? null,$imageWidth ?? 720) }}" alt="{{ $alt ?? '' }}" width="540" height="540" @if($eager ?? false) fetchpriority="high" @else loading="lazy" @endif></span>
</span>
