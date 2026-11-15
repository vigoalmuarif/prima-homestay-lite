<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Menampilkan daftar pengguna sistem (staf homestay).
     */
    public function index(Request $request): View
    {
        if (auth()->check() && ! auth()->user()->can('users.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola pengguna.');
        }

        $search = $request->input('search');
        $roleFilter = $request->input('role');

        $query = User::with('roles')->orderBy('name');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($roleFilter) {
            $query->whereHas('roles', function ($q) use ($roleFilter) {
                $q->where('name', $roleFilter);
            });
        }

        $users = $query->paginate(15)->withQueryString();

        $stats = [
            'total' => User::count(),
            'admin' => User::role('Admin')->count(),
            'frontdesk' => User::role('Front Desk')->count(),
        ];

        $availableRoles = Role::whereIn('name', ['Admin', 'Front Desk'])->get();

        return view('pages.master.users.index', compact('users', 'search', 'roleFilter', 'stats', 'availableRoles'));
    }

    /**
     * Menyimpan pengguna baru.
     */
    public function store(Request $request): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('users.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambah pengguna.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', 'string', 'in:Admin,Front Desk'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'name.required' => 'Nama staf wajib diisi.',
            'email.required' => 'Email staf wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar oleh pengguna lain.',
            'role.required' => 'Role pengguna wajib dipilih.',
            'role.in' => 'Role yang dipilih tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        $user->assignRole($validated['role']);

        return redirect()->route('master.users.index')
            ->with('success', "Pengguna {$user->name} ({$validated['role']}) berhasil ditambahkan.");
    }

    /**
     * Memperbarui data pengguna.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('users.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah data pengguna.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'string', 'in:Admin,Front Desk'],
            'password' => ['nullable', 'string', 'min:6'],
        ], [
            'name.required' => 'Nama staf wajib diisi.',
            'email.required' => 'Email staf wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar oleh pengguna lain.',
            'role.required' => 'Role pengguna wajib dipilih.',
            'role.in' => 'Role yang dipilih tidak valid.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        // Cegah admin menurunkan role dirinya sendiri jika dia adalah admin yang sedang login
        if ($user->id === auth()->id() && $validated['role'] !== 'Admin') {
            return redirect()->back()
                ->with('error', 'Anda tidak dapat mengubah role akun Anda sendiri menjadi bukan Admin.');
        }

        $userData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if (! empty($validated['password'])) {
            $userData['password'] = Hash::make($validated['password']);
        }

        $user->update($userData);
        $user->syncRoles([$validated['role']]);

        return redirect()->route('master.users.index')
            ->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    /**
     * Menghapus pengguna.
     */
    public function destroy(User $user): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('users.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus pengguna.');
        }

        // 1. Cegah menghapus diri sendiri yang sedang login
        if ($user->id === auth()->id()) {
            return redirect()->back()
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif digunakan.');
        }

        // 2. Cegah menghapus satu-satunya Admin yang tersisa
        if ($user->hasRole('Admin') && User::role('Admin')->count() <= 1) {
            return redirect()->back()
                ->with('error', 'Tidak dapat menghapus satu-satunya Administrator sistem.');
        }

        $userName = $user->name;
        $user->delete();

        return redirect()->route('master.users.index')
            ->with('success', "Pengguna {$userName} berhasil dihapus dari sistem.");
    }
}
