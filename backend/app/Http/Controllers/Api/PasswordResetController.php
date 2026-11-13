<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class PasswordResetController extends Controller
{
    // 1. Permintaan Kirim Tautan/Kode Reset Password ke Email
    public function sendResetToken(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $user = User::where('email', $request->email)->first();

        // Jika akun tidak memiliki email terdaftar, tolak sesuai aturan
        if (!$user || empty($user->email)) {
            return response()->json([
                'message' => 'Akun tidak memiliki email terdaftar atau email tidak ditemukan.'
            ], 404);
        }

        // Buat token reset acak
        $token = Str::random(60);

        // Simpan token ke tabel password_resets bawaan Laravel
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => bcrypt($token),
                'created_at' => now()
            ]
        );

        // Kirim email menggunakan Mail facade (akan ditangkap oleh Mailpit secara lokal)
        // Catatan: Pastikan konfigurasi .env mailer diatur ke 'smtp', host '127.0.0.1', port '1025'
        Mail::raw(
            "Halo {$user->name},\n\nKami menerima permintaan untuk mereset password akun Anda. Gunakan token/tautan berikut untuk mereset password Anda:\nToken: {$token}\n\nJika Anda tidak merasa meminta ini, abaikan email ini.",
            function ($message) use ($user) {
                $message->to($user->email);
                $message->subject('Reset Password - Kedai Kopi Senja');
            }
        );

        return response()->json([
            'message' => 'Tautan atau kode reset password telah dikirim ke email. Silakan cek server Mailpit.'
        ]);
    }

    // 2. Eksekusi Reset Password menggunakan Token
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'token' => 'required|string',
            'password' => 'required|string|min:8|confirmed', // password_confirmation
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $request->email)->first();

        if (!$record) {
            return response()->json(['message' => 'Token reset tidak valid atau kedaluwarsa.'], 400);
        }

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response()->json(['message' => 'Pengguna tidak ditemukan.'], 404);
        }

        // Perbarui password pengguna dan tandai wajib ganti password jika diperlukan
        $user->update([
            'password' => bcrypt($request->password),
            'must_change_password' => false,
        ]);

        // Hapus token setelah digunakan
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return response()->json([
            'message' => 'Password berhasil diubah. Silakan login kembali dengan password baru.'
        ]);
    }
}