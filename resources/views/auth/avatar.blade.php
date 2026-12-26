<span class="ac-avatar" aria-hidden="true">
    @if($account->avatar_path)
        <img src="{{ route('account.avatar') }}" alt="">
    @else
        {{ mb_strtoupper(mb_substr($account->hoten ?: $account->tendangnhap, 0, 1)) }}
    @endif
</span>
