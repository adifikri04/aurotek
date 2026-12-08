<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        if (! Auth::check() || strtolower(Auth::user()->role) !== 'admin') {
            return redirect('/');
        }

        return view('user-management');
    }

    public function getUsers()
    {
        if (! Auth::check() || strtolower(Auth::user()->role) !== 'admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized']);
        }
        $users = User::all();

        return response()->json(['status' => 'success', 'data' => $users]);
    }

    public function store(Request $request)
    {
        if (! Auth::check() || strtolower(Auth::user()->role) !== 'admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized']);
        }

        $request->validate([
            'username' => 'required|string|max:100|unique:users',
            'password' => 'required|string|min:6',
            'role' => 'required|string',
        ]);

        try {
            $user = User::create([
                'username' => $request->username,
                'password_hash' => Hash::make($request->password),
                'role' => $request->role,
            ]);

            return response()->json(['status' => 'success', 'message' => 'User added successfully', 'data' => $user]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function destroy($id)
    {
        if (! Auth::check() || strtolower(Auth::user()->role) !== 'admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized']);
        }

        try {
            User::destroy($id);

            return response()->json(['status' => 'success', 'message' => 'User deleted successfully']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
}
