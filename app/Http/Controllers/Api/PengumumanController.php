<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PengumumanController extends Controller
{
    private const MANAGER_ROLES = ['SEKRETARIS', 'ADMIN'];

    private function jsonSuccess(mixed $data = null, string $message = 'Berhasil', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $data,
            'errors'  => null,
        ], $status);
    }

    private function resolveUser(Request $request): ?User
    {
        $user = $request->user();
        if ($user instanceof User) {
            return $user;
        }

        if (app()->environment('local') && $request->hasHeader('X-Demo-Role')) {
            $role = strtoupper(trim((string) $request->header('X-Demo-Role')));
            return User::where('role', $role)->first();
        }

        return null;
    }

    private function authorizeManager(Request $request): User|JsonResponse
    {
        $user = $this->resolveUser($request);

        if (! $user) {
            return $this->errorResponse('Tidak terautentikasi. Silakan login terlebih dahulu.', 401);
        }

        if (! in_array(strtoupper((string) $user->role), self::MANAGER_ROLES, true)) {
            return $this->errorResponse('Hanya Sekretaris atau Admin yang dapat mengelola pengumuman.', 403);
        }

        return $user;
    }

    private function isManager(?User $user): bool
    {
        return $user !== null
            && in_array(strtoupper((string) $user->role), self::MANAGER_ROLES, true);
    }

    private function validateImageUpload(UploadedFile $file, string $fieldName = 'gambar'): ?JsonResponse
    {
        if (
            in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            || ($file->isValid() && $file->getSize() > 2 * 1024 * 1024)
        ) {
            return $this->errorResponse('Ukuran gambar maksimal 2 MB.', 413, [
                $fieldName => ['Ukuran gambar tidak boleh lebih dari 2 MB.'],
            ]);
        }

        $validator = Validator::make(
            [$fieldName => $file],
            [$fieldName => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048']]
        );

        if ($validator->fails()) {
            return $this->errorResponse('File harus berupa gambar JPG, PNG, atau WEBP.', 422, $validator->errors());
        }

        return null;
    }

    private function formatPengumuman(Pengumuman $item): array
    {
        return [
            'id_pengumuman'     => $item->id_pengumuman,
            'judul'             => $item->judul,
            'isi'               => $item->isi,
            'kategori'          => $item->kategori,
            'status'            => $item->status,
            'visibilitas'       => $item->visibilitas,
            'gambar'            => $item->gambar,
            'gambar_url'        => $item->gambar ? asset('storage/' . ltrim($item->gambar, '/')) : null,
            'tanggal_publikasi' => $item->tanggal_publikasi?->toIso8601String(),
            'dibuat_oleh'       => $item->dibuat_oleh,
            'pembuat'           => $item->relationLoaded('pembuat') && $item->pembuat ? [
                'id'      => $item->pembuat->id,
                'name'    => $item->pembuat->name,
                'jabatan' => $item->pembuat->jabatan,
                'role'    => $item->pembuat->role,
            ] : null,
            'created_at'        => $item->created_at?->toIso8601String(),
            'updated_at'        => $item->updated_at?->toIso8601String(),
        ];
    }

    /**
     * M9-02: Daftar Pengumuman (Publik, Internal, & Manajemen Sekretaris/Admin)
     */
    public function index(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        $forcePublic = strtolower((string) $request->query('scope')) === 'publik';

        $query = Pengumuman::with('pembuat:id,name,jabatan,role');

        if ($forcePublic || ! $user) {
            $query->where('status', 'AKTIF')
                  ->where('visibilitas', 'PUBLIK');
        } elseif (! $this->isManager($user)) {
            $query->where('status', 'AKTIF')
                  ->whereIn('visibilitas', ['PUBLIK', 'INTERNAL']);
        } else {
            if ($request->filled('status')) {
                $status = strtoupper((string) $request->query('status'));
                if (in_array($status, ['DRAFT', 'AKTIF', 'ARSIP'], true)) {
                    $query->where('status', $status);
                }
            }

            if ($request->filled('visibilitas')) {
                $visibilitas = strtoupper((string) $request->query('visibilitas'));
                if (in_array($visibilitas, ['PUBLIK', 'INTERNAL'], true)) {
                    $query->where('visibilitas', $visibilitas);
                }
            }
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', trim((string) $request->query('kategori')));
        }

        if ($request->filled('search')) {
            $keyword = '%' . trim((string) $request->query('search')) . '%';
            $query->where(function ($q) use ($keyword) {
                $q->where('judul', 'like', $keyword)
                  ->orWhere('isi', 'like', $keyword);
            });
        }

        $items = $query
            ->orderByRaw('COALESCE(tanggal_publikasi, created_at) DESC')
            ->orderByDesc('id_pengumuman')
            ->get()
            ->map(fn (Pengumuman $item) => $this->formatPengumuman($item))
            ->values();

        return $this->jsonSuccess($items, 'Daftar pengumuman berhasil diambil.');
    }

    /**
     * M9-03: Detail Pengumuman
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $pengumuman = Pengumuman::with('pembuat:id,name,jabatan,role')->find($id);

        if (! $pengumuman) {
            return $this->errorResponse('Pengumuman tidak ditemukan.', 404);
        }

        $user = $this->resolveUser($request);

        if (! $this->isManager($user)) {
            if ($pengumuman->status !== 'AKTIF') {
                return $this->errorResponse('Pengumuman tidak tersedia.', 404);
            }

            if ($pengumuman->visibilitas === 'INTERNAL' && ! $user) {
                return $this->errorResponse('Pengumuman ini khusus internal pengurus. Silakan login terlebih dahulu.', 403);
            }
        }

        return $this->jsonSuccess(
            $this->formatPengumuman($pengumuman),
            'Detail pengumuman berhasil diambil.'
        );
    }

    /**
     * M9-04: Tambah Pengumuman Baru (Sekretaris / Admin)
     */
    public function store(Request $request): JsonResponse
    {
        $auth = $this->authorizeManager($request);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $input = $request->all();
        if (isset($input['status'])) {
            $input['status'] = strtoupper(trim((string) $input['status']));
        }
        if (isset($input['visibilitas'])) {
            $input['visibilitas'] = strtoupper(trim((string) $input['visibilitas']));
        }

        $validator = Validator::make($input, [
            'judul'             => ['required', 'string', 'max:180'],
            'isi'               => ['required', 'string'],
            'kategori'          => ['required', 'string', 'max:60'],
            'status'            => ['nullable', Rule::in(['DRAFT', 'AKTIF', 'ARSIP'])],
            'visibilitas'       => ['nullable', Rule::in(['PUBLIK', 'INTERNAL'])],
            'tanggal_publikasi' => ['nullable', 'date'],
        ], [
            'judul.required'    => 'Judul pengumuman wajib diisi.',
            'judul.max'         => 'Judul pengumuman maksimal 180 karakter.',
            'isi.required'      => 'Isi pengumuman wajib diisi.',
            'kategori.required' => 'Kategori pengumuman wajib diisi.',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validasi pengumuman gagal.', 422, $validator->errors());
        }

        $gambarPath = null;
        if ($request->hasFile('gambar')) {
            $imgError = $this->validateImageUpload($request->file('gambar'), 'gambar');
            if ($imgError) {
                return $imgError;
            }
            $gambarPath = $request->file('gambar')->store('pengumuman', 'public');
        }

        $validated = $validator->validated();
        $status = $validated['status'] ?? 'DRAFT';
        $tanggalPublikasi = $validated['tanggal_publikasi'] ?? ($status === 'AKTIF' ? now() : null);

        $pengumuman = Pengumuman::create([
            'dibuat_oleh'       => $auth->id,
            'judul'             => trim($validated['judul']),
            'isi'               => $validated['isi'],
            'kategori'          => trim($validated['kategori']),
            'status'            => $status,
            'visibilitas'       => $validated['visibilitas'] ?? 'INTERNAL',
            'gambar'            => $gambarPath,
            'tanggal_publikasi' => $tanggalPublikasi,
        ]);

        $pengumuman->load('pembuat:id,name,jabatan,role');

        return $this->jsonSuccess(
            $this->formatPengumuman($pengumuman),
            'Pengumuman berhasil dibuat.',
            201
        );
    }

    /**
     * M9-05: Ubah Pengumuman (Sekretaris / Admin)
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $auth = $this->authorizeManager($request);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $pengumuman = Pengumuman::find($id);
        if (! $pengumuman) {
            return $this->errorResponse('Pengumuman tidak ditemukan.', 404);
        }

        $input = $request->all();
        if (isset($input['status'])) {
            $input['status'] = strtoupper(trim((string) $input['status']));
        }
        if (isset($input['visibilitas'])) {
            $input['visibilitas'] = strtoupper(trim((string) $input['visibilitas']));
        }

        $validator = Validator::make($input, [
            'judul'             => ['sometimes', 'required', 'string', 'max:180'],
            'isi'               => ['sometimes', 'required', 'string'],
            'kategori'          => ['sometimes', 'required', 'string', 'max:60'],
            'status'            => ['sometimes', 'required', Rule::in(['DRAFT', 'AKTIF', 'ARSIP'])],
            'visibilitas'       => ['sometimes', 'required', Rule::in(['PUBLIK', 'INTERNAL'])],
            'tanggal_publikasi' => ['nullable', 'date'],
            'hapus_gambar'      => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validasi perubahan pengumuman gagal.', 422, $validator->errors());
        }

        $validated = $validator->validated();
        $gambarPath = $pengumuman->gambar;

        if (! empty($validated['hapus_gambar']) && $gambarPath) {
            if (Storage::disk('public')->exists($gambarPath)) {
                Storage::disk('public')->delete($gambarPath);
            }
            $gambarPath = null;
        }

        if ($request->hasFile('gambar')) {
            $imgError = $this->validateImageUpload($request->file('gambar'), 'gambar');
            if ($imgError) {
                return $imgError;
            }
            if ($gambarPath && Storage::disk('public')->exists($gambarPath)) {
                Storage::disk('public')->delete($gambarPath);
            }
            $gambarPath = $request->file('gambar')->store('pengumuman', 'public');
        }

        $newStatus = $validated['status'] ?? $pengumuman->status;
        $tanggalPublikasi = array_key_exists('tanggal_publikasi', $validated)
            ? $validated['tanggal_publikasi']
            : ($newStatus === 'AKTIF' && ! $pengumuman->tanggal_publikasi ? now() : $pengumuman->tanggal_publikasi);

        $pengumuman->update([
            'judul'             => array_key_exists('judul', $validated) ? trim($validated['judul']) : $pengumuman->judul,
            'isi'               => $validated['isi'] ?? $pengumuman->isi,
            'kategori'          => array_key_exists('kategori', $validated) ? trim($validated['kategori']) : $pengumuman->kategori,
            'status'            => $newStatus,
            'visibilitas'       => $validated['visibilitas'] ?? $pengumuman->visibilitas,
            'gambar'            => $gambarPath,
            'tanggal_publikasi' => $tanggalPublikasi,
        ]);

        $pengumuman->load('pembuat:id,name,jabatan,role');

        return $this->jsonSuccess(
            $this->formatPengumuman($pengumuman),
            'Pengumuman berhasil diperbarui.'
        );
    }

    /**
     * M9-06: Hapus Pengumuman (Sekretaris / Admin)
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $auth = $this->authorizeManager($request);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $pengumuman = Pengumuman::find($id);
        if (! $pengumuman) {
            return $this->errorResponse('Pengumuman tidak ditemukan.', 404);
        }

        if ($pengumuman->gambar && Storage::disk('public')->exists($pengumuman->gambar)) {
            Storage::disk('public')->delete($pengumuman->gambar);
        }

        $pengumuman->delete();

        return $this->jsonSuccess(null, 'Pengumuman berhasil dihapus.');
    }
}