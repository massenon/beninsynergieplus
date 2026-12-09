@props(['sections'])
{{-- Sections de page : balise d'origine reconstituée (classe, id, aria) + balisage conservé et adapté (HtmlRewriter). Les formulaires provisoires par e-mail sont remplacés par les formulaires enregistrés (phase 6). --}}
@foreach ($sections as $section){!! $section['tag'] !!}{!! \App\Services\Forms\FormEmbed::apply($section['html']) !!}</section>
@endforeach
