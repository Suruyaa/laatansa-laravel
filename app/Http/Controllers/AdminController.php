<?php

namespace App\Http\Controllers;

use App\Models\OrderStatusHistory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{
    public function dashboard()
    {
        return redirect()->route('main.dashboard');
    }

    public function users(Request $request)
    {
        if ($request->isMethod('POST')) {
            $name = trim((string) ($request->input('name') ?? ''));
            $username = trim((string) ($request->input('username') ?? ''));
            $password = (string) ($request->input('password') ?? '');
            $role = trim((string) ($request->input('role') ?? ''));
            $productType = trim((string) ($request->input('product_type') ?? ''));
            $productType = $productType === '' ? null : $productType;

            if ($name === '' || $username === '' || $password === '' || $role === '') {
                \App\Support\Flash::add('danger', 'Semua field bertanda bintang wajib diisi.');

                return redirect()->route('admin.users');
            }

            if (! in_array($role, ['admin', 'online', 'operator', 'qc', 'custom'], true)) {
                \App\Support\Flash::add('danger', 'Pilihan role tidak valid.');

                return redirect()->route('admin.users');
            }

            if ($role === 'operator' && ! in_array($productType, ['spanduk', 'stiker', 'a3'], true)) {
                \App\Support\Flash::add('danger', 'Untuk role Operator, divisi produk wajib dipilih.');

                return redirect()->route('admin.users');
            }

            $existingUser = User::query()->where('username', $username)->first();
            if ($existingUser) {
                \App\Support\Flash::add('danger', "Username '{$username}' sudah digunakan. Silakan gunakan username lain.");

                return redirect()->route('admin.users');
            }

            $user = new User();
            $user->name = $name;
            $user->username = $username;
            $user->role = $role;
            $user->product_type = $role === 'operator' ? $productType : null;
            $user->is_active = true;
            $user->is_deleted = false;
            $user->setPassword($password);
            $user->save();

            \App\Support\Flash::add('success', "Akun pegawai {$name} ({$username}) berhasil ditambahkan!");

            return redirect()->route('admin.users');
        }

        $users = User::query()
            ->where('is_deleted', false)
            ->orderBy('id')
            ->get();

        return view('admin.users', ['users' => $users]);
    }

    public function toggleUser($userId)
    {
        $user = User::query()->findOrFail($userId);

        if ($user->id === Auth::id()) {
            \App\Support\Flash::add('danger', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');

            return redirect()->route('admin.users');
        }

        $user->is_active = ! $user->is_active;
        $user->save();
        $statusStr = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        \App\Support\Flash::add('info', "Akun '{$user->username}' berhasil {$statusStr}.");

        return redirect()->route('admin.users');
    }

    public function resetPassword(Request $request, $userId)
    {
        $user = User::query()->findOrFail($userId);
        $newPassword = trim((string) ($request->input('new_password') ?? ''));

        if ($newPassword === '' || mb_strlen($newPassword) < 6) {
            \App\Support\Flash::add('danger', 'Password baru minimal harus terdiri dari 6 karakter.');

            return redirect()->route('admin.users');
        }

        $user->setPassword($newPassword);
        $user->save();
        \App\Support\Flash::add('success', "Password untuk akun '{$user->username}' berhasil diubah.");

        return redirect()->route('admin.users');
    }

    public function deleteUser($userId)
    {
        $user = User::query()->findOrFail($userId);

        if ($user->is_deleted) {
            \App\Support\Flash::add('warning', "Akun '{$user->username}' sudah dihapus sebelumnya.");

            return redirect()->route('admin.users');
        }

        if ($user->id === Auth::id()) {
            \App\Support\Flash::add('danger', 'Anda tidak dapat menghapus akun yang sedang Anda gunakan.');

            return redirect()->route('admin.users');
        }

        if ($user->role === 'admin') {
            $remainingAdmins = User::query()
                ->where('role', 'admin')
                ->where('is_deleted', false)
                ->count();
            if ($remainingAdmins <= 1) {
                \App\Support\Flash::add(
                    'danger',
                    'Akun Administrator terakhir tidak dapat dihapus. Sistem harus memiliki minimal satu Administrator.'
                );

                return redirect()->route('admin.users');
            }
        }

        $user->is_deleted = true;
        $user->is_active = false;
        $user->save();

        \App\Support\Flash::add('success', "Akun pegawai '{$user->name}' ({$user->username}) berhasil dihapus.");

        return redirect()->route('admin.users');
    }

    public function history()
    {
        $historyLogs = OrderStatusHistory::query()
            ->orderByDesc('created_at')
            ->limit(200)
            ->get();

        return view('admin.history', ['history_logs' => $historyLogs]);
    }
}
