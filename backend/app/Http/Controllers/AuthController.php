<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $r)
    {
        $r->validate([
            'email' => 'required_without:username',
            'username' => 'required_without:email',
            'password' => 'required'
        ]);

        $login = trim((string) $r->input('email', $r->input('username', '')));
        $password = (string) $r->password;

        $u = User::where('status', 1)
            ->where(function ($q) use ($login) {
                $q->whereRaw('LOWER(email) = ?', [mb_strtolower($login)])
                    ->orWhereRaw('LOWER(name) = ?', [mb_strtolower($login)]);
            })
            ->first();

        if (!$u) {
            return response()->json(['message' => 'User not found: '.$login], 401);
        }

        $passwordMatches = Hash::check($password, $u->password);

        if (!$passwordMatches && $u->password === $password) {
            $u->forceFill([
                'password' => Hash::make($password)
            ])->save();
            $passwordMatches = true;
        }

        if (!$passwordMatches) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        return response()->json([
            'token' => $u->createToken('dms')->plainTextToken,
            'user' => $u
        ]);
    }

    public function me(Request $r)
    {
        return $r->user();
    }

    public function logout(Request $r)
    {
        $r->user()->currentAccessToken()?->delete();

        return ['message' => 'Logged out'];
    }
}