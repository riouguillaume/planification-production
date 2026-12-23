<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Accounts\CreateAccount;
use App\Actions\Accounts\UpdateAccount;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAccountRequest;
use App\Http\Requests\Admin\UpdateAccountRequest;
use App\Models\Person;
use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Liste, création, consultation et modification des comptes (P12, C9, R3).
 */
class AccountController extends Controller
{
    public const PER_PAGE = 50;

    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        return view('admin.accounts.index', [
            'accounts' => User::query()->orderBy('last_name')->orderBy('first_name')->paginate(self::PER_PAGE),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', User::class);

        return view('admin.accounts.create', [
            'roles' => app(UserPolicy::class)->creatableRoles($request->user()),
            'homonyms' => $this->homonyms($request),
        ]);
    }

    /**
     * Personnes déjà saisies à la main au nom refusé une première fois (LR9).
     *
     * @return Collection<int, Person>
     */
    private function homonyms(Request $request): Collection
    {
        [$lastName, $firstName] = [$request->old('last_name'), $request->old('first_name')];

        return is_string($lastName) && is_string($firstName) && $request->old('role') !== Role::SuperAdmin->value
            ? StoreAccountRequest::homonyms($lastName, $firstName)
            : new Collection;
    }

    public function store(StoreAccountRequest $request, CreateAccount $createAccount): RedirectResponse
    {
        Gate::authorize('create', [User::class, $request->role()]);

        $account = $createAccount($request->accountData(), $request->role(), $request->user(), $request->personId());

        return redirect()->route('admin.accounts.show', $account)
            ->with('status', "Compte créé. Un lien d'activation a été envoyé à {$account->email}.");
    }

    public function show(User $account): View
    {
        Gate::authorize('view', $account);

        return view('admin.accounts.show', ['account' => $account]);
    }

    public function edit(User $account): View
    {
        Gate::authorize('update', $account);

        return view('admin.accounts.edit', ['account' => $account]);
    }

    public function update(UpdateAccountRequest $request, User $account, UpdateAccount $updateAccount): RedirectResponse
    {
        Gate::authorize('update', $account);

        $updateAccount($account, $request->accountData(), $request->user());

        return redirect()->route('admin.accounts.show', $account)->with('status', 'Compte modifié.');
    }
}
