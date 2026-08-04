@if(isset($paginator) && method_exists($paginator, 'hasPages') && $paginator->hasPages())
    <div class="pager">
        <div>
            عرض {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}
            من {{ $paginator->total() }}
        </div>
        <div class="links">
            @if($paginator->onFirstPage())
                <span class="current">السابق</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}">السابق</a>
            @endif

            @foreach($paginator->getUrlRange(max(1, $paginator->currentPage()-2), min($paginator->lastPage(), $paginator->currentPage()+2)) as $page => $url)
                @if($page == $paginator->currentPage())
                    <span class="current">{{ $page }}</span>
                @else
                    <a href="{{ $url }}">{{ $page }}</a>
                @endif
            @endforeach

            @if($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}">التالي</a>
            @else
                <span class="current">التالي</span>
            @endif
        </div>
    </div>
@endif
