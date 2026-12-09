@php
    $fs = app(\App\Services\Forms\FormState::class);
    $amounts = \App\Services\Forms\FormGate::suggestedAmounts();
    $methods = collect((array) \App\Models\Setting::get('forms.donation_methods'))->pluck('label', 'key');
    if ($methods->isEmpty()) { $methods = collect(\App\Enums\PaymentMethod::cases())->mapWithKeys(fn ($m) => [$m->value => $m->label()]); }
    $funds = \App\Models\DonationFund::query()->where('is_active', true)->orderBy('position')->get();
    $choice = $fs->old('amount_choice', '');
    $err = fn ($k) => $fs->failed('donation') ? $fs->error($k) : null;
@endphp
<form class="mt-6 grid gap-5" action="{{ route('donation.store') }}" method="post" novalidate data-fm data-form="donation">
  <x-forms.head form="donation" />
  <div class="grid gap-5 sm:grid-cols-2">
    <x-forms.field form="donation" name="first_name" label="Prénom" required autocomplete="given-name" max="120" />
    <x-forms.field form="donation" name="last_name" label="Nom" required autocomplete="family-name" max="120" />
    <x-forms.field form="donation" name="email" label="Adresse e-mail" type="email" required autocomplete="email" inputmode="email" max="190" class="sm:col-span-2" />
  </div>
  <fieldset class="field">
    <legend class="text-lg font-extrabold">Comment souhaitez-vous payer votre don ? <span class="text-violet" aria-hidden="true">*</span><span class="sr-only">(obligatoire)</span></legend>
    <div class="mt-2 grid gap-3 sm:grid-cols-2" id="donation-payment_method">
      @foreach ($methods as $key => $label)
        <label class="choice"><input type="radio" name="payment_method" value="{{ $key }}" required @checked($fs->old('payment_method') === $key)> {{ $label }}</label>
      @endforeach
    </div>
    @if ($err('payment_method'))<p class="fm-err" id="donation-payment_method-err">{{ $err('payment_method') }}</p>@endif
  </fieldset>
  <fieldset class="field" data-amount>
    <legend class="text-lg font-extrabold">Montant du don en francs CFA (XOF) <span class="text-violet" aria-hidden="true">*</span><span class="sr-only">(obligatoire)</span></legend>
    @if ($amounts !== [])
      <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4" id="donation-amount_choice">
        @foreach ($amounts as $a)
          <label class="choice justify-center"><input type="radio" name="amount_choice" value="{{ $a }}" required @checked((string) $choice === (string) $a)> {{ number_format($a, 0, ',', "\u{202F}") }} XOF</label>
        @endforeach
        <label class="choice justify-center"><input type="radio" name="amount_choice" value="other" data-other aria-controls="donation-other" @checked($choice === 'other')> Autre</label>
      </div>
      @if ($err('amount_choice'))<p class="fm-err" id="donation-amount_choice-err">{{ $err('amount_choice') }}</p>@endif
    @endif
    <div class="field mt-3" id="donation-other" data-other-field @if ($amounts !== [] && $choice !== 'other') hidden @endif>
      <label for="donation-amount_custom">{{ $amounts === [] ? 'Montant du don' : 'Veuillez indiquer le montant personnalisé' }} (entier, en XOF)</label>
      <input class="input" id="donation-amount_custom" name="amount_custom" type="text" inputmode="numeric" autocomplete="off" value="{{ $fs->old('amount_custom') }}" aria-describedby="donation-amount_custom-hint{{ $err('amount_custom') ? ' donation-amount_custom-err' : '' }}" @if ($err('amount_custom')) aria-invalid="true" @endif>
      <p class="fm-hint" id="donation-amount_custom-hint">Montant entier, sans décimale (par exemple 10 000). Minimum {{ number_format(\App\Services\Forms\FormGate::minAmount(), 0, ',', "\u{202F}") }} XOF.</p>
      @if ($err('amount_custom'))<p class="fm-err" id="donation-amount_custom-err">{{ $err('amount_custom') }}</p>@endif
    </div>
  </fieldset>
  @if ($funds->count() > 1)
    <div class="field">
      <label for="donation-fund">Affecter mon don à</label>
      <select class="input" id="donation-fund" name="fund">
        @foreach ($funds as $f)<option value="{{ $f->slug }}" @selected($fs->old('fund', $funds->firstWhere('is_default', true)?->slug) === $f->slug)>{{ $f->name }}</option>@endforeach
      </select>
    </div>
  @endif
  <x-forms.field form="donation" name="how_heard" label="Comment avez-vous connu l’association ?" max="190" />
  <p class="fm-note">Ce formulaire n’effectue aucun paiement et ne demande aucune donnée bancaire : il enregistre votre intention de don. BESYP vous répond ensuite avec les coordonnées de paiement.</p>
  <x-forms.consent form="donation" />
  <p class="text-sm text-muted"><span class="text-violet" aria-hidden="true">*</span> Champs obligatoires.</p>
  <div><button class="btn btn-ink" type="submit" data-fm-submit>Faire un don maintenant</button></div>
</form>
