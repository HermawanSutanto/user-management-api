<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6', // Flutter Anda memvalidasi min 6
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422); // 422 Unprocessable Entity
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'avatar_url'=> ''
        ]);

        // Kirim respon 201 Created (sesuai standar API)
        return response()->json([
            'message' => 'Registrasi berhasil',
            'user' => $user
        ], 201);
    }

    /**
     * [POST] /api/login
     * Login user dan mengembalikan token.
     */
    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');

        if (Auth::attempt($credentials)) {
            $user = Auth::user();
            
            // Buat token
            $token = $user->createToken('user-management-token')->plainTextToken;

            // Respon ini SAMA PERSIS dengan yang diharapkan LoginController Flutter Anda
            return response()->json([
                'message' => 'Login successful',
                'token' => $token,
                'user' => $user
            ], 200);
        }

        // Gagal login
        return response()->json([
            'message' => 'Email atau password salah'
        ], 401); // 401 Unauthorized
    }

    /**
     * [POST] /api/logout (Wajib pakai token)
     * Logout user dan hapus token.
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout berhasil'
        ], 200);
    }
    
    /**
     * [GET] /api/user (Wajib pakai token)
     * Mengambil data user yang sedang login.
     */
    public function getAuthenticatedUser(Request $request)
    {
        return response()->json($request->user(), 200);
    }


    /**
     * [GET] /api/users (Wajib pakai token)
     * Menampilkan List User + Search + Pagination.
     */
    public function index(Request $request)
    {
        $query = User::query();

        // Fitur Search (berdasarkan nama atau email)
        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Fitur Pagination (Nilai Plus Anda)
        // Laravel otomatis membuat struktur JSON 'data', 'links', 'meta'
        $users = $query->paginate(10); // 10 user per halaman

        return response()->json($users, 200);
    }

    /**
     * [GET] /api/users/{user} (Wajib pakai token)
     * Menampilkan Detail User.
     */
    public function show(User $user)
    {
        // Laravel Route Model Binding akan otomatis fetch user by ID
        // dan return 404 jika tidak ditemukan.
        return response()->json($user, 200);
    }

    /**
     * [POST] /api/users/{user} (Wajib pakai token)
     * Edit Profile User.
     */
    public function update(Request $request, User $user)
    {
        // Validasi
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            // Pastikan email unik, KECUALI untuk user ini sendiri
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id),
            ],
            // 'avatar' adalah nama field di FormData Flutter
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048', // 2MB max
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        $dataToUpdate = [
            'name' => $request->name,
            'email' => $request->email,
        ];

        // Handle File Upload (Nilai Plus Avatar)
        if ($request->hasFile('avatar')) {
            // Hapus file avatar lama jika ada
            if ($user->avatar_url) {
                Storage::disk('public')->delete($user->avatar_url);
            }

            // Simpan file baru
            // Ini akan menyimpan di 'storage/app/public/avatars'
            $path = $request->file('avatar')->store('avatars', 'public');
            $dataToUpdate['avatar_url'] = $path;
        }

        $user->update($dataToUpdate);

        // Kirim kembali data user yang sudah diupdate
        return response()->json([
            'message' => 'Profile berhasil diperbarui',
            'user' => $user
        ], 200);
    }
}
