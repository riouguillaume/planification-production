@if ($account->isAnonymized())
    Anonymisé
@elseif (! $account->isActive())
    Désactivé
@elseif (! $account->isActivated())
    En attente d'activation
@elseif ($account->two_factor_confirmed_at === null)
    Double authentification à configurer
@else
    Actif
@endif
