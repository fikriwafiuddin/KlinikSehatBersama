<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Doctor;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(private readonly UserService $users) {}

    /**
     * List staff accounts.
     */
    public function index(): Response
    {
        return Inertia::render('admin/users/index', [
            'users' => $this->users->listPaginated(),
            'doctors' => Doctor::query()->orderBy('nama')->orderBy('id')->get(['id', 'nama', 'spesialisasi']),
            'roles' => array_map(fn (UserRole $role): array => [
                'value' => $role->value,
                'label' => $role->label(),
            ], UserRole::cases()),
        ]);
    }

    /**
     * Create a staff account.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->users->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Akun pengguna berhasil dibuat.']);

        return to_route('admin.users.index');
    }

    /**
     * Update a staff account.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->users->update($user, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Akun pengguna berhasil diperbarui.']);

        return to_route('admin.users.index');
    }
}
