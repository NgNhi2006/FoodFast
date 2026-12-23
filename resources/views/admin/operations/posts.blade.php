<section class="ops-panel"><div class="ops-panel-heading"><h2>Chuyện Bếp Sớm · Bài viết</h2></div><div class="ops-panel-copy"><details class="ops-disclosure"><summary>Tạo bài viết</summary>@include('admin.operations.post-editor',['post'=>null])</details></div></section>
@foreach($posts as $post)
<details class="ops-panel ops-disclosure"><summary>{{ $post->title }} · {{ ['draft'=>'Nháp','published'=>'Đã xuất bản','withdrawn'=>'Đã gỡ'][$post->status] }}</summary>
<div class="ops-panel-copy"><a class="button button-outline" href="{{ route('ops.post-preview',$post->id) }}" target="_blank" rel="noopener">Xem trước bài viết</a>
@include('admin.operations.post-editor',['post'=>$post])
<h3>Khôi phục bài về bản nháp</h3>
@forelse(\Illuminate\Support\Facades\DB::table('shop_post_revisions')->where('post_id',$post->id)->orderByDesc('id')->limit(5)->get() as $revision)
<form class="ops-inline" method="post" action="{{ route('ops.save','content') }}">@csrf<input type="hidden" name="action" value="post_restore"><input type="hidden" name="revision" value="{{ $revision->id }}"><span>{{ \App\Support\ShopSettings::time($revision->created_at) }} · {{ $revision->title }}</span><button type="submit" class="button button-outline">Khôi phục vào nháp</button></form>
@empty<p>Chưa có phiên bản trước.</p>@endforelse
</div></details>
@endforeach
@include('admin.operations.pagination',['rows'=>$posts])
