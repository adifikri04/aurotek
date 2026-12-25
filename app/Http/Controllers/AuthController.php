<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required',
            'password' => 'required',
            'role' => 'required',
        ]);

        $user = User::where('username', $request->email)->first();

        if ($user) {
            // Check password (handling both plain text for our demo and properly hashed passwords)
            $isHash = str_starts_with($user->password_hash, '$2y$') || str_starts_with($user->password_hash, '$argon');

            $passwordMatches = false;
            if ($isHash) {
                $passwordMatches = Hash::check($request->password, $user->password_hash);
            } else {
                $passwordMatches = ($request->password === $user->password_hash);
            }

            if ($passwordMatches) {

                $dbRole = strtolower($user->role);
                $uiRole = strtolower($request->role);

                if ($dbRole === $uiRole || ($uiRole === 'technician' && $dbRole === 'staff')) {
                    $intendedUrl = $request->session()->pull('url.intended');

                    // Replace any previous user session cleanly to prevent cross-account bleed
                    if (Auth::check()) {
                        Auth::logout();
                    }
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    // Log the user in via Laravel Session and persist the selected workspace role
                    Auth::login($user);
                    session(['active_role' => $uiRole]);
                    $request->session()->save();

                    $redirectUrl = 'staff';
                    if ($uiRole === 'admin') {
                        $redirectUrl = 'admin';
                    } elseif ($uiRole === 'technician') {
                        $redirectUrl = 'technician';
                    }

                    return response()->json([
                        'status' => 'success',
                        'role' => $uiRole,
                        'redirect' => $redirectUrl,
                        'redirect_url' => is_string($intendedUrl) && $intendedUrl !== '' ? $intendedUrl : null,
                    ]);
                } else {
                    return response()->json(['status' => 'error', 'message' => "Role mismatch. You don't have $request->role privileges."]);
                }
            }
        }

        return response()->json(['status' => 'error', 'message' => 'Invalid Email or Password.']);
    }

    /**
     * Log out the authenticated user and clear session state.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'redirect' => '/']);
        }

        return redirect('/');
    }
}
