@if(session('success') || session('error') || $errors->any())
<div class="container messages" aria-live="polite">
@if(session('success'))<div class="notice success"><x-icon name="check"/><span>{{ session('success') }}</span></div>@endif
@if(session('error'))<div class="notice error">{{ session('error') }}</div>@endif
@if($errors->any())<div class="notice error" role="alert" tabindex="-1" data-error-summary><div><strong>Kiểm tra lại thông tin</strong><ul>@foreach($errors->messages() as $field=>$messages)<li id="error-{{ $loop->index }}" data-error-field="{{ $field }}">{{ $messages[0] }}</li>@endforeach</ul></div></div>@endif
</div>
@endif
