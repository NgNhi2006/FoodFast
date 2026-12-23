@php($article=\App\Support\ShopJournal::decorate($article))
@if(!empty($article->cover_image))
@include('partials.food-picture',['filename'=>$article->cover_image,'alt'=>$alt ?? $article->title,'imageWidth'=>0,'eager'=>$eager ?? false])
@else
<img src="{{ asset('brand/brand-hero.webp') }}" alt="{{ $alt ?? 'Bánh và cà phê tại Bếp Sớm' }}" width="1672" height="941" @if($eager ?? false) fetchpriority="high" @else loading="lazy" @endif decoding="async">
@endif
