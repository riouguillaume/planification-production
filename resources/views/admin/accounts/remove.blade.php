@extends('layouts.app')

@section('title', 'Supprimer un compte')

@section('content')
    @php($deletes = $mode === App\Enums\AccountRemovalMode::Delete)

    {{-- [data-removal] est aussi montré dans une fenêtre depuis la page du compte (resources/js/dialogs.js). --}}
    <div class="carte max-w-xl">
        <div data-removal>
            <p class="mb-4">Compte : <strong class="break-words">{{ $account->fullName() }}</strong>, <span class="break-words">{{ $account->email }}</span> ({{ $account->role->label() }}).</p>

            <x-alerte type="alerte">
                @if ($deletes)
                    <p class="font-semibold">Ce compte sera supprimé définitivement.</p>
                    <p class="mt-1">Il n'a jamais été activé et n'a fait aucune action.</p>
                @else
                    <p class="font-semibold">Ce compte a un historique : il sera anonymisé, définitivement.</p>
                    <ul class="mt-1 list-disc pl-5">
                        <li>Son nom, son prénom et son adresse e-mail sont effacés.</li>
                        <li>Il est désactivé, ses sessions sont fermées, et il ne pourra pas être réactivé.</li>
                        <li>L'historique de ses actions est conservé sous « {{ App\Actions\Accounts\AnonymizeAccount::FIRST_NAME }} {{ App\Actions\Accounts\AnonymizeAccount::LAST_NAME }} ».</li>
                    </ul>
                @endif
                @if ($operations || $hrEntries)
                    @if ($operations)
                        <p class="mt-2">Planning : {{ $operations === 1 ? 'son opération est conservée' : "ses {$operations} opérations sont conservées" }}, mais son nom n'y apparaîtra plus, y compris pour les opérations à venir.</p>
                    @endif
                    @if ($hrEntries)
                        <p class="mt-2">Entrées RH : {{ $hrEntries === 1 ? 'son entrée (congé, absence…) est supprimée' : "ses {$hrEntries} entrées (congés, absences…) sont supprimées" }} définitivement, y compris à venir.</p>
                    @endif
                @elseif ($operations === 0)
                    <p class="mt-2">Planning : sa fiche de ressource humaine, sans opération ni entrée RH, sera supprimée.</p>
                @endif
            </x-alerte>

            @if (! $deletes && $account->isActive())
                <p class="mb-6 text-sm text-texte-discret">Si la personne fait toujours partie de l'entreprise, désactivez plutôt le compte : son nom reste visible et le compte peut être réactivé.</p>
            @endif

            <form method="POST" action="{{ route('admin.accounts.remove.store', $account) }}">
                @csrf
                <input type="hidden" name="mode" value="{{ $mode->value }}">

                <x-form.field name="email" type="email" label="Adresse e-mail du compte à supprimer" hint="À ressaisir pour confirmer." :value="is_string(old('email')) ? old('email') : null" required maxlength="255" autocomplete="off" />
                <x-form.field name="password" type="password" label="Votre mot de passe" required autocomplete="current-password" reveal="Afficher le mot de passe" />

                <div class="pied-formulaire">
                    <a href="{{ route('admin.accounts.show', $account) }}" class="bouton bouton-neutre" data-removal-cancel>Annuler</a>
                    <button type="submit" class="bouton bouton-destructif">{{ $deletes ? 'Supprimer définitivement' : 'Anonymiser définitivement' }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
