<x-layouts.public :seo="$seo" :family="$page['family']">
@if (($lcp = \App\Support\LcpPreload::tag($page['sections'])) !== '')
@push('head'){!! $lcp !!}
@endpush
@endif
<x-site.sections :sections="$page['sections']" />
</x-layouts.public>
