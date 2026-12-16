<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LayananAkademikController extends Controller
{
    /**
     * Nomor Hotline WhatsApp default jika belum diset di .env
     */
    public const DEFAULT_WHATSAPP = '6281234567890';

    /**
     * Halaman Kontak Layanan Akademik (Direct Page, Tanpa Modal):
     * Dapat diakses oleh Mahasiswa Aktif maupun Pengunjung (Guest).
     * - Bagian Atas: Panggilan Suara (Audio Only) terintegrasi WebRTC / Jitsi Meet
     * - Bagian Bawah: Informasi Hotline WhatsApp resmi + QR Code scan mandiri untuk ponsel pengguna
     */
    public function kontak(Request $request)
    {
        $isGuest = session('is_guest', false) || session('nama_fakultas') === 'Guest';
        $hasStudentSession = session('tsession_id') && (session('kode_fakultas') || session('nrp'));
        $hasAnySession = $isGuest || $hasStudentSession || session('tsession_id') || Auth::check();

        if (!$hasAnySession) {
            return redirect()->route('portal')->with('error', 'Silakan masuk melalui Portal Mahasiswa atau mode Tamu (Guest) terlebih dahulu.');
        }

        $user = Auth::user();
        $userName = 'Mahasiswa';
        $userRole = 'Mahasiswa';
        $userEmail = '';
        $isStaff = false;

        if ($user) {
            $userName = $user->nama ?? $user->name ?? 'Petugas Akademik';
            $userRole = $user->role?->nama ?? $user->role?->name ?? 'Petugas Layanan Akademik';
            $userEmail = $user->email ?? '';
            $isStaff = true;
        } elseif ($isGuest) {
            $userName = 'Pengunjung (Guest)';
            $userRole = 'Tamu / Guest';
        } else {
            $namaFak = session('nama_fakultas');
            $kodeFak = session('kode_fakultas');
            $tahunAng = session('tahun_angkatan');

            if ($namaFak && $namaFak !== 'Umum (Semua Fakultas)') {
                $userName = 'Mahasiswa ' . $namaFak . ($tahunAng ? ' (' . $tahunAng . ')' : '');
                $userRole = 'Mahasiswa ' . $namaFak;
            } elseif ($kodeFak) {
                $userName = 'Mahasiswa (Kode ' . $kodeFak . ')';
                $userRole = 'Mahasiswa';
            } else {
                $userName = 'Mahasiswa KMS';
                $userRole = 'Mahasiswa';
            }
        }


        // Data Hotline WhatsApp Resmi
        $rawWa = preg_replace('/\D+/', '', (string) (config('app.whatsapp_hotline') ?: self::DEFAULT_WHATSAPP)) ?? '';
        if (str_starts_with($rawWa, '0')) {
            $rawWa = '62' . substr($rawWa, 1);
        }
        $whatsappNumber = $rawWa !== '' ? $rawWa : self::DEFAULT_WHATSAPP;
        $localWa = str_starts_with($whatsappNumber, '62') ? substr($whatsappNumber, 2) : $whatsappNumber;
        $formattedWaNumber = '+62 ' . implode('-', array_filter([
            substr($localWa, 0, 3),
            substr($localWa, 3, 4),
            substr($localWa, 7),
        ], fn ($p) => $p !== ''));
        $whatsappDefaultText = $isGuest
            ? "Halo Admin Layanan Akademik KMS, saya pengunjung (Guest) ingin berkonsultasi mengenai pertanyaan/informasi akademik yang belum saya temukan di FAQ."
            : "Halo Admin Layanan Akademik KMS, saya mahasiswa ingin berkonsultasi mengenai pertanyaan/informasi akademik yang belum saya temukan di FAQ.";
        $waUrl = "https://wa.me/{$whatsappNumber}?text=" . urlencode($whatsappDefaultText);
        $settings = \App\Models\Setting::allIntValues();

        return view('layanan.kontak', [
            'userName'             => $userName,
            'userRole'             => $userRole,
            'userEmail'            => $userEmail,
            'isStaff'              => $isStaff,
            'whatsappNumber'       => $whatsappNumber,
            'formattedWaNumber'    => $formattedWaNumber,
            'waUrl'                => $waUrl,
            'backUrl'              => $isGuest ? route('guest.faq') : route('mahasiswa.faq'),
            'endSessionUrl'        => $isGuest ? route('guest.end-session') : route('portal.end-session'),
            'idleTimeoutSeconds'   => $settings['idle_timeout_seconds'] ?? 30,
            'idleCountdownSeconds' => $settings['idle_countdown_seconds'] ?? 10,
        ]);
    }
}
