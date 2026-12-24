{{-- Bandeau d'un compte : initiales, nom (titre de la page), adresse, rôle et état. --}}
<a href="{{ route('admin.accounts.index') }}" class="lien-retour"><x-icone nom="retour" class="size-4!" />Retour à la liste des comptes</a>

<header class="profil">
    <span class="profil__initiales" aria-hidden="true">{{ $account->initials() }}</span>
    <div class="profil__identite">
        <h1 class="profil__nom">{{ $account->fullName() }}</h1>
        <p class="profil__detail"><x-icone nom="courriel" class="size-4!" /><span class="sr-only">Adresse e-mail :</span><span class="break-all">{{ $account->email }}</span></p>
    </div>
    <div class="profil__etat">
        <span class="badge badge--neutre"><x-icone nom="administration" class="size-4!" /><span><span class="sr-only">Rôle : </span>{{ $account->role->label() }}</span></span>
        @include('admin.accounts.partials.badge')
        @if ($account->deactivated_at)
            <p class="profil__date">Désactivé le {{ $account->deactivated_at->timezone(config('app.display_timezone'))->format('d/m/Y à H:i') }}</p>
        @endif
    </div>
</header>
