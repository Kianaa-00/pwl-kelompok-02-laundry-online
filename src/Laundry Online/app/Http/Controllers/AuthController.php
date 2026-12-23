<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('login');
    }

    public function showRegister()
    {
        return view('register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'whatsapp' => ['required', 'string', 'max:20', 'unique:users,whatsapp'],
            // Saat online/produksi, tambahkan ->uncompromised()
            'password' => ['required', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()],
        ]);

        // Role dipaksa server-side (tidak pernah dari input form)
        $user = new User([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'whatsapp' => $validated['whatsapp'],
            'password' => $validated['password'], // otomatis di-hash oleh cast 'hashed'
        ]);
        $user->role = 'pelanggan';
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('status', 'Registrasi berhasil. Selamat datang di Amar Laundry!');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $input = trim((string) $request->input('email'));
        $fieldType = filter_var($input, FILTER_VALIDATE_EMAIL) ? 'email' : 'whatsapp';

        $credentials = [
            $fieldType => $input,
            'password' => (string) $request->password,
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            /** @var \App\Models\User $user */
            $user = Auth::user();
            $intended = session()->pull('url.intended');

            $intendedPath = $intended ? strtolower((string) parse_url($intended, PHP_URL_PATH)) : '';
            $isAdminIntended = $intendedPath === '/admin' || str_starts_with($intendedPath, '/admin/');

            // Tolak non-admin yang mencoba masuk lewat intended URL /admin
            if ($isAdminIntended && ! $user->hasRole('admin')) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withErrors(['email' => 'Akun Anda tidak memiliki akses ke halaman admin.'])
                    ->onlyInput('email');
            }

            if ($user->hasRole('admin')) {
                return redirect()->to($intended ?: route('admin.dashboardadmn'));
            }

            return redirect()->to($intended ?: route('dashboard'));
        }

        return back()
            ->withErrors(['email' => 'Email / Nomor WhatsApp atau kata sandi salah.'])
            ->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah berhasil logout.');
    }
}