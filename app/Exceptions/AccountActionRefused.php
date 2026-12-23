<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refus métier d'une action de gestion des comptes (règle des deux super
 * administrateurs, compte anonymisé, lien renvoyé trop tôt...).
 *
 * Le message est destiné à l'utilisateur, en français. La réponse est
 * produite ici pour que les contrôleurs n'aient pas à intercepter
 * l'exception : retour au formulaire avec le message, ou 422 en JSON.
 */
class AccountActionRefused extends RuntimeException
{
    public const ERROR_KEY = 'account';

    private bool $accountIsMissing = false;

    public static function superAdminQuorum(): self
    {
        return new self('Action refusée : au moins deux super administrateurs actifs (compte activé et double authentification configurée) sont requis.');
    }

    /**
     * M3 : la double authentification effacée, le super administrateur ne
     * compte plus parmi les actifs (Q1) jusqu'à sa reconfiguration.
     */
    public static function superAdminQuorumForTwoFactorReset(): self
    {
        return new self('Réinitialisation refusée : sans double authentification, ce super administrateur ne compterait plus '
            .'parmi les actifs, et au moins deux super administrateurs actifs (compte activé et double authentification '
            .'configurée) sont requis.');
    }

    public static function anonymized(): self
    {
        return new self('Ce compte a été anonymisé et ne peut pas être réactivé. Créez un nouveau compte.');
    }

    public static function anonymizedNotEditable(): self
    {
        return new self('Ce compte a été anonymisé : ses données ne peuvent plus être modifiées. Créez un nouveau compte si nécessaire.');
    }

    /**
     * Compte supprimé entre-temps (ADR 0015) : retour à la liste, sa page
     * n'existant plus.
     */
    public static function missing(): self
    {
        $refusal = new self("Ce compte n'existe plus.");
        $refusal->accountIsMissing = true;

        return $refusal;
    }

    public static function alreadyAnonymized(): self
    {
        return new self('Ce compte est déjà anonymisé.');
    }

    public static function removalOutdated(): self
    {
        return new self('La situation du compte a changé : vérifiez ce qui sera fait, puis confirmez de nouveau.');
    }

    public static function alreadyDeactivated(): self
    {
        return new self('Ce compte est déjà désactivé.');
    }

    public static function accountDeactivated(): self
    {
        return new self('Ce compte est désactivé.');
    }

    public static function notActivated(): self
    {
        return new self("Ce compte n'est pas encore activé : renvoyez plutôt le lien d'activation.");
    }

    public static function notDeactivated(): self
    {
        return new self("Ce compte n'est pas désactivé.");
    }

    public static function alreadyActivated(): self
    {
        return new self('Ce compte est déjà activé : aucun lien d\'activation ne peut être envoyé.');
    }

    public static function activationLinkThrottled(): self
    {
        return new self('Un lien d\'activation vient d\'être envoyé à ce compte. Réessayez dans une minute.');
    }

    public static function sameRole(): self
    {
        return new self('Le compte a déjà ce rôle.');
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return ($this->accountIsMissing ? redirect()->route('admin.accounts.index') : back())->withErrors([self::ERROR_KEY => $this->getMessage()]);
    }
}
