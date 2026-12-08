# Modales, offcanvas et formulaires CRUD

## 1. Choix du conteneur
| Besoin | Conteneur |
|---|---|
| Créer / modifier un enregistrement court (<= 8 champs) : membre, catégorie, FAQ, témoignage, utilisateur, slide | **Modale** `<dialog>` 560 px |
| Formulaire long (événement) | Modale large 720 px (ou page dédiée si éditeur riche : article, page légale) |
| Consulter une fiche et agir : adhésion, don, message, entrée du journal | **Offcanvas** à droite |
| Confirmer une action simple ou destructive | Confirmation SweetAlert2 (MODAL_DELETE_POPUP_WARNING) |
| Refus / motif obligatoire | Modale courte avec champ requis |
| Confirmation de mot de passe | Modale `<livewire:admin.confirm-password />` |

## 2. Règles
- MC-01 Élément natif `<dialog>` ouvert par `showModal()` : piège de focus, Échap, `inert` du fond, rôle `dialog` fournis par le navigateur ; ajouter `aria-labelledby` (H2 de la modale) et `aria-describedby` si texte d'aide.
- MC-02 Focus : à l'ouverture, premier champ (ou titre si lecture) ; à la fermeture, retour au déclencheur (`$refs.trigger`/`data-return-focus`) ; le focus ne retombe jamais sur `body`.
- MC-03 Fermeture : bouton « Annuler » (secondaire), croix 44 px `aria-label="Fermer"`, Échap, clic sur le voile **uniquement si le formulaire n'est pas modifié** ; sinon confirmation « Abandonner les modifications ? ».
- MC-04 Scroll : corps de la modale défile (`max-height: calc(100dvh - 8rem)`), titre et pied collants ; `overscroll-behavior: contain` ; le fond ne défile pas (`body:has(dialog[open]){overflow:hidden}`).
- MC-05 État dans Livewire 4 : un composant `Admin\<Module>\Form` monté UNE fois par page, ouvert par événement (`$dispatch('open-form', {id: 12})`, `#[On('open-form')]`) ; `public ?int $recordId` `#[Locked]` ; `Form Object` pour les champs ; rechargement + `authorize()` à l'ouverture et à l'enregistrement ; `resetValidation()` + `reset()` à la fermeture.
- MC-06 Champs : mêmes `.input`, `.choice`, labels visibles, aide en `aria-describedby`, `required` + mention « obligatoire », `autocomplete`, `inputmode` ; `wire:model.blur` par défaut (validation à la sortie du champ), `wire:model.live.debounce` seulement pour aperçu/compteur ; jamais `live` sans debounce.
- MC-07 Validation : serveur obligatoire (`rules()` du Form Object) ; erreurs sous le champ (`aria-invalid="true"`, `aria-describedby` vers l'erreur `role="alert"` ou région live), résumé en tête de modale, focus sur le premier champ invalide à la soumission ; messages en français (`lang/fr/validation.php` + `attributes`).
- MC-08 Soumission : `wire:submit`, bouton primaire `wire:loading.attr="disabled"` + libellé « Enregistrement… » ; double clic neutralisé ; succès -> fermeture, toast `success`, rafraîchissement de la liste (`$dispatch('record-saved')` écouté par la table) ; échec -> modale reste ouverte, toast `error` si erreur serveur.
- MC-09 Créer : titre « Ajouter {objet} » ; Modifier : « Modifier {objet} » ; bouton primaire « Ajouter » / « Enregistrer » ; Dupliquer : copie préremplie, titre « Dupliquer {objet} ».
- MC-10 Concurrence : colonne `updated_at` vérifiée à l'enregistrement (propriété `#[Locked] $loadedAt`) ; conflit -> message « Cet élément a été modifié par {nom} à {heure}. Rechargez avant d'enregistrer. » avec bouton « Recharger les données ».
- MC-11 Journal : chaque création, modification, suppression est tracée (activitylog) avec les champs modifiés.
- MC-12 Envoi de fichiers : `WithFileUploads`, aperçu, types et poids vérifiés (5 Mo), champs `alt` ET `title` obligatoires pour toute image, barre de progression `wire:loading` / `x-on:livewire-upload-progress`.
- MC-13 Offcanvas : `<dialog>` positionné à droite (`margin-inline-start:auto; height:100dvh`), mêmes règles MC-01 à MC-04, contenu en sections (H3), boutons d'action en pied collant.
- MC-14 Mobile : plein écran (RESPONSIVE §3.8), pied collant, clavier ouvert : le champ actif reste visible (`scrollIntoView({block:'center'})`).
- MC-15 Réduit-mouvement : pas d'animation d'entrée ; sinon fondu 150 ms + translation 8 px.

## 3. Composant de base (Blade + Alpine)
```blade
{{-- components/admin/modal.blade.php --}}
@props(['name', 'title', 'size' => 'md'])
<dialog x-data="{ show: false, dirty: false }"
        x-on:open-modal.window="if ($event.detail.name === '{{ $name }}') { show = true; $el.showModal(); $nextTick(() => $el.querySelector('[data-autofocus]')?.focus()) }"
        x-on:close-modal.window="if (!$event.detail || $event.detail.name === '{{ $name }}') { show = false; $el.close() }"
        x-on:cancel.prevent="dirty ? $dispatch('confirm-discard', {name: '{{ $name }}'}) : $el.close()"
        x-on:close="$dispatch('modal-closed', {name: '{{ $name }}'})"
        aria-labelledby="{{ $name }}-title"
        class="dlg dlg--{{ $size }}">
  <header class="dlg__head">
    <h2 id="{{ $name }}-title">{{ $title }}</h2>
    <button type="button" class="dlg__x" aria-label="Fermer" x-on:click="$el.closest('dialog').dispatchEvent(new Event('cancel',{cancelable:true}))">
      <x-icon name="x" />
    </button>
  </header>
  <div class="dlg__body" x-on:input="dirty = true">{{ $slot }}</div>
  @isset($footer)<footer class="dlg__foot">{{ $footer }}</footer>@endisset
</dialog>
```
```php
// app/Livewire/Admin/Members/Form.php
class Form extends Component
{
    use WithToasts;
    public MemberForm $form;
    #[Locked] public ?int $recordId = null;
    #[Locked] public ?string $loadedAt = null;

    #[On('open-member-form')]
    public function open(?int $id = null): void
    {
        $member = $id ? Member::findOrFail($id) : new Member;
        $this->authorize($id ? 'update' : 'create', $member);
        $this->recordId = $id; $this->loadedAt = $member->updated_at?->toIso8601String();
        $this->form->fill($member);
        $this->resetValidation();
        $this->dispatch('open-modal', name: 'member-form');
    }

    public function save(SaveMember $action): void
    {
        $member = $this->recordId ? Member::findOrFail($this->recordId) : new Member;
        $this->authorize($this->recordId ? 'update' : 'create', $member);
        if ($member->exists && $member->updated_at?->toIso8601String() !== $this->loadedAt) {
            $this->addError('form.conflict', __('crud.conflict')); return;
        }
        $data = $this->form->validate();
        $action->handle($member, $data);
        $this->dispatch('close-modal', name: 'member-form');
        $this->dispatch('record-saved');
        $this->success($this->recordId ? __('toasts.member.updated') : __('toasts.member.created'));
    }
}
```
Déclencheur : `<x-ui.button wire:click="$dispatch('open-member-form', { id: {{ $m->id }} })">Modifier</x-ui.button>`.

## 4. Formulaire CRUD : recette par module
Pour chaque module : liste (table) -> bouton « Ajouter » (permission `create`) -> modale -> `save` -> toast + liste mise à jour ; ligne : « Voir » (offcanvas) / « Modifier » (modale) / « Dupliquer » (si pertinent) / « Supprimer » (confirmation). Champs, règles et permissions par module : ARCHITECTURE B6-B19, ROLES_ET_PERMISSIONS. Pour tout CRUD, fournir : Form Object, Action, Policy, Form Request équivalent par `rules()`, test Livewire (validation, autorisation, succès, conflit), clés de langue.

## 5. Critères d'acceptation
- Test navigateur : ouverture -> focus dans la modale ; Tab ne sort pas ; Échap ferme (ou confirme si modifié) ; focus revient au bouton.
- Un utilisateur sans `members.update` reçoit 403 en rejouant l'action Livewire manuellement.
- Soumettre vide : erreurs sous chaque champ requis, focus sur le premier, modale ouverte.
- Deux onglets : modification concurrente détectée (message de conflit).
- Axe : 0 violation dans la modale ouverte.
- Toast d'enregistrement visible AU-DESSUS de la modale (TOAST §4) ou après fermeture.
