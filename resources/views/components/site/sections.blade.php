@props(['sections'])
{{-- Sections de page : balise d'origine reconstituée (classe, id, aria) + balisage conservé et adapté (HtmlRewriter). --}}
@foreach ($sections as $section){!! $section['tag'] !!}{!! $section['html'] !!}</section>
@endforeach
