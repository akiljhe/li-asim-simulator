<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use App\Services\RiwayatPerubahanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly RiwayatPerubahanService $riwayatPerubahanService
    ) {}

    public function roles(): JsonResponse
    {
        $roles = Role::query()->orderBy('id')->get()->map(fn (Role $r) => [
            'id' => $r->id,
            'nama_peran' => $r->nama_peran,
            'deskripsi' => $r->deskripsi,
            'hak_akses' => $r->getHakAkses(),
        ]);

        return response()->json(['sukses' => true, 'data' => $roles]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = User::query()->with('role')->orderBy('id');

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_pengguna', 'ILIKE', "%{$search}%")
                    ->orWhere('nama_lengkap', 'ILIKE', "%{$search}%")
                    ->orWhere('email', 'ILIKE', "%{$search}%");
            });
        }

        if ($roleId = $request->query('role_id')) {
            $query->where('role_id', (int) $roleId);
        }

        if ($request->filled('status_aktif')) {
            $query->where('status_aktif', filter_var($request->query('status_aktif'), FILTER_VALIDATE_BOOLEAN));
        }

        $perPage = min(50, max(5, (int) $request->query('per_page', 15)));
        $paginated = $query->paginate($perPage);

        return response()->json([
            'sukses' => true,
            'data' => $paginated->items(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_pengguna' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash', 'unique:users,nama_pengguna'],
            'nama_lengkap' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'kata_sandi' => ['required', 'string', 'min:8', 'max:128'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'status_aktif' => ['sometimes', 'boolean'],
        ]);

        $user = User::create([
            'nama_pengguna' => trim($validated['nama_pengguna']),
            'nama_lengkap' => trim($validated['nama_lengkap']),
            'email' => strtolower(trim($validated['email'])),
            'password_hash' => Hash::make($validated['kata_sandi']),
            'role_id' => $validated['role_id'],
            'status_aktif' => $validated['status_aktif'] ?? true,
            'totp_enabled' => false,
            'percobaan_gagal' => 0,
        ]);

        $this->auditService->catat($request->user(), 'BUAT_PENGGUNA', 'users', $user->id, 'BERHASIL', $request->ip());

        return response()->json([
            'sukses' => true,
            'pesan' => 'Pengguna berhasil dibuat.',
            'data' => $user->load('role'),
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $user = User::query()->with('role')->findOrFail($id);

        $validated = $request->validate([
            'nama_lengkap' => ['sometimes', 'required', 'string', 'min:3', 'max:100'],
            'email' => ['sometimes', 'required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'role_id' => ['sometimes', 'required', 'integer', 'exists:roles,id'],
            'kata_sandi' => ['nullable', 'string', 'min:8', 'max:128'],
            'status_aktif' => ['sometimes', 'boolean'],
            'buka_kunci' => ['sometimes', 'boolean'],
        ]);

        $sebelum = [
            'nama_lengkap' => $user->nama_lengkap,
            'email' => $user->email,
            'role_id' => $user->role_id,
            'status_aktif' => $user->status_aktif,
        ];

        $peranBerubah = isset($validated['role_id']) && (int) $validated['role_id'] !== (int) $user->role_id;

        if (isset($validated['nama_lengkap'])) {
            $user->nama_lengkap = trim($validated['nama_lengkap']);
        }
        if (isset($validated['email'])) {
            $user->email = strtolower(trim($validated['email']));
        }
        if (isset($validated['role_id'])) {
            $user->role_id = (int) $validated['role_id'];
        }
        if (! empty($validated['kata_sandi'])) {
            $user->password_hash = Hash::make($validated['kata_sandi']);
        }
        if (array_key_exists('status_aktif', $validated)) {
            if ((int) $user->id === (int) $request->user()->id && ! $validated['status_aktif']) {
                return response()->json([
                    'sukses' => false,
                    'pesan' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
                ], 422);
            }
            $user->status_aktif = (bool) $validated['status_aktif'];
            if (! $user->status_aktif) {
                $user->tokens()->delete();
            }
        }
        if (! empty($validated['buka_kunci'])) {
            $user->percobaan_gagal = 0;
            $user->terkunci_hingga = null;
        }

        $user->save();

        $sesudah = [
            'nama_lengkap' => $user->nama_lengkap,
            'email' => $user->email,
            'role_id' => $user->role_id,
            'status_aktif' => $user->status_aktif,
        ];

        $this->riwayatPerubahanService->catatPerubahan('users', $user->id, $sebelum, $sesudah, $request->user());
        $this->auditService->catat(
            $request->user(),
            $peranBerubah ? 'UBAH_PERAN' : 'UBAH_PENGGUNA',
            'users',
            $user->id,
            'BERHASIL',
            $request->ip()
        );

        return response()->json([
            'sukses' => true,
            'pesan' => 'Data pengguna berhasil diperbarui.',
            'data' => $user->fresh('role'),
        ]);
    }

    public function toggleStatus(Request $request, int $id): JsonResponse
    {
        $user = User::query()->with('role')->findOrFail($id);

        if ((int) $user->id === (int) $request->user()->id) {
            return response()->json([
                'sukses' => false,
                'pesan' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
            ], 422);
        }

        $lama = $user->status_aktif;
        $user->status_aktif = ! $lama;
        $user->save();

        if (! $user->status_aktif) {
            $user->tokens()->delete();
        }

        $this->riwayatPerubahanService->catatPerubahan(
            'users',
            $user->id,
            ['status_aktif' => $lama],
            ['status_aktif' => $user->status_aktif],
            $request->user()
        );

        $this->auditService->catat(
            $request->user(),
            $user->status_aktif ? 'AKTIFKAN_PENGGUNA' : 'NONAKTIFKAN_PENGGUNA',
            'users',
            $user->id,
            'BERHASIL',
            $request->ip()
        );

        return response()->json([
            'sukses' => true,
            'pesan' => $user->status_aktif ? 'Pengguna diaktifkan kembali.' : 'Pengguna dinonaktifkan secara logis.',
            'data' => $user->fresh('role'),
        ]);
    }
}
