{{-- État d'un compte : icône et libellé (jamais la couleur seule). --}}
@php
    [$ton, $icone] = match (true) {
        $account->isAnonymized(), ! $account->isActive() => ['neutre', 'inactif'],
        ! $account->isActivated() => ['alerte', 'attente'],
        $account->two_factor_confirmed_at === null => ['alerte', 'telephone'],
        default => ['succes', 'succes'],
    };
@endphp
<span class="badge badge--{{ $ton }}"><x-icone :nom="$icone" class="size-4!" /><span>@include('admin.accounts.partials.state')</span></span>
