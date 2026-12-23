<article class="journal-card">
    <a class="journal-card-photo" href="{{ route('news.article',$article->id) }}" aria-label="Đọc bài: {{ $article->title }}">@include('partials.journal-picture',['article'=>$article,'alt'=>'','eager'=>false])</a>
    <div class="journal-meta"><span>{{ $article->categoryLabel }}</span><span>{{ $article->readingMinutes }} phút đọc</span></div>
    <h2><a href="{{ route('news.article',$article->id) }}">{{ $article->title }}</a></h2>
    <p>{{ $article->summary }}</p>
    <div class="journal-card-bottom">@if($article->created_at)<time datetime="{{ \Carbon\Carbon::parse($article->created_at)->toIso8601String() }}">{{ \App\Support\ShopSettings::time($article->created_at,'d/m/Y') }}</time>@endif<a class="text-link" href="{{ route('news.article',$article->id) }}">Đọc bài <x-icon name="arrow"/></a></div>
</article>
