<?php

namespace App\Http\Controllers\Settings;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', User::class);

        $users = User::forCompany($request->user()->company_id)
            ->with('roles')
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->primaryRole()?->value,
                'isActive' => $user->is_active,
                'twoFactorEnabled' => $user->hasTwoFactorEnabled(),
                'lastLoginAt' => $user->last_login_at?->toIso8601String(),
                'isSelf' => $user->id === $request->user()->id,
            ]);

        return Inertia::render('settings/users', [
            'users' => $users,
            'roles' => array_map(fn (Role $r) => $r->value, Role::cases()),
        ]);
    }

    /**
     * New users get a random password and an email link to set their own.
     */
    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::enum(Role::class)],
        ]);

        $user = DB::transaction(function () use ($data, $request, $audit) {
            $user = new User([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password' => Str::password(32),
                'locale' => $request->user()->company->default_locale,
            ]);
            $user->company()->associate($request->user()->company);
            $user->save();
            $user->assignRole($data['role']);

            $audit->record('user.created', $user, null, ['email' => $user->email, 'role' => $data['role']]);

            return $user;
        });

        Password::sendResetLink(['email' => $user->email]);

        return back()->with('success', __('User added. A link to set their password has been emailed.'));
    }

    public function update(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        // Users of another company are reported as not found, never as forbidden.
        abort_unless($user->company_id === $request->user()->company_id, 404);
        $this->authorize('update', $user);

        $data = $request->validate([
            'role' => ['required', Rule::enum(Role::class)],
            'is_active' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($user, $data, $audit) {
            $old = ['role' => $user->primaryRole()?->value, 'is_active' => $user->is_active];

            $user->syncRoles([$data['role']]);
            $user->forceFill(['is_active' => $data['is_active']])->save();

            $new = ['role' => $data['role'], 'is_active' => (bool) $data['is_active']];
            if ($old != $new) {
                $audit->record('user.updated', $user, $old, $new, $data['reason'] ?? null);
            }
        });

        return back()->with('success', __('User updated.'));
    }
}
