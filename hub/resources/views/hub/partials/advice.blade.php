@if($advice)
    <div class="panel">
        <h2>اقتراحات <span class="meta">({{ count($advice) }})</span></h2>
        <ul class="advice">
            @foreach($advice as $index => $item)
                <li class="{{ $item['level'] }}" @if($index >= 4) data-more hidden @endif>
                    <div>
                        <strong>{{ $item['title'] }}</strong>
                        <p>{{ $item['text'] }}</p>
                    </div>
                    @if($item['url'])
                        <a class="btn btn-ghost btn-sm" href="{{ $item['url'] }}">فتح</a>
                    @endif
                </li>
            @endforeach
        </ul>
        @if(count($advice) > 4)
            <button type="button" class="btn btn-ghost btn-sm" data-show-more>عرض الكل</button>
        @endif
    </div>
@endif
