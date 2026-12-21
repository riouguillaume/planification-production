<?php

// Messages du courtier de réinitialisation des mots de passe (C11 : français).
// Le formulaire « mot de passe oublié » n'affiche pas « sent » ni « user » :
// il répond par un message unique (critère 7, PasswordResetLinkRequestedResponse).
//
// « user » est volontairement identique à « token » : le formulaire de
// nouveau mot de passe affiche ce message quand l'adresse saisie ne
// correspond à aucun compte ; un texte distinct révélerait l'existence du
// compte (P8, critère 7). Voir PasswordResetTest.

return [

    'reset' => 'Votre mot de passe a été réinitialisé. Connectez-vous avec votre nouveau mot de passe.',
    'sent' => 'Le lien de réinitialisation du mot de passe a été envoyé.',
    'throttled' => 'Veuillez patienter avant de réessayer.',
    'token' => 'Ce lien de réinitialisation est invalide ou a expiré.',
    'user' => 'Ce lien de réinitialisation est invalide ou a expiré.',

];
