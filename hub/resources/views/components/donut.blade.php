{{-- segments: list of ['label' => string, 'value' => int, 'tone' => ok|warn|bad] --}}
@props(['segments' => [], 'caption' => ''])
@php
    $total = array_sum(array_column($segments, 'value'));
    $offset = 25;
@endphp
<div class="donut">
    <div class="donut-ring">
        <svg viewBox="0 0 42 42" aria-hidden="true">
            <circle class="track" cx="21" cy="21" r="15.915"/>
            @foreach($segments as $segment)
                @continue(! $total || ! $segment['value'])
                @php $share = $segment['value'] * 100 / $total; @endphp
                <circle class="tone-{{ $segment['tone'] }}" cx="21" cy="21" r="15.915" stroke-dasharray="{{ $share }} {{ 100 - $share }}" stroke-dashoffset="{{ $offset }}"/>
                @php $offset -= $share; @endphp
            @endforeach
        </svg>
        <div class="donut-center"><strong>{{ $total }}</strong><span>{{ $caption }}</span></div>
    </div>
    <ul class="legend">
        @foreach($segments as $segment)
            <li class="tone-{{ $segment['tone'] }}"><i></i><span>{{ $segment['label'] }}</span><strong>{{ $segment['value'] }}</strong></li>
        @endforeach
    </ul>
</div>
