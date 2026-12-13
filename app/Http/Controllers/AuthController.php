<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'role' => 'required|in:admin,receptionist',
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $file = storage_path('app/private/staff.json');

        if (! File::exists($file)) {
            return back()->withErrors([
                'login' => 'No staff accounts found.',
            ]);
        }

        $staff = json_decode(File::get($file), true);

        if (! is_array($staff)) {
            return back()->withErrors([
                'login' => 'Staff account data is invalid.',
            ]);
        }

        foreach ($staff as $account) {
            if (
                ($account['role'] ?? '') === $request->role &&
                ($account['username'] ?? '') === $request->username &&
                isset($account['password']) &&
                Hash::check($request->password, $account['password'])
            ) {
                $request->session()->regenerate();

                $request->session()->put('staff', [
                    'username' => $account['username'],
                    'role' => $account['role'],
                ]);

                return $request->role === 'admin'
                    ? redirect('/admin')
                    : redirect('/receptionist');
            }
        }

        return back()->withErrors([
            'login' => 'Invalid username or password.',
        ]);
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('customer.home');
    }
}
