<?php

namespace App\Enums;

/**
 * Événements du journal d'audit (P10, Q4, R3, R5, R7, R8, R9, Q8).
 * Les valeurs sont stockées dans audit_logs.event et ne doivent pas être traduites.
 *
 * Interdit dans le journal : mot de passe, jeton, secret ou code TOTP,
 * code de secours, remember_token.
 */
enum AuditEvent: string
{
    // P10. Une reconnexion par « Rester connecté » est une connexion réussie
    // portant metadata.remembered = true (R9, « session prolongée »).
    case LoginSucceeded = 'auth.login_succeeded';
    // P10. Motif éventuel dans metadata.reason (mot de passe, code TOTP...).
    case LoginFailed = 'auth.login_failed';
    case TwoFactorEnabled = 'two_factor.enabled';
    case TwoFactorReset = 'two_factor.reset';
    case UserCreated = 'user.created';
    case UserDeactivated = 'user.deactivated';
    case UserRoleChanged = 'user.role_changed';

    // Q4
    case UserActivated = 'user.activated';
    case PasswordReset = 'auth.password_reset';
    case RecoveryCodeUsed = 'two_factor.recovery_code_used';
    case SessionsClosed = 'user.sessions_closed';
    case InstallationCompleted = 'installation.completed';
    case ActivationLinkResent = 'user.activation_link_resent';

    // R3 : modification du nom, du prénom ou de l'e-mail.
    case UserUpdated = 'user.updated';

    // R5 : mot de passe invalidé après une réinitialisation du TOTP.
    case PasswordInvalidated = 'user.password_invalidated';

    // R8
    case PasswordChanged = 'auth.password_changed';
    case RecoveryCodesRegenerated = 'two_factor.recovery_codes_regenerated';

    // Q8
    case UserReactivated = 'user.reactivated';

    // Suppression d'un compte (ADR 0015). Supprimé : pas de compte concerné,
    // metadata id, label (« Compte n° X »), role. Anonymisé : metadata id.
    case UserDeleted = 'user.deleted';
    case UserAnonymized = 'user.anonymized';

    // Blocage temporaire après trop d'échecs (P6, C4, R2), sur le mot de
    // passe ou le code TOTP (metadata.reason). Prévu par la conception § 2.5.
    case Lockout = 'auth.lockout';

    // Mot de passe d'un compte déjà connecté refusé (S4, 2026-12-23). Auteur
    // nul (non prouvé) ; metadata.source : confirmation, changement de mot de
    // passe ou suppression d'un compte.
    case PasswordCheckFailed = 'auth.password_check_failed';

    // Paramétrage de la planification (spécification 002, lot A : A2,
    // E16 ter, QA13). Pas de compte concerné ; metadata : id, label et,
    // pour une modification, <champ>.old / <champ>.new des seuls champs
    // modifiés. L'archivage d'un type utilisé (A-12) est avancé au lot C
    // (QC30, C-42).
    case OperationTypeCreated = 'operation_type.created';
    case OperationTypeUpdated = 'operation_type.updated';
    case OperationTypeDeleted = 'operation_type.deleted';
    case OperationTypeArchived = 'operation_type.archived';
    case OperationTypeRestored = 'operation_type.restored';
    case PersonCreated = 'person.created';
    case PersonUpdated = 'person.updated';
    case PersonDeleted = 'person.deleted';
    // Doublons (LR9, LR10, ADR 0014). metadata : id, label ; pour une fusion,
    // merged_into (« Personne n° X ») et moved_operations.
    case PersonLinked = 'person.linked';
    case PersonMerged = 'person.merged';
    case MachineCreated = 'machine.created';
    case MachineUpdated = 'machine.updated';
    case MachineDeleted = 'machine.deleted';

    // OF (spécification 002, lot C : E16 ter, QC31, C-31). Pas de compte
    // concerné ; metadata : id, label (numéro) et, pour une modification,
    // <champ>.old / <champ>.new des seuls champs modifiés ; pour une
    // suppression, deleted_operations. L'ordre des lignes n'est pas
    // journalisé (QC31).
    case ManufacturingOrderCreated = 'manufacturing_order.created';
    case ManufacturingOrderUpdated = 'manufacturing_order.updated';
    case ManufacturingOrderCompleted = 'manufacturing_order.completed';
    case ManufacturingOrderReopened = 'manufacturing_order.reopened';
    case ManufacturingOrderDeleted = 'manufacturing_order.deleted';

    // Import depuis Altior (spécification 003, R19) : une seule entrée par
    // import ; metadata : created, updated, unchanged, ignored (nombres
    // seulement, jamais de numéro, de client ni de nom de fichier).
    case ManufacturingOrdersImported = 'manufacturing_order.imported';

    // Opérations (spécification 002, lot D : LD9, D-12). Pas de compte
    // concerné ; metadata : id, manufacturing_order_number, operation_type,
    // period (libellé lisible, App\Support\HalfDay::periodLabel) et, pour
    // une modification, old_period / new_period à la place de period. La
    // suppression d'un OF reste une seule entrée (C-31).
    case OperationCreated = 'operation.created';
    case OperationUpdated = 'operation.updated';
    case OperationDeleted = 'operation.deleted';

    // Catégories RH (section 21, LK1, LK8) : comme les types d'opérations.
    case HrCategoryCreated = 'hr_category.created';
    case HrCategoryUpdated = 'hr_category.updated';
    case HrCategoryDeleted = 'hr_category.deleted';
    case HrCategoryArchived = 'hr_category.archived';
    case HrCategoryRestored = 'hr_category.restored';

    // Entrées RH (LK8). metadata : period, ou old_period / new_period, et
    // category = « changed ». Jamais la personne, la catégorie ni l'identifiant
    // de l'entrée, qui permettrait de les retrouver.
    case HrEntryCreated = 'hr_entry.created';
    case HrEntryUpdated = 'hr_entry.updated';
    case HrEntryDeleted = 'hr_entry.deleted';
    // Purge des entrées anciennes (LK12) : une seule entrée par exécution, sans
    // auteur ; metadata : purged_entries (nombre total) et retention_months.
    case HrEntriesPurged = 'hr_entry.purged';

    public function label(): string
    {
        return match ($this) {
            self::LoginSucceeded => 'Connexion réussie',
            self::LoginFailed => 'Connexion échouée',
            self::TwoFactorEnabled => 'Double authentification activée',
            self::TwoFactorReset => 'Double authentification réinitialisée',
            self::UserCreated => 'Compte créé',
            self::UserDeactivated => 'Compte désactivé',
            self::UserRoleChanged => 'Rôle modifié',
            self::UserActivated => 'Compte activé',
            self::PasswordReset => 'Mot de passe réinitialisé',
            self::RecoveryCodeUsed => 'Code de secours utilisé',
            self::SessionsClosed => 'Sessions fermées',
            self::InstallationCompleted => 'Page d\'installation utilisée',
            self::ActivationLinkResent => 'Lien d\'activation renvoyé',
            self::UserUpdated => 'Compte modifié',
            self::PasswordInvalidated => 'Mot de passe invalidé',
            self::PasswordChanged => 'Mot de passe modifié',
            self::RecoveryCodesRegenerated => 'Codes de secours régénérés',
            self::UserReactivated => 'Compte réactivé',
            self::UserDeleted => 'Compte supprimé',
            self::UserAnonymized => 'Compte anonymisé',
            self::Lockout => 'Tentatives temporairement bloquées',
            self::PasswordCheckFailed => 'Mot de passe refusé (compte connecté)',
            self::OperationTypeCreated => 'Type d\'opération créé',
            self::OperationTypeUpdated => 'Type d\'opération modifié',
            self::OperationTypeDeleted => 'Type d\'opération supprimé',
            self::OperationTypeArchived => 'Type d\'opération archivé',
            self::OperationTypeRestored => 'Type d\'opération rétabli',
            self::PersonCreated => 'Personne créée',
            self::PersonUpdated => 'Personne modifiée',
            self::PersonDeleted => 'Personne supprimée',
            self::PersonLinked => 'Personne liée à un compte',
            self::PersonMerged => 'Personne fusionnée',
            self::MachineCreated => 'Machine créée',
            self::MachineUpdated => 'Machine modifiée',
            self::MachineDeleted => 'Machine supprimée',
            self::ManufacturingOrderCreated => 'OF créé',
            self::ManufacturingOrderUpdated => 'OF modifié',
            self::ManufacturingOrderCompleted => 'OF terminé',
            self::ManufacturingOrderReopened => 'OF rouvert',
            self::ManufacturingOrderDeleted => 'OF supprimé',
            self::ManufacturingOrdersImported => 'OF importés',
            self::OperationCreated => 'Opération créée',
            self::OperationUpdated => 'Opération modifiée',
            self::OperationDeleted => 'Opération supprimée',
            self::HrCategoryCreated => 'Catégorie RH créée',
            self::HrCategoryUpdated => 'Catégorie RH modifiée',
            self::HrCategoryDeleted => 'Catégorie RH supprimée',
            self::HrCategoryArchived => 'Catégorie RH archivée',
            self::HrCategoryRestored => 'Catégorie RH rétablie',
            self::HrEntryCreated => 'Entrée RH créée',
            self::HrEntryUpdated => 'Entrée RH modifiée',
            self::HrEntryDeleted => 'Entrée RH supprimée',
            self::HrEntriesPurged => 'Entrées RH anciennes purgées',
        };
    }
}
