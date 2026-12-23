<form class="ops-form" method="post" action="{{ route('ops.save','content') }}">
@csrf
<input type="hidden" name="action" value="post_save">
@if($post)<input type="hidden" name="post_id" value="{{ $post->id }}"><input type="hidden" name="post_version" value="{{ \App\Support\ShopJournal::version($post) }}">@endif
<label>Tiêu đề<input name="title" value="{{ old('title',$post->title??'') }}" maxlength="200" required></label>
<div class="form-grid">
<label>Chủ đề<select name="category">@foreach(\App\Support\ShopJournal::CATEGORIES as $key=>$label)<option value="{{ $key }}" @selected(old('category',$post->category??'chuyen-trong-bep')===$key)>{{ $label }}</option>@endforeach</select></label>
<label>Ảnh bìa<select name="cover_image"><option value="">Bàn bánh và cà phê mặc định</option>@foreach($journalProducts->unique('img1') as $picture)<option value="{{ $picture->img1 }}" @selected(old('cover_image',$post->cover_image??'')===$picture->img1)>{{ $picture->tensp }}</option>@endforeach @foreach($media as $picture)<option value="{{ $picture->filename }}" @selected(old('cover_image',$post->cover_image??'')===$picture->filename)>{{ $picture->alt?:$picture->filename }}</option>@endforeach</select></label>
</div>
<label>Lời dẫn<textarea name="excerpt" rows="3" maxlength="500">{{ old('excerpt',$post->excerpt??'') }}</textarea></label>
<label>Nội dung<textarea name="body" rows="12" maxlength="50000" required>{{ old('body',$post->body??'') }}</textarea></label>
<p>Để tạo đề mục, viết một dòng bắt đầu bằng ## rồi tên đề mục. Để một dòng trống giữa các đoạn.</p>
<input type="hidden" name="related_products" value="">
<details class="ops-disclosure"><summary>Chọn món liên quan (tối đa 12 món)</summary><div class="ops-permission-grid">@php($selectedProducts=old('related_products',json_decode($post->related_products??'[]',true)?:[]))@foreach($journalProducts as $meal)<label class="checkbox-label"><input name="related_products[]" type="checkbox" value="{{ $meal->masp }}" @checked(in_array($meal->masp,(array)$selectedProducts))>{{ $meal->tensp }}</label>@endforeach</div></details>
<input type="hidden" name="featured" value="0"><label class="checkbox-label"><input name="featured" type="checkbox" value="1" @checked(old('featured',$post->featured??false))>Ưu tiên làm bài nổi bật</label>
<label>Trạng thái<select name="status">@foreach(['draft'=>'Bản nháp','published'=>'Xuất bản','withdrawn'=>'Gỡ bài'] as $key=>$label)<option value="{{ $key }}" @selected(old('status',$post->status??'draft')===$key)>{{ $label }}</option>@endforeach</select></label>
<button class="button button-dark" type="submit">{{ $post?'Lưu bài viết':'Lưu bài viết mới' }}</button>
</form>
