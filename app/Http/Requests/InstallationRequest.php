<?php

namespace App\Http\Requests;

use App\Actions\Fortify\PasswordValidationRules;
use App\Http\Requests\Admin\AccountDataRules;
use App\Services\InstallationAccess;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Formulaire de la page d'installation (C1, R6, critère 14).
 *
 * Le jeton est contrôlé avant toute validation des autres champs : page
 * fermée, jeton faux ou trop d'échecs donnent tous « page introuvable »,
 * sans message de validation qui révélerait la page.
 */
class InstallationRequest extends FormRequest
{
    use AccountDataRules;
    use PasswordValidationRules;

    public function authorize(InstallationAccess $access): bool
    {
        // Corps de la requête uniquement : un jeton placé dans l'URL n'est
        // jamais lu (R6), pour ne pas encourager sa présence dans les
        // journaux du serveur ou l'en-tête Referer.
        $token = $this->getInputSource()->get('token');

        return $access->isOpen() && $access->acceptsToken($this, $token);
    }

    protected function failedAuthorization(): never
    {
        throw new NotFoundHttpException;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->accountDataRules(),
            'password' => $this->passwordRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'last_name' => 'nom',
            'first_name' => 'prénom',
            'email' => 'adresse e-mail',
            'password' => 'mot de passe',
        ];
    }
}
