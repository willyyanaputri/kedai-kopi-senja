<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CustomerAuthController extends Controller
{
    // 1. Registrasi Akun Pelanggan dari APK
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => ['required', 'string', 'regex:/^08[0-9]{8,11}$/', 'unique:users,phone'], // Validasi nomor HP minimal 10 digit, angka, unik
            'password' => 'required|string|min:8', // Password minimal 8 karakter
        ]);

        $customer = User::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'role' => 'pelanggan',
            'must_change_password' => false,
        ]);

        // Buat Sanctum Token untuk autentikasi API
        $token = $customer->createToken('customer_token')->plainTextToken;

        return response()->json([
            'message' => 'Registrasi berhasil.',
            'token' => $token,
            'data' => $customer
        ], 201);
    }

    // 2. Login Pelanggan menggunakan Nomor HP & Password
    public function login(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'password' => 'required|string',
        ]);

        $customer = User::where('phone', $request->phone)->where('role', 'pelanggan')->first();

        if (!$customer || !Hash::check($request->password, $customer->password)) {
            throw ValidationException::withMessages([
                'phone' => ['Nomor HP atau password salah.'],
            ]);
        }

        $token = $customer->createToken('customer_token')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil.',
            'token' => $token,
            'must_change_password' => $customer->must_change_password, // Cek apakah wajib ganti password
            'data' => $customer
        ]);
    }

    // 3. Ganti Password Pelanggan
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|different:current_password',
        ]);

        /** @var \App\Models\User $customer */
        $customer = $request->user();

        if (!Hash::check($request->current_password, $customer->password)) {
            return response()->json(['message' => 'Password lama tidak sesuai.'], 422);
        }

        $customer->update([
            'password' => Hash::make($request->new_password),
            'must_change_password' => false, // Status wajib ganti password diset false setelah diganti
        ]);

        return response()->json(['message' => 'Password berhasil diubah.']);
    }

    // 4. Logout
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Berhasil logout.']);
    }
}