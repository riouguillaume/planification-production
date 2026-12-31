<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Accounts\RemoveAccount;
use App\Enums\AccountRemovalMode;
use App\Exceptions\AccountActionRefused;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RemoveAccountRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Suppression d'un compte, ou son anonymisation immédiate s'il a un
 * historique (P9 révisée, ADR 0015).
 */
class AccountRemovalController extends Controller
{
    public function create(User $account): View|RedirectResponse
    {
        Gate::authorize('remove', $account);

        if ($account->isAnonymized()) {
            return redirect()->route('admin.accounts.show', $account)
                ->withErrors([AccountActionRefused::ERROR_KEY => AccountActionRefused::alreadyAnonymized()->getMessage()]);
        }

        return view('admin.accounts.remove', [
            'account' => $account,
            'mode' => RemoveAccount::modeFor($account),
            'operations' => $account->person?->operations()->count(),
            'hrEntries' => $account->person?->hrEntries()->count(),
        ]);
    }

    public function store(RemoveAccountRequest $request, User $account, RemoveAccount $remove): RedirectResponse
    {
        try {
            $remove($account, $request->mode(), $request->user());
        } catch (AccountActionRefused $refusal) {
            if ($request->expectsJson()) {
                throw $refusal;
            }

            // Toujours la page de suppression, à jour de ce qui sera fait,
            // même si l'envoi vient de la fenêtre de la page du compte.
            return redirect()->route('admin.accounts.remove', $account)
                ->withErrors([AccountActionRefused::ERROR_KEY => $refusal->getMessage()]);
        }

        return $request->mode() === AccountRemovalMode::Delete
            ? redirect()->route('admin.accounts.index')->with('status', 'Compte supprimé.')
            : redirect()->route('admin.accounts.show', $account)->with('status', 'Compte anonymisé. Ses sessions ont été fermées.');
    }
}
