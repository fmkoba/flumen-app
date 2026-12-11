<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = $validated['search'] ?? '';
        $users = User::query()
            ->select('id', 'name', 'email', 'email_verified_at', 'is_super_admin', 'suspended_at')
            ->when($search !== '', function (Builder $users) use ($search): void {
                $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], Str::lower($search)).'%';

                $users->where(function (Builder $query) use ($pattern): void {
                    $query->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '!'", [$pattern]);
                });
            })
            ->orderByDesc('id')
            ->paginate(25)
            ->appends(['search' => $search]);

        return view('admin-users', ['users' => $users, 'search' => $search]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is_super_admin, 403);

        $request->validate(['suspended' => ['required', 'boolean']]);
        $suspended = $request->boolean('suspended');

        $updated = User::query()->whereKey($user->getKey())
            ->where('is_super_admin', false)
            ->when($suspended, fn (Builder $query) => $query->whereNull('suspended_at'), fn (Builder $query) => $query->whereNotNull('suspended_at'))
            ->update(['suspended_at' => $suspended ? now() : null]);

        if ($updated === 0) {
            return to_route('admin.users.index')->with('user-status', 'Nenhuma alteração foi aplicada.');
        }

        Log::notice('User access changed by a super admin.', [
            'actor_user_id' => $request->user()->getKey(),
            'target_user_id' => $user->getKey(),
            'suspended' => $suspended,
        ]);

        return to_route('admin.users.index')->with('user-status', $suspended ? 'Conta suspensa.' : 'Conta reativada.');
    }
}
