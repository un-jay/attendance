@props(['scale', 'step' => 6])
<span {{ $attributes->class('band-axis') }} aria-hidden="true">
    @foreach ($scale->ticks($step) as $hour => $left)
        <span style="left:{{ $left }}%">{{ $hour > 24 ? '翌'.($hour - 24) : $hour }}</span>
    @endforeach
</span>
