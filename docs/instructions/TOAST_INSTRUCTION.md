# Toasts (SweetAlert2)

Le toast est le retour **immédiat et éphémère** d'une action. SweetAlert2 sert aussi aux confirmations (MODAL_DELETE_POPUP_WARNING). Il est installé par npm (`npm i sweetalert2`), importé **dynamiquement** (chargé au premier usage) pour ne pas alourdir le bundle public ; aucun CDN.

## 1. Règles
- TI-01 Un seul point d'entrée : l'événement navigateur `toast` (Livewire `dispatch`) ou la fonction `window.toast()`. Jamais `Swal.fire` directement dans une vue.
- TI-02 Quatre types : `success`, `error`, `warning`, `info`. Titre court (<= 60 caractères) + message optionnel (<= 140).
- TI-03 Positions : admin `top-end` (haut droite) ; public (formulaires) `top` centré ; sur mobile (< 768 px) toujours `top`, largeur `calc(100vw - 32px)`.
- TI-04 Durées : `success` 4 s, `info` 5 s, `warning` 7 s, `error` : persistant jusqu'à fermeture (bouton « Fermer » 44 px). La durée est prolongée si le texte dépasse 80 caractères (+1 s/20 caractères). Survol et focus = pause (`timerProgressBarPause`).
- TI-05 Accessibilité : conteneur `role="status"` + `aria-live="polite"` pour success/info ; `role="alert"` + `aria-live="assertive"` pour error/warning ; le focus n'est PAS volé (`focusConfirm:false`, `returnFocus:false`, `toast:true`) ; bouton fermer étiqueté `aria-label="Fermer la notification"` ; touche Échap ferme. Les toasts ne sont jamais la seule trace d'une erreur de formulaire (les erreurs de champ restent affichées).
- TI-06 Couleurs sur les tokens : succès = `teal` (#0F8B6D) pastille + fond blanc, erreur = `alert` (#C8200E), avertissement = `sun` (#FFBE05, icône `ink`), info = `indigo` (#2B33C9). Fond blanc, texte `ink`, rayon 20 px, ombre `--shadow-soft`, police Montserrat. Contraste >= 4,5:1.
- TI-07 `prefers-reduced-motion` : animations remplacées par un fondu simple (classes `showClass`/`hideClass` neutres), barre de progression masquée.
- TI-08 Au plus 3 toasts visibles ; les suivants sont mis en file ; un message identique émis dans les 2 s est dédoublonné.
- TI-09 Messages en français, voix active, sans jargon : « Adhésion acceptée. », « Impossible d'enregistrer : vérifiez les champs en rouge. » ; jamais de message technique, de trace ou de « Erreur 500 ». Catalogue dans `lang/fr/toasts.php`.
- TI-10 Redirection : le toast survit à `wire:navigate` (voir §3).
- TI-11 Un toast d'erreur serveur inattendu inclut un identifiant de référence court (ex. `Réf. 7F3K`) corrélé aux journaux.

## 2. Mise en œuvre

### 2.1 Module JS (`resources/js/toast.js`)
```js
let Swal; const seen = new Map();
const load = async () => (Swal ??= (await import('sweetalert2')).default);
const ICON = { success: 'success', error: 'error', warning: 'warning', info: 'info' };
const TIMER = { success: 4000, info: 5000, warning: 7000, error: 0 };

export async function toast({ type = 'info', title, message = '', position }) {
  const key = type + title + message, now = Date.now();
  if (now - (seen.get(key) ?? 0) < 2000) return;
  seen.set(key, now);
  const S = await load();
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const mobile = matchMedia('(max-width: 767px)').matches;
  S.fire({
    toast: true, icon: ICON[type], title, text: message,
    position: mobile ? 'top' : (position ?? (document.body.dataset.zone === 'admin' ? 'top-end' : 'top')),
    timer: TIMER[type] ? TIMER[type] + Math.floor((title + message).length / 20) * 1000 : undefined,
    timerProgressBar: !reduce && !!TIMER[type], showConfirmButton: false,
    showCloseButton: true, closeButtonHtml: '<span aria-hidden="true">×</span>',
    didOpen: (el) => {
      el.setAttribute('role', type === 'error' || type === 'warning' ? 'alert' : 'status');
      el.querySelector('.swal2-close')?.setAttribute('aria-label', 'Fermer la notification');
      el.addEventListener('mouseenter', S.stopTimer); el.addEventListener('mouseleave', S.resumeTimer);
    },
    customClass: { popup: `bsy-toast bsy-toast--${type}` },
    showClass: reduce ? { popup: '' } : undefined, hideClass: reduce ? { popup: '' } : undefined,
  });
}
window.toast = toast;
// Livewire : $this->dispatch('toast', type: 'success', title: '…') arrive comme évènement window
window.addEventListener('toast', (e) => toast(e.detail));
```
Note : les évènements dispatchés par Livewire arrivent sur `window` avec `detail` = paramètres nommés (à vérifier en 4.4 au premier composant) ; n'enregistrer qu'UN écouteur pour éviter le doublon.

### 2.2 Style (`resources/css/toast.css`)
```css
.bsy-toast{border-radius:20px;box-shadow:var(--shadow-soft);font-family:var(--font-sans);color:var(--color-ink);padding:.9rem 1.1rem}
.bsy-toast--success .swal2-icon{color:var(--color-teal);border-color:var(--color-teal)}
.bsy-toast--error .swal2-icon{color:var(--color-alert);border-color:var(--color-alert)}
.bsy-toast--warning .swal2-icon{color:var(--color-ink);border-color:var(--color-sun)}
.bsy-toast--info .swal2-icon{color:var(--color-indigo);border-color:var(--color-indigo)}
.swal2-container.swal2-top,.swal2-container.swal2-top-end{z-index:2000} /* au-dessus des <dialog> via top layer : voir §4 */
```

### 2.3 Émission côté Livewire
```php
// app/Livewire/Concerns/WithToasts.php
trait WithToasts
{
    protected function toast(string $type, string $title, string $message = ''): void
    {
        $this->dispatch('toast', type: $type, title: $title, message: $message);
    }
    protected function success(string $t, string $m = ''): void { $this->toast('success', $t, $m); }
    protected function failure(string $t, string $m = ''): void { $this->toast('error', $t, $m); }
}
// usage
$this->success(__('toasts.application.accepted'));
```

## 3. Redirection et `wire:navigate`
Quand une action redirige (`redirectRoute(..., navigate: true)`), le dispatch serait perdu. Règle : avant la redirection, `session()->flash('toast', ['type'=>…,'title'=>…])` ; le layout contient

```blade
@if (session('toast'))
  <div x-data x-init="window.toast(@js(session('toast')))" hidden></div>
@endif
```
Ce bloc est dans le gabarit (rendu à chaque navigation), donc le message s'affiche sur la page d'arrivée. Pour la page de connexion après déconnexion : idem.

## 4. Toasts et `<dialog>` modal
Un `<dialog>` ouvert par `showModal()` est dans la « top layer » : un toast SweetAlert2 normal passerait derrière. Solution : SweetAlert2 reçoit l'option `target` = le dialog ouvert (`document.querySelector('dialog[open]') ?? 'body'`), ou on attache le conteneur de toast à `dialog[open]` au moment de l'émission. Test obligatoire : toast d'erreur émis pendant qu'une modale est ouverte reste visible.

## 5. Quand utiliser quoi
| Situation | Mécanisme |
|---|---|
| Enregistrement réussi, e-mail envoyé, copie effectuée | toast success |
| Erreur serveur inattendue ou échec réseau Livewire | toast error persistant + référence |
| Erreur de validation de champ | message sous le champ (+ résumé), jamais seulement un toast |
| Action irréversible | modale de confirmation (MODAL_DELETE_POPUP_WARNING) |
| Session va se verrouiller | modale `alertdialog` (THREESTEP TS-41) |
| Nouvel élément reçu pendant la session | notification (cloche), pas de toast |

## 6. Critères d'acceptation
- `grep -R "Swal.fire" resources/views resources/js` ne renvoie que `toast.js` et `confirm.js`.
- Test navigateur : un toast `success` disparaît en 4-5 s, un `error` reste jusqu'au clic, Échap le ferme, le focus reste sur l'élément précédent.
- Lecteur d'écran : le message est annoncé sans déplacer le focus.
- Poids : `sweetalert2` n'est pas dans le bundle d'entrée (chunk séparé chargé à la demande, <= 20 Ko gzip).
- Toast visible dans une modale ouverte ; toast visible après `wire:navigate` suite à un enregistrement.
