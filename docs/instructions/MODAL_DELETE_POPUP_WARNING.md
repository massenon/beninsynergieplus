# Suppression, popups d'avertissement et confirmations

## 1. Principes
- MD-01 Toute suppression passe par une **confirmation explicite** ; jamais de suppression au premier clic, jamais par lien GET.
- MD-02 Par défaut **suppression logique** (`SoftDeletes`) avec possibilité de restauration 30 jours (corbeille). La suppression définitive est réservée au super admin (`*.force_delete`) et exige la confirmation de mot de passe.
- MD-03 La confirmation décrit l'objet précis et la conséquence, en français clair : « Supprimer l'événement « Festival des Identités » ? Il ne sera plus visible sur le site. Vous pourrez le restaurer pendant 30 jours. ».
- MD-04 Bouton destructeur à droite, libellé verbal (« Supprimer l'événement »), couleur `alert` (#C8200E, texte blanc) ; bouton « Annuler » secondaire **focus initial** (le plus sûr est focalisé par défaut) ; Entrée n'exécute pas la suppression.
- MD-05 Le serveur est l'autorité : la confirmation front n'est qu'une UX ; l'action Livewire revérifie `authorize('delete', $model)` et l'état (ex. refus si le membre a des dons non reçus liés).
- MD-06 Journal obligatoire (qui, quoi, quand, motif s'il existe) ; un toast confirme (« Événement supprimé. » + bouton « Annuler » valable 8 s quand la suppression est logique).

## 2. Niveaux de gravité
| Niveau | Cas | Confirmation |
|---|---|---|
| 1 Faible, réversible | contenu brouillon, notification, filtre, média non utilisé | SweetAlert2 simple (Supprimer / Annuler) |
| 2 Moyen, réversible | événement/article publié, adhésion, message, don non reçu, FAQ | SweetAlert2 avec description des impacts (pages concernées) |
| 3 Fort | membre, don reçu, utilisateur, suppression en masse (> 1 élément) | **saisie du mot « SUPPRIMER »** (ou du nom de l'objet) pour activer le bouton |
| 4 Critique, irréversible | suppression définitive, purge, réinitialisation 2FA d'un tiers, changement de rôle super admin | saisie de confirmation + **mot de passe** (`password.confirm`) + journal + e-mail aux super admins |

## 3. Mise en œuvre
### 3.1 Module JS `confirm.js`
```js
let Swal;
export async function confirmAction({ title, html, confirmText = 'Supprimer', level = 1, phrase = null }) {
  Swal ??= (await import('sweetalert2')).default;
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const res = await Swal.fire({
    icon: 'warning', title, html, showCancelButton: true, focusCancel: true,
    confirmButtonText: confirmText, cancelButtonText: 'Annuler', reverseButtons: true,
    customClass: { popup: 'bsy-modal', confirmButton: 'btn btn-red', cancelButton: 'btn btn-line' },
    buttonsStyling: false, returnFocus: true, allowOutsideClick: false,
    showClass: reduce ? { popup: '' } : undefined, hideClass: reduce ? { popup: '' } : undefined,
    ...(phrase ? {
      input: 'text', inputLabel: `Pour confirmer, saisissez « ${phrase} »`,
      inputAttributes: { autocomplete: 'off', autocapitalize: 'off', 'aria-describedby': 'swal2-html-container' },
      preConfirm: (v) => v === phrase || Swal.showValidationMessage(`Saisissez exactement « ${phrase} ».`),
    } : {}),
  });
  return res.isConfirmed;
}
window.confirmAction = confirmAction;
```
### 3.2 Appel depuis Blade/Alpine (suppression d'une ligne)
```blade
<button type="button" class="btn btn-sm btn-line" 
  x-data
  x-on:click="confirmAction({ title: 'Supprimer l’événement « {{ e($event->title) }} » ?',
        html: 'Il ne sera plus visible sur le site. Restauration possible pendant 30 jours.',
        confirmText: 'Supprimer l’événement', level: 2 }).then(ok => ok && $wire.delete({{ $event->id }}))">
  <x-icon name="trash" /> <span class="sr-only md:not-sr-only">Supprimer</span><span class="sr-only"> {{ $event->title }}</span>
</button>
```
```php
public function delete(int $id, DeleteEvent $action): void
{
    $event = Event::findOrFail($id);
    $this->authorize('delete', $event);
    $action->handle($event, auth()->user());      // soft delete + activitylog
    $this->success(__('toasts.event.deleted'));
    $this->dispatch('record-deleted');
}
```
Remarque : le titre injecté dans un attribut doit être échappé pour JS (`@js()` ou `e()` + `addslashes`) ; préférer passer un id et lire le libellé dans un `data-*` pour éviter l'injection.

### 3.3 Suppression en masse
Barre d'actions : « Supprimer (N) ». Confirmation niveau 3 : liste des 5 premiers éléments + « et N-5 autres », saisie « SUPPRIMER N » ; plafond 100 par action ; exécution en file au-delà de 25 avec notification de fin.

### 3.4 Restauration / corbeille
Filtre « Corbeille » sur chaque liste (permission `*.delete`) ; actions « Restaurer » (toast direct, pas de confirmation) et « Supprimer définitivement » (niveau 4). Purge automatique des éléments supprimés depuis > 30 jours par `retention:purge` (journalisée).

### 3.5 Dépendances et blocages
Avant de proposer la suppression, la liste calcule les impacts (`withCount`) : membre avec dons liés, média utilisé dans N pages, catégorie contenant des articles, utilisateur auteur d'articles. Impact > 0 : la popup l'indique et la suppression est soit **bloquée** avec explication (« Cette catégorie contient 4 articles. Déplacez-les d'abord. »), soit proposée avec réattribution. Dernier super admin : bouton désactivé avec explication.

## 4. Autres popups d'avertissement
| Cas | Forme | Texte type |
|---|---|---|
| Quitter un formulaire modifié | SweetAlert2 `warning` : « Quitter sans enregistrer ? » | boutons « Rester » (focus), « Quitter sans enregistrer » |
| Session qui va se verrouiller | `alertdialog` à T-60 s | « Votre session va être verrouillée dans 60 s. » / « Rester connecté » |
| Publier du contenu avec champs `[À compléter]` | bloquant | « 3 champs sont à compléter. » (liste) / « Revenir au formulaire » |
| Dépublier une page liée au menu | avertissement | « Cette page est liée depuis le menu. » |
| Accepter une adhésion | confirmation simple | « Créer la fiche membre et envoyer l'e-mail de bienvenue ? » |
| Refuser une adhésion | modale de motif | motif interne obligatoire |
| Export de données personnelles | niveau 4 allégé | « Cet export contient des données personnelles. Il sera journalisé. » + mot de passe |

## 5. Accessibilité
SweetAlert2 : `role="dialog"` et `aria-modal` natifs, focus piégé, Échap = Annuler. Texte non coloré seul (icône + mot « Attention »). Le contenu doit être lisible à 390 px (boutons empilés, pleine largeur). Contraste du bouton rouge : #C8200E sur blanc = 5,9:1 environ (>= 4,5:1).

## 6. Critères d'acceptation
- Aucune route `GET` ne supprime ; test : `get('/administration/…/delete')` -> 404/405.
- Test Livewire : sans permission -> 403 ; avec impact bloquant -> refus et message.
- Test navigateur : « Annuler » focalisé à l'ouverture ; Entrée n'exécute pas ; niveau 3 : bouton inactif tant que la phrase est inexacte.
- Chaque suppression apparaît dans le journal ; la restauration fonctionne dans les 30 jours ; purge après 30 jours.
- Suppression d'un dernier super admin : impossible côté serveur.
