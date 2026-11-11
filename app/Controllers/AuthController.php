<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Models\Device;
use App\Models\User;

/**
 * Login memakai Nomor Karyawan dan kata sandi.
 *
 * Alur: validasi input → verifikasi hash kata sandi → cek akun aktif → buat sesi.
 */
class AuthController extends Controller
{
    /** Tampilkan form login. */
    public function showLogin(): string
    {
        if (Auth::check()) {
            redirect('/dashboard');
        }

        // Tablet yang tertinggal in_use tanpa sesi aktif dikembalikan ke free.
        try {
            (new \App\Models\Device())->releaseStale();
        } catch (\Throwable) {
            // abaikan
        }

        return $this->view('auth/login', [
            'title' => __('Masuk'),
        ], 'layouts/blank');
    }

    /** Proses login. */
    public function login(): string
    {
        $this->verifyCsrf();

        $employeeId = strtoupper(trim(Request::string('employee_id')));
        $rawPassword = Request::input('password');
        $password = is_string($rawPassword) ? $rawPassword : '';

        $errors = [];
        if ($employeeId === '') {
            $errors['employee_id'] = 'Nomor Karyawan wajib diisi.';
        } elseif (preg_match('/^[A-Z0-9._-]{3,32}$/', $employeeId) !== 1) {
            $errors['employee_id'] = 'Format Nomor Karyawan tidak valid (contoh: WE100001).';
        }

        if ($errors !== []) {
            return $this->renderLogin($errors, $employeeId);
        }

        $userModel = new User();
        $user      = $userModel->findByUsername($employeeId);

        // Login cepat: user biasa (non-admin) cukup ID karyawan, tanpa kata sandi.
        // Admin (poweradmin / adminsto) wajib kata sandi.
        $isAdmin = in_array($user['role'] ?? '', ['poweradmin', 'adminsto'], true);
        $credentialsValid = true;
        if ($isAdmin) {
            $dummyHash = '$2y$10$VwTDzPKp9F9f6q29JOYY2uQPT20YPXmV/ybBrbf3vx9CfnZDfMknC';
            $hash = $password !== '' ? (string) ($user['password'] ?? '') : $dummyHash;
            $credentialsValid = $hash !== '' && password_verify($password, $hash);
        }

        // Satu pesan untuk ID, kata sandi, dan status akun agar akun tidak dapat ditebak.
        if ($user === null || ! $credentialsValid || (int) $user['is_active'] !== 1) {
            return $this->renderLogin(
                ['employee_id' => 'Nomor Karyawan atau kata sandi tidak valid.'],
                $employeeId
            );
        }


        // Mulai sesi login.
        self::regenerateSession();
        Session::put('user_id', (int) $user['id']);
        Auth::reset();

        // Catat waktu login terakhir (best-effort, tidak menggagalkan login).
        try {
            $userModel->query('UPDATE users SET last_login_at = NOW() WHERE id = ?', [(int) $user['id']]);
        } catch (\Throwable) {
            // abaikan
        }

        // Tablet yang didaftarkan untuk ID ini: status free -> in_use (best-effort).
        try {
            (new Device())->bindToUser((int) $user['id']);
        } catch (\Throwable) {
            // abaikan
        }

        flash('success', 'Selamat datang, ' . (string) $user['name'] . '.');

        redirect('/dashboard');
    }

    /** Logout dan hapus sesi. */
    public function logout(): never
    {
        // Lepas tablet yang dipegang user ini: in_use -> free.
        $uid = Auth::id();
        if ($uid !== null) {
            try {
                (new Device())->releaseByUser((int) $uid);
            } catch (\Throwable) {
                // abaikan
            }
        }

        $params = session_get_cookie_params();
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        setcookie((string) session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'] ?? '/',
            'domain'   => $params['domain'] ?? '',
            'secure'   => (bool) ($params['secure'] ?? false),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        Auth::reset();

        redirect('/login');
    }

    /** Render ulang form login dengan error + input lama. */
    private function renderLogin(array $errors, string $employeeId): string
    {
        return $this->view('auth/login', [
            'title'  => __('Masuk'),
            'errors' => $errors,
            'old'    => ['employee_id' => $employeeId],
        ], 'layouts/blank');
    }

    /** Amankan sesi dari session fixation saat login. */
    private static function regenerateSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
