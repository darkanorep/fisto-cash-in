<?php

namespace App\Http\Controllers;

use App\Events\UserLoggedIn;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{

    public function login(Request $request)
    {
        $credentials = $request->only('username', 'password');

        if (auth()->attempt($credentials)) {
            $user = auth()->user();
            $user->load([
                'roles',
                'charge',
            ]);
            $token = $user->createToken('auth_token')->plainTextToken;

            $permissions = $user->roles
                ->select('permissions')
                ->flatten()
                ->unique()
                ->values();

            $userData = $user->toArray();

            // Get first role name as string
            $userData['role'] = $user->roles->first()?->name ?? null;
            $userData['permissions'] = $permissions;
            $userData['charge'] = $user->charge;
            unset($userData['roles']);


            $cookie = cookie('sanctum', $token);

            event(new UserLoggedIn($user));

            return response()->json([
                'message' => 'Login successful',
                'access_token' => $token,
                'user' => $userData,
            ])->withCookie($cookie);
        }

        return response()->json(['message' => 'Invalid credentials'], 401);
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            // Revoke only this bearer token
            $token->delete();
        } elseif ($request->hasSession()) {
            // Log out only this browser session
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'Logged out successfully']);
    }

    public function changePassword(Request $request) {
        $request->validate([
            'new_password' => 'required|string|min:6|confirmed',
            'new_password_confirmation' => 'required|string|min:6',
        ]);
        $user = auth()->user();
        $user->password = bcrypt($request->input('new_password'));
        $user->save();

        return response()->json(['message' => 'Password changed successfully']);
    }

    public function resetPassword($id) {
        $this->authorize('admin');
        $user = User::find($id);

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $user->password = bcrypt($user->username);
        $user->save();

        return response()->json(['message' => 'Password reset successfully']);
    }
}
