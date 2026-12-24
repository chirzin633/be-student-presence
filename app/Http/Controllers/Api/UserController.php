<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResetTeacherPasswordRequest;
use App\Http\Requests\StoreTeacherRequest;
use App\Http\Requests\UpdateTeacherRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function __construct(private UserService $userService) {}

    public function indexTeachers(Request $request)
    {
        $teachers = $this->userService->listTeachers($request->only(['search', 'is_active', 'per_page']));

        return response()->json([
            'data' => UserResource::collection($teachers->items()),
            'meta' => [
                'current_page' => $teachers->currentPage(),
                'last_page' => $teachers->lastPage(),
                'per_page' => $teachers->perPage(),
                'total' => $teachers->total(),
            ],
        ]);
    }

    public function storeTeacher(StoreTeacherRequest $request)
    {
        $teacher = $this->userService->createTeacher($request->validated());

        return response()->json([
            'message' => 'Akun guru berhasil dibuat.',
            'data' => new UserResource($teacher),
        ], 201);
    }

    public function updateTeacher(UpdateTeacherRequest $request, User $user)
    {
        abort_unless($user->isTeacher(), 404, 'Akun guru tidak ditemukan.');

        $teacher = $this->userService->updateTeacher($user, $request->validated());

        return response()->json([
            'message' => 'Data guru berhasil diperbarui.',
            'data' => new UserResource($teacher),
        ]);
    }

    public function deactivateTeacher(User $user)
    {
        Gate::authorize('deactivate', $user);

        abort_unless($user->isTeacher(), 404, 'Akun guru tidak ditemukan.');

        $this->userService->deactivateTeacher($user);

        return response()->json([
            'message' => 'Akun guru berhasil dinonaktifkan.',
        ]);
    }

    public function reactivateTeacher(User $user)
    {
        abort_unless($user->isTeacher(), 404, 'Akun guru tidak ditemukan.');

        $this->userService->reactivateTeacher($user);

        return response()->json([
            'message' => 'Akun guru berhasil diaktifkan kembali.',
        ]);
    }

    public function resetPassword(ResetTeacherPasswordRequest $request, User $user)
    {
        abort_unless($user->isTeacher(), 404, 'Akun guru tidak ditemukan.');

        $this->userService->resetPassword($user, $request->validated()['password']);

        return response()->json([
            'message' => 'Password guru berhasil direset.',
        ]);
    }
}
