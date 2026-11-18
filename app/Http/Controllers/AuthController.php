<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('username', $request->username)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw new AuthenticationException();
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'role' => $user->role ?? 'anonymous'
        ]);
    }

    public function assignRole(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            throw new AuthorizationException();
        }

        $request->validate([
            'username' => 'required|string|exists:users,username',
            'role' => 'required|string|in:operator,admin',
        ]);

        if ($request->username === $request->user()->username && $request->role !== 'admin') {
            abort(409, 'Admin cannot drop own admin role');
        }

        $user = User::where('username', $request->username)->first();
        $user->role = $request->role;
        $user->save();

        return response()->noContent();
    }
}
