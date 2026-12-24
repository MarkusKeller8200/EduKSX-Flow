<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Organization;
use EduKSX\Core\Service\ServiceAccount;
use EduKSX\Core\Service\ServiceAccountDenied;
use EduKSX\Core\Service\ServiceAccounts;
use EduKSX\Core\Service\ServiceAccountToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Zugänge anderer Module zur API (Servicekonten von eduksx/core). Das Token erscheint nur einmal. */
class ServiceAccountController extends Controller
{
    /** Rechte, die ein Modul für die Zusammenarbeit mit Flow braucht */
    public const ABILITIES = ['modules.write', 'operation_calls.write', 'deadlines.read'];

    public function __construct(private readonly ServiceAccounts $accounts) {}

    public function index(Request $request): Response
    {
        $list = ServiceAccounts::accountModel()::query()->where('organization_id', Organization::id())->with('tokens')->orderBy('name')->get();

        return Inertia::render('admin/service-accounts', [
            'accounts' => $list->map(fn (ServiceAccount $a): array => [
                'id' => $a->id, 'name' => $a->name, 'purpose' => $a->purpose, 'active' => $a->isActive(), 'scopes' => $a->scopes, 'responsible' => User::query()->find($a->responsible_user_id)?->name,
                'tokens' => $a->tokens->sortByDesc('expires_at')->map(fn (ServiceAccountToken $t): array => ['id' => $t->id, 'prefix' => $t->prefix, 'expires_on' => $t->expires_at->toDateString(), 'last_used_at' => $t->last_used_at?->toDateString(), 'usable' => $t->isUsable()])->values(),
            ]),
            'scopes' => $this->scopes(), 'token' => $request->session()->get('service_token'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'purpose' => ['required', 'string', 'max:255'], 'scopes' => ['required', 'array', 'min:1'], 'scopes.*' => ['string', Rule::in(array_keys($this->scopes()))]], [], ['name' => 'Name', 'scopes' => 'Rechte']);
        $account = $this->allowed(fn (): ServiceAccount => $this->accounts->create($this->user($request), $data['name'], $data['purpose'], array_values($data['scopes']), Organization::id()));

        return $this->issue($request, $account);
    }

    public function token(Request $request, string $account): RedirectResponse
    {
        return $this->issue($request, $this->find($account));
    }

    public function toggle(Request $request, string $account): RedirectResponse
    {
        $model = $this->find($account);
        $this->allowed(fn () => $this->accounts->setStatus($this->user($request), $model, ! $model->isActive()));

        return back()->with('status', $model->isActive() ? 'Der Zugang ist wieder aktiv.' : 'Der Zugang ist gesperrt.');
    }

    public function revoke(Request $request, string $account, string $token): RedirectResponse
    {
        $model = $this->find($account)->tokens()->findOrFail($token);
        $this->allowed(fn () => $this->accounts->revokeToken($this->user($request), $model));

        return back()->with('status', 'Das Token ist widerrufen.');
    }

    private function issue(Request $request, ServiceAccount $account): RedirectResponse
    {
        $result = $this->allowed(fn (): array => $this->accounts->createToken($this->user($request), $account, 'Zugang', 365));

        return back()->with('status', 'Das Token ist erstellt.')->with('service_token', ['name' => $account->name, 'plain' => $result['plain']]);
    }

    private function find(string $id): ServiceAccount
    {
        return ServiceAccounts::accountModel()::query()->where('organization_id', Organization::id())->findOrFail($id);
    }

    /** @return array<string, string> Scope → Bezeichnung */
    private function scopes(): array
    {
        $scopes = [];
        foreach (self::ABILITIES as $ability) {
            $scopes["flow:{$ability}"] = (string) config('eduksx.access.abilities')[$ability]['label'];
        }

        return $scopes;
    }

    /**
     * @template T
     *
     * @param  callable(): T  $action
     * @return T
     */
    private function allowed(callable $action): mixed
    {
        try {
            return $action();
        } catch (ServiceAccountDenied $e) {
            throw ValidationException::withMessages(['action' => $e->getMessage()]);
        }
    }

    private function user(Request $request): User
    {
        return $request->user() instanceof User ? $request->user() : abort(403);
    }
}
