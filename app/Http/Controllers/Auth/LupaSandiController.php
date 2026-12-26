<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\ResetPasswordOtpMail;
use App\Models\HRD;
use App\Models\PasswordResetOtp;
use App\Models\Pelamar;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;

class LupaSandiController extends Controller
{
    private const OTP_EXPIRY_MINUTES = 10;
    private const MAX_ATTEMPTS = 5;
    private const RESEND_COOLDOWN_SECONDS = 60;

    /**
     * Display the Forgot Password / OTP / Reset form.
     */
    public function showForm(Request $request)
    {
        if ($request->boolean('fresh')) {
            session()->forget(['reset_email', 'reset_step', 'otp_verified', 'reset_otp_sent_at']);
            if ($request->filled('role')) {
                session(['reset_role' => $request->query('role')]);
            }
        }

        $step = session('reset_step', 'email');
        $email = session('reset_email', '');
        $role = session('reset_role', $request->query('role', 'pelamar'));

        $resendCooldown = 0;
        if ($step === 'otp' && $email !== '') {
            $lastSent = session('reset_otp_sent_at');
            if ($lastSent) {
                $elapsed = now()->timestamp - (int) $lastSent;
                $resendCooldown = max(0, self::RESEND_COOLDOWN_SECONDS - $elapsed);
            }
        }

        return Inertia::render('Auth/ForgotPassword', [
            'step'           => $step,
            'email'          => $email,
            'role'           => $role,
            'resendCooldown' => $resendCooldown,
            'expiryMinutes'  => self::OTP_EXPIRY_MINUTES,
            'status'         => session('status'),
            'error'          => session('error'),
        ]);
    }

    /**
     * Open the OTP verification step directly from the signed link in the email.
     */
    public function openOtpFromLink(Request $request)
    {
        if (!$request->hasValidSignature()) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Tautan verifikasi OTP tidak valid atau telah kedaluwarsa. Silakan minta kode OTP baru.']);
        }

        $email = trim((string) $request->query('email', ''));
        $record = PasswordResetOtp::where('email', $email)->latest('id')->first();

        if (!$record || $record->isExpired()) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Kode OTP sudah kedaluwarsa atau sudah digunakan. Silakan minta kode OTP baru.']);
        }

        session([
            'reset_email'       => $record->email,
            'reset_role'        => $record->role,
            'reset_step'        => 'otp',
            'otp_verified'      => false,
            'reset_otp_sent_at' => $record->last_sent_at?->timestamp,
        ]);

        return redirect()->route('password.request')
            ->with('status', 'Silakan masukkan 6 digit kode OTP yang tertera di email Anda.');
    }

    /**
     * Handle Email submission and send OTP via email (TC09, TC10).
     */
    public function sendOtp(Request $request)
    {
        $email = trim((string) $request->input('email', ''));

        if ($email === '') {
            return back()->withErrors(['email' => 'Email tidak boleh kosong!']);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return back()->withErrors(['email' => 'Format email tidak valid!']);
        }

        // Check if email exists in HRD or Pelamar
        $hrd = HRD::where('email', $email)->first();
        $pelamar = Pelamar::where('email', $email)->first();

        if (!$hrd && !$pelamar) {
            return back()->withErrors(['email' => 'Email tidak ditemukan!']);
        }

        $role = $hrd ? 'hrd' : 'pelamar';
        $nama = $hrd
            ? ($hrd->nama_pengguna ?? 'HRD')
            : ($pelamar->nama_lengkap ?? 'Pelamar');

        $existing = PasswordResetOtp::where('email', $email)->latest('id')->first();
        if ($existing && $existing->last_sent_at && $existing->last_sent_at->diffInSeconds(now()) < self::RESEND_COOLDOWN_SECONDS) {
            $sisa = self::RESEND_COOLDOWN_SECONDS - (int) $existing->last_sent_at->diffInSeconds(now());
            session([
                'reset_email'       => $email,
                'reset_role'        => $role,
                'reset_step'        => 'otp',
                'reset_otp_sent_at' => $existing->last_sent_at->timestamp,
            ]);

            return back()->withErrors(['email' => "Mohon tunggu {$sisa} detik sebelum mengirim ulang kode OTP."]);
        }

        if (!$this->issueAndSendOtp($email, $role, $nama)) {
            return back()->withErrors(['email' => 'Gagal mengirim email OTP. Silakan coba beberapa saat lagi.']);
        }

        return back()->with('status', 'Konfirmasi telah dikirim: cek email mu');
    }

    /**
     * Resend OTP to the email stored in session.
     */
    public function resendOtp()
    {
        $email = session('reset_email');
        if (!$email) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Sesi telah kedaluwarsa, silakan masukkan email kembali.']);
        }

        $hrd = HRD::where('email', $email)->first();
        $pelamar = Pelamar::where('email', $email)->first();

        if (!$hrd && !$pelamar) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Email tidak ditemukan!']);
        }

        $role = $hrd ? 'hrd' : 'pelamar';
        $nama = $hrd
            ? ($hrd->nama_pengguna ?? 'HRD')
            : ($pelamar->nama_lengkap ?? 'Pelamar');

        $existing = PasswordResetOtp::where('email', $email)->latest('id')->first();
        if ($existing && $existing->last_sent_at && $existing->last_sent_at->diffInSeconds(now()) < self::RESEND_COOLDOWN_SECONDS) {
            $sisa = self::RESEND_COOLDOWN_SECONDS - (int) $existing->last_sent_at->diffInSeconds(now());
            return back()->withErrors(['kode' => "Mohon tunggu {$sisa} detik sebelum mengirim ulang kode OTP."]);
        }

        if (!$this->issueAndSendOtp($email, $role, $nama)) {
            return back()->withErrors(['kode' => 'Gagal mengirim ulang email OTP. Silakan coba lagi.']);
        }

        return back()->with('status', 'Kode OTP baru telah dikirim ke email Anda.');
    }

    /**
     * Handle OTP verification (TC11, TC12).
     */
    public function verifyOtp(Request $request)
    {
        $kode = trim((string) $request->input('kode', ''));
        $email = session('reset_email');

        if (!$email) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Sesi telah kedaluwarsa, silakan masukkan email kembali.']);
        }

        if (!preg_match('/^\d{6}$/', $kode)) {
            return back()->withErrors(['kode' => 'Kode OTP tidak valid!']);
        }

        $record = PasswordResetOtp::where('email', $email)->latest('id')->first();

        if (!$record) {
            return back()->withErrors(['kode' => 'Kode OTP tidak ditemukan. Silakan kirim ulang kode OTP.']);
        }

        if ($record->isExpired()) {
            return back()->withErrors(['kode' => 'Kode OTP telah kedaluwarsa. Silakan kirim ulang kode OTP.']);
        }

        if ($record->attempts >= self::MAX_ATTEMPTS) {
            return back()->withErrors(['kode' => 'Terlalu banyak percobaan salah. Silakan kirim ulang kode OTP baru.']);
        }

        if (!Hash::check($kode, $record->otp_hash)) {
            $record->increment('attempts');
            return back()->withErrors(['kode' => 'Kode OTP tidak valid!']);
        }

        $record->update([
            'verified_at' => now(),
        ]);

        session([
            'reset_step'   => 'new_password',
            'otp_verified' => true,
        ]);

        return back()->with('status', 'Kode OTP terkonfirmasi!');
    }

    /**
     * Handle new password submission (TC13, TC14).
     */
    public function resetPassword(Request $request)
    {
        $kataSandiBaru = (string) $request->input('kata_sandi_baru', '');
        $konfirmasi = (string) $request->input('kata_sandi_baru_confirmation', $request->input('konfirmasi_kata_sandi', ''));

        if ($kataSandiBaru === '' || $konfirmasi === '') {
            return back()->withErrors(['kata_sandi_baru' => 'Password tidak boleh kosong!']);
        }

        if ($kataSandiBaru !== $konfirmasi) {
            return back()->withErrors([
                'kata_sandi_baru_confirmation' => 'Password salah!',
                'kata_sandi_baru'              => 'Password salah!',
            ]);
        }

        $email = session('reset_email');
        $role = session('reset_role', 'pelamar');
        $otpVerified = session('otp_verified') === true;

        if (!$email || !$otpVerified) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Sesi telah kedaluwarsa, silakan coba lagi.']);
        }

        $record = PasswordResetOtp::where('email', $email)
            ->whereNotNull('verified_at')
            ->latest('id')
            ->first();

        if (!$record || $record->isExpired()) {
            session()->forget(['reset_email', 'reset_step', 'otp_verified', 'reset_otp_sent_at']);
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Sesi verifikasi OTP telah kedaluwarsa, silakan ulangi dari awal.']);
        }

        // Update password for corresponding user
        $hashed = Hash::make($kataSandiBaru);
        if ($role === 'hrd') {
            HRD::where('email', $email)->update([
                'kata_sandi' => $hashed,
            ]);
            $redirectRoute = route('hrd.auth.showLogin');
        } else {
            Pelamar::where('email', $email)->update([
                'kata_sandi' => $hashed,
            ]);
            User::where('email', $email)->update([
                'password' => $hashed,
            ]);
            $redirectRoute = route('pelamar.auth.showLogin');
        }

        // Delete used OTP records and clean up session
        PasswordResetOtp::where('email', $email)->delete();
        session()->forget(['reset_email', 'reset_role', 'reset_step', 'otp_verified', 'reset_otp_sent_at']);

        return redirect($redirectRoute)->with('status', 'Kata sandi baru berhasil dibuat!');
    }

    /**
     * Generate a 6-digit OTP, store hashed copy in DB, and send email.
     */
    private function issueAndSendOtp(string $email, string $role, string $nama): bool
    {
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        PasswordResetOtp::where('email', $email)->delete();

        $record = PasswordResetOtp::create([
            'email'        => $email,
            'role'         => $role,
            'otp_hash'     => Hash::make($otp),
            'expires_at'   => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
            'attempts'     => 0,
            'verified_at'  => null,
            'last_sent_at' => now(),
        ]);

        $otpUrl = URL::temporarySignedRoute(
            'password.otpLink',
            now()->addMinutes(self::OTP_EXPIRY_MINUTES),
            ['email' => $email]
        );

        try {
            Mail::to($email)->send(new ResetPasswordOtpMail($otp, $nama, self::OTP_EXPIRY_MINUTES, $otpUrl));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email OTP reset kata sandi', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);
            $record->delete();
            return false;
        }

        session([
            'reset_email'       => $email,
            'reset_role'        => $role,
            'reset_step'        => 'otp',
            'otp_verified'      => false,
            'reset_otp_sent_at' => $record->last_sent_at->timestamp,
        ]);

        return true;
    }
}
