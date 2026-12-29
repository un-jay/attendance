@props(['route', 'sub' => false])
<form method="post" action="{{ route($route) }}">
    @csrf
    <button @class(['button', 'is-sub' => $sub])>{{ $slot }}</button>
</form>
