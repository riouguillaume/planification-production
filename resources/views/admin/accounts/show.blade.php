@extends('layouts.app')

@section('title', $account->fullName())
@section('hide-page-title', 'oui')

{{--
    Page d'un compte : bandeau, puis réglages en lignes (resources/css/account.css).
    Les droits viennent de UserPolicy ; les règles d'état sont celles des
    actions métier, qui les revérifient.
--}}
@section('content')
    @php
        $actor = auth()->user();
        $isSelf = $actor->is($account);
        $isOpen = $account->isActivated() && $account->isActive();

        $canUpdate = $actor->can('update', $account);
        $canChangeRole = $actor->can('changeRole', $account);
        $canResend = ! $account->isActivated() && $account->isActive() && $actor->can('resendActivation', $account);
        $canCloseSessions = $isOpen && $actor->can('closeSessions', $account);
        $canResetTwoFactor = $isOpen && $actor->can('resetTwoFactor', $account);
        $canDeactivate = $account->isActive() && $actor->can('deactivate', $account);
        $canReactivate = ! $account->isActive() && ! $account->isAnonymized() && $actor->can('reactivate', $account);
        $canRemove = ! $account->isAnonymized() && $actor->can('remove', $account);

        $roleDescriptions = [
            'super_admin' => 'Tous les comptes et leurs rôles, import des OF et journal.',
            'admin' => 'Comptes « Utilisateur », import des OF et journal.',
            'user' => 'Planification et paramétrage, sans administration.',
        ];
    @endphp

    @include('admin.accounts.partials.profile')

    @if ($canUpdate || $canChangeRole || $canResend || $canCloseSessions || $canResetTwoFactor)
        <div class="carte reglages">
            @if ($canUpdate || $canChangeRole)
                <section class="reglages__section" aria-labelledby="profil-titre">
                    <div class="reglages__intro">
                        <h2 id="profil-titre" class="reglages__titre">Profil</h2>
                        <p>Identité et droits dans l'application.</p>
                    </div>
                    <div>
                        @if ($canUpdate)
                            <x-action-row icone="personne" titre="Identité et adresse e-mail">
                                Nom : {{ $account->last_name }}. Prénom : {{ $account->first_name }}.
                                <x-slot:action>
                                    <a href="{{ route('admin.accounts.edit', $account) }}" class="bouton bouton-neutre"><x-icone nom="crayon" class="size-4!" />Modifier<span class="sr-only"> le nom, le prénom ou l'adresse e-mail</span></a>
                                </x-slot:action>
                            </x-action-row>
                        @endif

                        @if ($canChangeRole)
                            <x-action-row icone="administration" titre="Rôle">
                                Détermine les pages et les actions accessibles.
                                <x-slot:suite>
                                    <form method="POST" action="{{ route('admin.accounts.role.update', $account) }}">
                                        @csrf
                                        @method('PUT')
                                        <fieldset @error('role') aria-describedby="role-erreur" @enderror>
                                            <legend class="sr-only">Rôle du compte</legend>
                                            <div class="choix-role">
                                                @foreach (App\Enums\Role::cases() as $role)
                                                    <label class="tuile tuile--role">
                                                        <input type="radio" name="role" value="{{ $role->value }}" class="tuile__radio" required
                                                            aria-describedby="role-{{ $role->value }}-aide" @checked(old('role', $account->role->value) === $role->value)>
                                                        <span class="tuile__rond"><x-icone nom="coche" class="tuile__coche size-3!" /></span>
                                                        <span class="min-w-0">
                                                            <span class="tuile__texte">{{ $role->label() }}</span>
                                                            <span id="role-{{ $role->value }}-aide" class="tuile__aide" aria-hidden="true">{{ $roleDescriptions[$role->value] }}</span>
                                                        </span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            @error('role')
                                                <x-form.error id="role-erreur" :message="$message" />
                                            @enderror
                                        </fieldset>
                                        <button type="submit" class="bouton bouton-neutre mt-3">Changer le rôle</button>
                                    </form>
                                </x-slot:suite>
                            </x-action-row>
                        @endif
                    </div>
                </section>
            @endif

            @if ($canResend || $canCloseSessions || $canResetTwoFactor)
                <section class="reglages__section" aria-labelledby="acces-titre">
                    <div class="reglages__intro">
                        <h2 id="acces-titre" class="reglages__titre">Accès et sécurité</h2>
                        <p>Connexion, appareils et double authentification.</p>
                    </div>
                    <div>
                        @if ($canResend)
                            <x-action-row icone="courriel" titre="Lien d'activation">
                                Envoie un nouveau lien, valable 72 heures. Le précédent ne fonctionnera plus.
                                <x-slot:action>
                                    <form method="POST" action="{{ route('admin.accounts.activation-link.store', $account) }}">
                                        @csrf
                                        <button type="submit" class="bouton bouton-neutre">Renvoyer le lien<span class="sr-only"> d'activation</span></button>
                                    </form>
                                </x-slot:action>
                            </x-action-row>
                        @endif

                        @if ($canCloseSessions)
                            <x-action-row icone="ordinateur" titre="Sessions ouvertes">
                                {{ $isSelf ? 'Déconnecte vos autres appareils ; cette session reste ouverte.' : 'Déconnecte le compte de tous ses appareils.' }}
                                <x-slot:action>
                                    <form method="POST" action="{{ route('admin.accounts.sessions.destroy', $account) }}"
                                        data-confirm="Confirmer la fermeture des sessions de ce compte ?"
                                        data-confirm-title="Fermer les sessions" data-confirm-label="Fermer les sessions">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="bouton bouton-neutre">Fermer les sessions</button>
                                    </form>
                                </x-slot:action>
                            </x-action-row>
                        @endif

                        @if ($canResetTwoFactor)
                            <x-action-row icone="telephone" titre="Double authentification">
                                La réinitialisation invalide aussi le mot de passe et ferme les sessions ; un lien est envoyé pour en choisir un nouveau.
                                <x-slot:action>
                                    <form method="POST" action="{{ route('admin.accounts.two-factor.reset', $account) }}"
                                        data-confirm="Confirmer la réinitialisation de la double authentification de ce compte ? Son mot de passe sera aussi invalidé et ses sessions fermées."
                                        data-confirm-title="Réinitialiser la double authentification" data-confirm-label="Réinitialiser" data-confirm-danger>
                                        @csrf
                                        <button type="submit" class="bouton bouton-neutre">Réinitialiser<span class="sr-only"> la double authentification</span></button>
                                    </form>
                                </x-slot:action>
                            </x-action-row>
                        @endif
                    </div>
                </section>
            @endif
        </div>
    @endif

    @if ($canDeactivate || $canReactivate || $canRemove)
        <section class="carte reglages reglages--sensible" aria-labelledby="sensible-titre">
            <div class="reglages__section">
                <div class="reglages__intro">
                    <h2 id="sensible-titre" class="reglages__titre"><x-icone nom="alerte" />Actions sensibles</h2>
                    <p>Accès du compte à l'application et données personnelles.</p>
                </div>
                <div>
                    @if ($canDeactivate)
                        <x-action-row icone="compte-bloque" titre="Désactiver le compte">
                            Réversible. Bloque la connexion et ferme les sessions ; le compte est anonymisé s'il reste désactivé 12 mois.
                            <x-slot:action>
                                <form method="POST" action="{{ route('admin.accounts.deactivate', $account) }}"
                                    data-confirm="Confirmer la désactivation de ce compte ?"
                                    data-confirm-title="Désactiver le compte" data-confirm-label="Désactiver">
                                    @csrf
                                    <button type="submit" class="bouton bouton-neutre">Désactiver<span class="sr-only"> le compte</span></button>
                                </form>
                            </x-slot:action>
                        </x-action-row>
                    @endif

                    @if ($canReactivate)
                        <x-action-row icone="retablir" titre="Réactiver le compte">
                            {{ $account->isActivated() ? 'Le compte pourra de nouveau se connecter.' : "Le compte n'a jamais été activé : renvoyez ensuite un lien d'activation." }} Sans réactivation, il est anonymisé 12 mois après sa désactivation.
                            <x-slot:action>
                                <form method="POST" action="{{ route('admin.accounts.reactivate', $account) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="bouton bouton-neutre">Réactiver<span class="sr-only"> le compte</span></button>
                                </form>
                            </x-slot:action>
                        </x-action-row>
                    @endif

                    @if ($canRemove)
                        <x-action-row icone="corbeille" titre="Supprimer le compte" class="ligne-action--danger">
                            Définitif. Le compte est supprimé, ou anonymisé s'il a un historique. Adresse e-mail et mot de passe demandés.
                            <x-slot:action>
                                <a href="{{ route('admin.accounts.remove', $account) }}" class="bouton bouton-destructif" data-removal-link>Supprimer…<span class="sr-only"> le compte</span></a>
                            </x-slot:action>
                        </x-action-row>
                    @endif
                </div>
            </div>
        </section>
    @endif

    @unless ($canUpdate || $canChangeRole || $canRemove)
        <p class="carte">Vous pouvez consulter ce compte, pas le modifier : seul un super administrateur le peut.</p>
    @endunless
@endsection
