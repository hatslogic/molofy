<?php

namespace App\Modules\User\Http\Controllers;

use App\Modules\Auth\Models\User;
use App\Modules\Core\Http\Controllers\Controller;
use App\Modules\User\Http\Requests\StoreUserRequest;
use App\Modules\User\Http\Requests\UpdateUserRequest;
use App\Modules\User\Http\Requests\UserListRequest;
use App\Modules\User\Http\Resources\UserResource;
use App\Modules\User\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(private readonly UserService $userService) {}

    /**
     * Display the users page shell; the list is loaded by filter().
     */
    public function index(): Response
    {
        return Inertia::render('users/Index');
    }

    /**
     * Return the filtered, paginated users list via POST.
     */
    public function filter(UserListRequest $request): Response
    {
        $filters = [
            'search' => $request->string('search')->trim()->toString(),
            'status' => $request->string('status')->toString(),
            'sort_by' => $request->string('sort_by', 'created_at')->toString(),
            'sort_order' => $request->string('sort_order', 'desc')->toString(),
            'per_page' => $request->integer('per_page', 10),
        ];

        return Inertia::render('users/Index', [
            'users' => $this->userService->paginate($filters),
        ]);
    }

    /**
     * Show the create user form.
     */
    public function create(): Response
    {
        return Inertia::render('users/Create');
    }

    /**
     * Store a new user and send a password reset email.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->userService->create($request->validated());

        return $this->redirectWithToast('users.index', __('User created successfully. A password reset email has been sent.'));
    }

    /**
     * Show the edit user form.
     */
    public function edit(User $user): Response
    {
        abort_unless($user->is_platform_admin, 404);

        return Inertia::render('users/Edit', [
            'user' => UserResource::make($user->load('roles:id,name'))->resolve(),
        ]);
    }

    /**
     * Update the given user (never deactivate the authenticated one).
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        abort_unless($user->is_platform_admin, 404);
        abort_if($user->is($request->user()) && $request->has('is_active') && ! $request->boolean('is_active'), 403);

        $this->userService->update($user, $request->validated());

        return $this->redirectWithToast('users.index', __('User updated successfully.'));
    }

    /**
     * Delete the given user (never the authenticated one).
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->is_platform_admin, 404);
        abort_if($user->is($request->user()), 403);

        $this->userService->delete($user);

        return $this->redirectWithToast('users.index', __('User deleted successfully.'));
    }
}
