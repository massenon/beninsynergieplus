<?php

declare(strict_types=1);

namespace App\Enums;

/** Types de sections (liste fermée, FRS §16). */
enum SectionType: string
{
    case PageHero = 'page_hero';
    case HeroSlider = 'hero_slider';
    case About = 'about';
    case Domains = 'domains';
    case AlertBand = 'alert_band';
    case Counters = 'counters';
    case MissionGrid = 'mission_grid';
    case GanhoAlert = 'ganho_alert';
    case EventsCards = 'events_cards';
    case Team = 'team';
    case Testimonials = 'testimonials';
    case Gallery = 'gallery';
    case Faq = 'faq';
    case Support = 'support';
    case ContactBand = 'contact_band';
    case TextColumns = 'text_columns';
    case CardsGrid = 'cards_grid';
    case Cta = 'cta';
    case Partners = 'partners';
    case ValuesList = 'values_list';
    case Pillars = 'pillars';
    case FormEmbed = 'form_embed';
    case RichText = 'rich_text';

    public function label(): string
    {
        return match ($this) {
            self::PageHero => 'En-tête de page',
            self::HeroSlider => 'Diaporama',
            self::About => 'À propos',
            self::Domains => 'Domaines',
            self::AlertBand => "Bandeau d'alerte",
            self::Counters => 'Chiffres',
            self::MissionGrid => 'Missions',
            self::GanhoAlert => 'Alerte GANHO',
            self::EventsCards => "Cartes d'événements",
            self::Team => 'Équipe',
            self::Testimonials => 'Témoignages',
            self::Gallery => 'Galerie',
            self::Faq => 'FAQ',
            self::Support => 'Soutien',
            self::ContactBand => 'Contact',
            self::TextColumns => 'Colonnes de texte',
            self::CardsGrid => 'Grille de cartes',
            self::Cta => "Appel à l'action",
            self::Partners => 'Partenaires',
            self::ValuesList => 'Valeurs',
            self::Pillars => 'Piliers',
            self::FormEmbed => 'Formulaire',
            self::RichText => 'Texte riche',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }
}
