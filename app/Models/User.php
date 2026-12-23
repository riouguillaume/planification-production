<?php

namespace App\Models;

use App\Enums\Role;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * Compte utilisateur (spécification 001, docs/DATABASE.md).
 *
 * Le rôle et les dates (activation, désactivation, anonymisation, TOTP) ne
 * sont pas assignables en masse : ils ne changent que par des actions métier.
 *
 * @property int $id
 * @property string $last_name
 * @property string $first_name
 * @property string $email
 * @property Role $role
 * @property string|null $password
 * @property Carbon|null $activated_at
 * @property Carbon|null $deactivated_at
 * @property int|null $deactivated_by
 * @property Carbon|null $anonymized_at
 * @property Carbon|null $two_factor_confirmed_at
 * @property Carbon|null $remember_token_issued_at
 */
#[Fillable(['last_name', 'first_name', 'email'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'password' => 'hashed',
            'activated_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'anonymized_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'remember_token_issued_at' => 'datetime',
        ];
    }

    /**
     * Demande de nouveau jeton « Rester connecté » à la prochaine connexion
     * de cette instance (M1). Indicateur en mémoire seulement, jamais
     * enregistré en base.
     */
    private bool $rememberTokenRenewalRequested = false;

    /**
     * M1 : une connexion réussie avec « Rester connecté » coché recrée le
     * jeton, pour que les 30 jours (D4) partent de cette connexion. Effet
     * accepté : « Rester connecté » est annulé sur les autres appareils.
     *
     * Le garde de session ne recrée le jeton que s'il est vide
     * (SessionGuard::ensureRememberTokenIsSet) : getRememberToken()
     * répond donc « aucun jeton » jusqu'au prochain setRememberToken().
     * À appeler juste avant la connexion, une fois les identifiants
     * vérifiés : sans connexion, l'indicateur reste sans effet.
     */
    public function renewRememberTokenAtLogin(): void
    {
        $this->rememberTokenRenewalRequested = true;
    }

    /**
     * Chaque nouveau jeton « Rester connecté » (connexion, déconnexion,
     * fermeture des sessions) note sa date d'émission (D4).
     *
     * @param  string  $value
     */
    public function setRememberToken(#[\SensitiveParameter] $value): void
    {
        parent::setRememberToken($value);

        $this->remember_token_issued_at = now();
        $this->rememberTokenRenewalRequested = false;
    }

    /**
     * Un jeton « Rester connecté » émis il y a plus de 30 jours (durée du
     * garde web) n'est plus reconnu, même si le navigateur présente encore
     * son cookie (D4, critère 25). Laravel en émet alors un nouveau à la
     * connexion suivante avec « Rester connecté ».
     *
     * Le jeton étant commun à tous les appareils du compte, la durée court
     * depuis son émission, c'est-à-dire depuis la dernière connexion avec
     * « Rester connecté » (M1), et non depuis la pose de chaque cookie.
     */
    public function getRememberToken(): ?string
    {
        if ($this->rememberTokenRenewalRequested) {
            return null;
        }

        $lifetimeMinutes = (int) config('auth.guards.web.remember');

        if ($this->remember_token_issued_at === null
            || $this->remember_token_issued_at->lt(now()->subMinutes($lifetimeMinutes))) {
            return null;
        }

        return parent::getRememberToken();
    }

    /**
     * L'adresse est enregistrée en minuscules (cohérence avec la clé de
     * limitation des tentatives de Fortify et l'unicité en base).
     *
     * @return Attribute<string, string>
     */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (string $value) => Str::lower(trim($value)));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function deactivatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deactivated_by');
    }

    /**
     * Ressource humaine liée au compte (ADR 0014).
     *
     * @return HasOne<Person, $this>
     */
    public function person(): HasOne
    {
        return $this->hasOne(Person::class);
    }

    /**
     * Libellé du compte dans le journal une fois supprimé : son numéro (ADR 0015).
     */
    public function auditLabel(): string
    {
        return "Compte n° {$this->id}";
    }

    public function fullName(): string
    {
        return $this->first_name.' '.$this->last_name;
    }

    /**
     * Initiales du prénom et du nom, en majuscules (pastille du menu).
     */
    public function initials(): string
    {
        return Str::upper(Str::substr($this->first_name, 0, 1).Str::substr($this->last_name, 0, 1));
    }

    /**
     * Le compte a été activé par son titulaire (mot de passe choisi).
     */
    public function isActivated(): bool
    {
        return $this->activated_at !== null;
    }

    /**
     * Le compte n'est pas désactivé.
     */
    public function isActive(): bool
    {
        return $this->deactivated_at === null;
    }

    /**
     * Le compte peut se connecter : activé, non désactivé, avec un mot de passe.
     */
    public function canAuthenticate(): bool
    {
        return $this->isActivated() && $this->isActive() && $this->password !== null;
    }

    /**
     * Comptes qui peuvent se connecter : même règle que canAuthenticate().
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function authenticatable(Builder $query): void
    {
        $query->whereNotNull('activated_at')
            ->whereNull('deactivated_at')
            ->whereNotNull('password');
    }

    /**
     * E-mail « mot de passe oublié » rédigé pour le projet, en français (C11).
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function hasConfirmedTwoFactor(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SuperAdmin;
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isAnonymized(): bool
    {
        return $this->anonymized_at !== null;
    }

    /**
     * Super administrateur compté dans la règle des deux (C7, critère 20) :
     * activé, double authentification confirmée et non désactivé (Q1).
     */
    public function isActiveSuperAdmin(): bool
    {
        return $this->isSuperAdmin()
            && $this->isActivated()
            && $this->isActive()
            && $this->hasConfirmedTwoFactor();
    }

    /**
     * Comptes qui peuvent recevoir un lien de réinitialisation du mot de
     * passe : activés et non désactivés (Q2). Un mot de passe invalidé
     * après une réinitialisation du TOTP (R5) n'empêche pas d'en choisir
     * un nouveau.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function eligibleForPasswordReset(Builder $query): void
    {
        $query->whereNotNull('activated_at')->whereNull('deactivated_at');
    }

    public function isEligibleForPasswordReset(): bool
    {
        return $this->isActivated() && $this->isActive();
    }
}
