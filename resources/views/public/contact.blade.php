<x-layouts.public :seo="$seo" family="site">
<x-site.hero title="Contact" lead="Une question, un témoignage, un partenariat ? Écrivez-nous ou appelez-nous." :trail="$seo->breadcrumbs" />
<x-site.sections :sections="array_slice($shared, 1, 1)" />
</x-layouts.public>
