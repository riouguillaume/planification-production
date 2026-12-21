<?php

namespace App\Http\Controllers;

use App\Actions\Accounts\CreateSuperAdmin;
use App\Http\Requests\InstallationRequest;
use App\Services\InstallationAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Page d'installation à usage unique (C1, R6, critère 14) : création du
 * premier super administrateur en production. Elle n'existe que si
 * INSTALLATION_TOKEN est renseigné et qu'aucun super administrateur
 * n'existe ; le jeton est saisi dans le formulaire, jamais dans l'URL.
 */
class InstallationController extends Controller
{
    public function create(InstallationAccess $access): View
    {
        if (! $access->isOpen()) {
            throw new NotFoundHttpException;
        }

        return view('installation.create');
    }

    public function store(InstallationRequest $request, CreateSuperAdmin $createSuperAdmin): RedirectResponse
    {
        $account = $createSuperAdmin->first(
            $request->accountData(),
            $request->validated('password'),
        );

        // Un autre super administrateur a été créé entre-temps.
        if ($account === null) {
            throw new NotFoundHttpException;
        }

        return redirect()->route('login')->with(
            'status',
            'Le super administrateur est créé. Connectez-vous pour configurer la double authentification, '
            .'puis videz INSTALLATION_TOKEN dans le fichier .env.'
        );
    }
}
