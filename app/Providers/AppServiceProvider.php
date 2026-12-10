<?php

namespace App\Providers;

use App\Database\RetryMySqlConnector;
use App\Http\Middleware\EnsureAdministrator;
use App\Http\Middleware\EnsureTwoFactor;
use App\Http\Middleware\NoIndex;
use App\Http\Middleware\SessionPolicy;
use App\Models\Article;
use App\Models\CookieDefinition;
use App\Models\DonationFund;
use App\Models\Event;
use App\Models\FaqGroup;
use App\Models\FaqItem;
use App\Models\LegalDocument;
use App\Models\LegalDocumentVersion;
use App\Models\Media;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Partner;
use App\Models\Poster;
use App\Models\Program;
use App\Models\ProgramPillar;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\SocialLink;
use App\Models\Stat;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Services\Forms\FormState;
use App\Services\Import\ContentImporter;
use App\Services\Seo\SeoBuilder;
use App\Services\Seo\SocialImage;
use App\Services\Site\ContentReader;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Connexion MySQL avec reprise (phase 9, R-05) : la fabrique de connexions de Laravel prend ce connecteur
        $this->app->bind('db.connector.mysql', RetryMySqlConnector::class);
        $this->app->singleton(ContentImporter::class);
        $this->app->scoped(FormState::class);
        // Une seule instance par requête : l'index des médias et les résultats déjà lus ne sont pas relus à chaque résolution (phase 9)
        $this->app->scoped(ContentReader::class);
        $this->app->bind(SocialImage::class, fn (): SocialImage => new SocialImage(SeoBuilder::base()));
    }

    public function boot(): void
    {
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // RP-02 : seul le super-administrateur est testé par son nom de rôle
        Gate::before(fn ($user) => $user->hasRole('super-admin') ? true : null);

        // Cache du contenu public (ContentReader) : invalidé à chaque enregistrement ou suppression d'un modèle de contenu.
        foreach ([CookieDefinition::class, DonationFund::class, Page::class, PageSection::class, Event::class, Media::class, Stat::class, Setting::class, Poster::class, Article::class, FaqItem::class, FaqGroup::class, SocialLink::class, LegalDocument::class, LegalDocumentVersion::class, Redirect::class, NavigationItem::class, Program::class, ProgramPillar::class, TeamMember::class, Partner::class, Testimonial::class] as $model) {
            $model::saved(fn () => ContentReader::flush());
            $model::deleted(fn () => ContentReader::flush());
        }

        // Les requêtes Livewire (/livewire-xxx/update) rejouent ces middlewares de la page d'origine :
        // sans cela, une session verrouillée ou un compte désactivé pourrait encore appeler des actions (RP-03, ADR-07).
        Livewire::addPersistentMiddleware([EnsureAdministrator::class, EnsureTwoFactor::class, SessionPolicy::class, NoIndex::class]);

        // Politique de mot de passe : 12 caractères, casse mixte, chiffre ; non compromis hors tests
        Password::defaults(function () {
            $rule = Password::min(12)->mixedCase()->numbers();

            return $this->app->environment('testing', 'local') ? $rule : $rule->uncompromised();
        });

        // Limiteurs génériques des futurs formulaires (SECURITE_LOGIN §3) ; définis dès la phase 0
        RateLimiter::for('password-confirm', fn (Request $r) => Limit::perMinute(5)->by('pc:'.($r->user()?->id ?: $r->ip())));
        RateLimiter::for('invitation', fn (Request $r) => Limit::perMinute(10)->by('inv:'.$r->ip()));
        RateLimiter::for('admin-api', fn (Request $r) => Limit::perMinute(240)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('membership', fn (Request $r) => [Limit::perHour(5)->by($r->ip())]);
        RateLimiter::for('donation', fn (Request $r) => Limit::perHour(10)->by($r->ip()));
        RateLimiter::for('contact', fn (Request $r) => Limit::perHour(5)->by($r->ip()));
        RateLimiter::for('newsletter', fn (Request $r) => Limit::perHour(5)->by($r->ip()));
        RateLimiter::for('consent', fn (Request $r) => Limit::perHour(30)->by($r->ip()));
    }
}
