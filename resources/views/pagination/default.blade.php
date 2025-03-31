<?php
$link_limit = 6;
?>

@if ($paginator->lastPage() > 1)
<div class="col-md-3 col-sm-4 ">
    {{ 'Showing' }} {{($paginator->currentpage()-1)*$paginator->perpage()+1}}
    {{ 'to' }} {{$paginator->currentpage()*$paginator->perpage()}}
    {{ 'of' }} {{$paginator->total()}} {{__('entries')}}
</div>
<div class="col-md-9 col-sm-8 text-right">
    <ul class="pagination" style="margin:0px !important;">
        <li class="{{ ($paginator->currentPage() == 1) ? ' disabled' : '' }}">
            <a href="{{ ($paginator->currentPage() == 1) ? 'javascript:void(0)' : $paginator->url($paginator->currentPage()-1) }}">Previous</a>
        </li>

        @if($paginator->currentPage() > $link_limit + 1)
        <li>
            <a href="{{ $paginator->url(1) }}">1</a>
        </li>
        @if($paginator->currentPage() > $link_limit + 2)
        <li class="disabled"><span>...</span></li>
        @endif
        @endif

        @for ($i = max(1, $paginator->currentPage() - $link_limit); $i <= min($paginator->lastPage(), $paginator->currentPage() + $link_limit); $i++)
            <li class="{{ ($paginator->currentPage() == $i) ? ' active' : '' }}">
                <a href='{{ $paginator->url("$i") }}'>{{ $i }}</a>
            </li>
            @endfor

            @if($paginator->currentPage() < $paginator->lastPage() - $link_limit + 1)
                @if($paginator->currentPage() < $paginator->lastPage() - $link_limit)
                    <li class="disabled"><span>...</span></li>
                    @endif
                    <li>
                        <a href="{{ $paginator->url($paginator->lastPage()) }}">{{ $paginator->lastPage() }}</a>
                    </li>
                    @endif

                    <li class="{{ ($paginator->currentPage() == $paginator->lastPage()) ? ' disabled' : '' }}">
                        <a href="{{ ($paginator->currentPage() == $paginator->lastPage()) ? 'javascript:void(0)' : $paginator->url($paginator->currentPage()+1) }}">Next</a>
                    </li>
    </ul>
</div>
@endif