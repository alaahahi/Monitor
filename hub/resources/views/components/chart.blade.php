{{-- A line or bar chart without any library. points: list of ['label' => string, 'value' => number|null]. --}}
@props(['points' => [], 'unit' => '', 'type' => 'line', 'tone' => 'accent', 'max' => null, 'label' => 'رسم بياني'])
@php
    $values = array_values(array_filter(array_column($points, 'value'), fn ($v) => $v !== null));
    $count = count($points);

    // A round number above the highest value, so the axis reads well.
    $top = $max;
    if ($top === null) {
        $peak = $values ? max($values) : 0;
        $top = 1;
        if ($peak > 0) {
            $step = 10 ** floor(log10($peak));
            foreach ([1, 2, 2.5, 5, 10] as $factor) {
                if ($peak <= $factor * $step) {
                    $top = max(1, $factor * $step);
                    break;
                }
            }
        }
    }

    $format = fn ($v) => number_format((float) $v, floor($v) == $v ? 0 : 1);
    $x = fn (int $i) => round(($i + 0.5) * 1000 / max(1, $count), 1);
    $y = fn ($v) => round(198 - min(1, $v / $top) * 196, 1);

    // A gap in the data is a gap in the line.
    $segments = [];
    $current = [];
    foreach ($points as $i => $point) {
        if ($point['value'] === null) {
            if ($current) {
                $segments[] = $current;
                $current = [];
            }

            continue;
        }
        $current[] = [$x($i), $y($point['value'])];
    }
    if ($current) {
        $segments[] = $current;
    }

    $every = max(1, (int) ceil($count / 6));
@endphp

@if(! $values)
    <div class="chart-empty">لا توجد بيانات لهذه الفترة بعد</div>
@else
    <div class="chart tone-{{ $tone }}" role="img" aria-label="{{ $label }}: أعلى قيمة {{ $format(max($values)) }} {{ $unit }}">
        <div class="chart-y"><span>{{ $format($top) }}</span><span>{{ $format($top / 2) }}</span><span>0</span></div>
        <div class="chart-area">
            <div class="chart-grid"><i></i><i></i><i></i></div>
            @if($type === 'line')
                <svg viewBox="0 0 1000 200" preserveAspectRatio="none" aria-hidden="true">
                    @foreach($segments as $segment)
                        @php $path = 'M'.implode('L', array_map(fn ($p) => $p[0].' '.$p[1], $segment)); @endphp
                        <path class="fill" d="{{ $path }}L{{ end($segment)[0] }} 200L{{ $segment[0][0] }} 200Z"/>
                        <path class="line {{ count($segment) === 1 ? 'dot' : '' }}" d="{{ count($segment) === 1 ? $path.'h0.1' : $path }}"/>
                    @endforeach
                </svg>
            @endif
            <div class="chart-cols">
                @foreach($points as $point)
                    <div data-tip="{{ $point['label'] }} · {{ $point['value'] === null ? 'لا بيانات' : $format($point['value']).' '.$unit }}">
                        @if($type === 'bars' && $point['value'] !== null)
                            <i style="height: {{ $point['value'] > 0 ? max(2, min(100, $point['value'] * 100 / $top)) : 0 }}%"></i>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
        <div class="chart-x">
            @foreach($points as $i => $point)
                <span>{{ $i % $every === 0 ? $point['label'] : '' }}</span>
            @endforeach
        </div>
    </div>
@endif
