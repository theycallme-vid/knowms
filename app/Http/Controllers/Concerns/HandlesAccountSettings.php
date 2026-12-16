<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Logika bersama halaman Pengaturan Akun.
 * Dipakai oleh PengaturanAkunController pada folder tiap role
 * (dataentry, validator, superadmin) agar perilaku tetap seragam.
 */
trait HandlesAccountSettings
{
    /** Nama view blade milik role, mis. 'dataentry.pengaturanakun' */
    abstract protected function settingsView(): string;

    /** Nama route halaman pengaturan akun milik role, mis. 'dataentry.pengaturanAkun' */
    abstract protected function settingsRoute(): string;

    public function index()
    {
        \App\Models\User::ensureAvatarColumn();
        $user = Auth::user()->load(['role', 'direktorat']);

        return view($this->settingsView(), [
            'user' => $user,
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validateWithBag('profile', [
            'nama'  => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:50', Rule::unique('tusers', 'email')->ignore($user->id)],
        ], [
            'nama.required'  => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email'    => 'Format email tidak valid.',
            'email.unique'   => 'Email sudah digunakan oleh akun lain.',
        ]);

        $user->update([
            'nama'  => trim($validated['nama']),
            'email' => strtolower(trim($validated['email'])),
        ]);

        return redirect()->route($this->settingsRoute())
            ->with('success', 'Profil akun berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $request->validateWithBag('password', [
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required'         => 'Kata sandi baru wajib diisi.',
            'password.confirmed'        => 'Konfirmasi kata sandi baru tidak sama.',
            'password.different'        => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
            'password.min'              => 'Kata sandi baru minimal 8 karakter.',
        ]);

        if (!Hash::check($request->input('current_password'), $user->password)) {
            return redirect()->route($this->settingsRoute(), ['tab' => 'keamanan'])
                ->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.'], 'password');
        }

        $plainPassword = (string) $request->input('password');
        $user->password = $plainPassword; // otomatis di-hash (cast 'hashed')
        $user->password_encrypted = $user->isAdmin()
            ? null
            : \Illuminate\Support\Facades\Crypt::encryptString($plainPassword);
        $user->save();

        return redirect()->route($this->settingsRoute(), ['tab' => 'keamanan'])
            ->with('success', 'Kata sandi berhasil diperbarui.');
    }

    public function updateAvatar(Request $request)
    {
        \App\Models\User::ensureAvatarColumn();
        $user = Auth::user();

        $request->validateWithBag('avatar', [
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
        ], [
            'avatar.required' => 'Pilih foto profil terlebih dahulu.',
            'avatar.image'    => 'File harus berupa gambar.',
            'avatar.mimes'    => 'Format foto harus JPG, PNG, WEBP, atau GIF.',
            'avatar.max'      => 'Ukuran foto maksimal 2 MB.',
        ]);

        $dir = public_path('uploads/avatars');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        // Blokir eksekusi skrip PHP pada folder unggahan avatar
        $htaccessPath = $dir . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($htaccessPath)) {
            @file_put_contents($htaccessPath, "<FilesMatch \"\\.(php|phtml|phar|cgi|pl|py|sh)$\">\n    Require all denied\n</FilesMatch>\n");
        }

        // Hapus foto lama milik user jika ada
        $this->removeStoredAvatarFile($user->avatar);

        $file = $request->file('avatar');
        $detectedExt = strtolower((string) $file->extension());
        $extMap = [
            'jpg'  => 'jpg',
            'jpeg' => 'jpg',
            'png'  => 'png',
            'webp' => 'webp',
            'gif'  => 'gif',
        ];
        $ext = $extMap[$detectedExt] ?? 'png';
        $filename = 'user_' . $user->id . '_' . time() . '.' . $ext;
        $file->move($dir, $filename);

        $user->avatar = 'uploads/avatars/' . $filename;
        $user->save();

        return redirect()->route($this->settingsRoute())
            ->with('success', 'Foto profil berhasil disimpan ke akun Anda.');
    }

    public function deleteAvatar()
    {
        \App\Models\User::ensureAvatarColumn();
        $user = Auth::user();

        $this->removeStoredAvatarFile($user->avatar);
        $user->avatar = null;
        $user->save();

        return redirect()->route($this->settingsRoute())
            ->with('success', 'Foto profil berhasil dihapus.');
    }

    private function removeStoredAvatarFile(?string $relativePath): void
    {
        $clean = ltrim(trim((string) $relativePath), '/');
        if ($clean === '' || !str_starts_with($clean, 'uploads/avatars/')) {
            return;
        }
        $fullPath = public_path($clean);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}

