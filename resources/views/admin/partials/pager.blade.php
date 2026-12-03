@if($p->total() > 0)
<div class="pager"><span>Showing {{ $p->firstItem() }}–{{ $p->lastItem() }} of {{ $p->total() }}</span>
  @if($p->hasPages())<div class="acts">
    <a class="btn sm" href="{{ $p->previousPageUrl() ?? '#' }}" @if($p->onFirstPage()) aria-disabled="true" tabindex="-1" @endif>← Previous</a>
    <a class="btn sm" href="{{ $p->nextPageUrl() ?? '#' }}" @if(! $p->hasMorePages()) aria-disabled="true" tabindex="-1" @endif>Next →</a>
  </div>@endif
</div>
@endif
