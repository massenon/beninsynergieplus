@props(['current'])
<nav aria-label="Mon compte" class="mb-6 flex flex-wrap gap-2">
    @foreach ([['profile', 'Profil et mot de passe', 'admin.account.profile'], ['sessions', 'Mes sessions', 'admin.account.sessions'], ['2fa', 'Double authentification', 'admin.two-factor.setup'], ['notifications', 'Notifications', 'admin.notifications.index']] as [$key, $label, $route])
        <a href="{{ route($route) }}" wire:navigate class="pill {{ $current === $key ? 'pill-on' : '' }}" @if ($current === $key) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
