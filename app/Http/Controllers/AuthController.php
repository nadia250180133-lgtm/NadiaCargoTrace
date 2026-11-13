<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    /**
     * Tampilkan formulir Login.
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    /**
     * Proses autentikasi Login.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate(); // Mencegah Session Fixation Attack

            // Catat ke Audit Log
            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'USER_LOGIN',
                'entity_type' => 'User',
                'entity_id' => Auth::id(),
                'description' => "User " . Auth::user()->name . " (" . Auth::user()->role . ") successfully logged in.",
                'ip_address' => $request->ip(),
            ]);

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'email' => 'Kredensial yang dimasukkan tidak cocok dengan data kami.',
        ])->onlyInput('email');
    }

    /**
     * Tampilkan formulir Pendaftaran Customer Baru.
     */
    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.register');
    }

    /**
     * Proses pendaftaran Customer baru.
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        // Customer yang mendaftar mandiri otomatis ber-role CUSTOMER (Slide 5)
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => User::ROLE_CUSTOMER,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        // Audit Log registrasi
        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'USER_REGISTER',
            'entity_type' => 'User',
            'entity_id' => $user->id,
            'description' => "New customer account registered: {$user->email}",
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('dashboard');
    }

    /**
     * Proses Logout.
     */
    public function logout(Request $request)
    {
        $userId = Auth::id();
        $userName = Auth::user() ? Auth::user()->name : 'User';

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken(); // Mencegah CSRF Reuse

        if ($userId) {
            AuditLog::create([
                'user_id' => $userId,
                'action' => 'USER_LOGOUT',
                'entity_type' => 'User',
                'entity_id' => $userId,
                'description' => "User {$userName} logged out.",
                'ip_address' => $request->ip(),
            ]);
        }

        return redirect()->route('login')->with('success', 'Anda telah berhasil logout.');
    }
}