@php($filename = \App\Support\FoodImage::displayFile($filename ?? null))
@php($frame=\App\Support\FoodImage::frame($filename ?? null))
<span data-food-picture class="food-picture {{ $pictureClass ?? '' }} {{ $frame?'is-tile':'' }}" @if($frame) style="--tile-column:{{ $frame['column'] }};--tile-row:{{ $frame['row'] }};--tile-zoom:{{ $frame['zoom'] }};--tile-origin:{{ $frame['origin'] }}" @endif>
<span class="food-tile-window">
    <img @if(!empty($imageId)) id="{{ $imageId }}" @endif
         src="{{ \App\Support\FoodImage::url($filename, $imageWidth ?? 720) }}"
         @if($retina = \App\Support\FoodImage::retinaUrl($filename, $imageWidth ?? 720))
             srcset="{{ $retina }} 2x"
         @endif
         alt="{{ $alt ?? '' }}" width="540" height="540"
         @if($eager ?? false) fetchpriority="high" @else loading="lazy" @endif>
</span>
</span>
