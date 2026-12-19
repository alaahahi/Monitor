@props(['values' => [], 'label' => 'زمن الاستجابة'])
@php
    $points = array_values(array_filter((array) $values, fn ($v) => $v !== null));
    $path = '';
    if (count($points) > 1) {
        $max = max($points);
        $min = min($points);
        $range = max(1, $max - $min);
        $step = 130 / (count($points) - 1);
        foreach ($points as $i => $value) {
            $path .= ($i === 0 ? 'M' : 'L').round($i * $step, 1).' '.round(33 - (($value - $min) / $range) * 30, 1);
        }
    }
@endphp
@if($path !== '')
    <svg class="spark" viewBox="0 0 130 36" role="img" aria-label="{{ $label }}"><path d="{{ $path }}" pathLength="1"/></svg>
@endif
