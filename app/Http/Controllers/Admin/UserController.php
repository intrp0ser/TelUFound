<?php

/** TelUFound - Administrator user activation controls. */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserStatusRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q'));
        $users = User::query()
            ->when($query !== '', fn ($users) => $users->where(fn ($search) => $search->where('name', 'like', "%{$query}%")->orWhere('email', 'like', "%{$query}%")))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.users', [
            'users' => $users,
            'query' => $query,
            'totalUsers' => User::query()->count(),
            'adminUsers' => User::query()->where('role', 'admin')->count(),
            'inactiveUsers' => User::query()->where('is_active', false)->count(),
        ]);
    }

    public function update(UpdateUserStatusRequest $request, User $user): RedirectResponse
    {
        abort_if($user->id === $request->user()->id && ! $request->boolean('is_active'), 422, __('Anda tidak dapat menonaktifkan akun Anda sendiri.'));
        $isActive = $request->boolean('is_active');
        $user->update(['is_active' => $isActive]);

        if (! $isActive && config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        return back()->with('success', __('Status akun berhasil diperbarui.'));
    }
}
