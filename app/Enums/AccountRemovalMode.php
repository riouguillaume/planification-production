<?php

namespace App\Enums;

/**
 * Suite donnée à la suppression d'un compte (ADR 0015).
 */
enum AccountRemovalMode: string
{
    // La ligne du compte disparaît.
    case Delete = 'delete';
    // La ligne reste, sans nom ni adresse e-mail.
    case Anonymize = 'anonymize';
}
