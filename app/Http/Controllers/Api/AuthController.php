<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * For User Registration
     */
    public function UserRegister(Request $request)
    {
        $validateUser = Validator::make($request->all(), [
            'name' => 'required|string|max:50',
            'email' => 'required|string|email|unique:users,email',
            'password' => 'required|min:8|confirmed'
        ]);

        if ($validateUser->fails()) {
            return response()->json([
                'status' => false,
                'error' => $validateUser->errors()->all(),
            ], 422);
        }

        try {
            $user = User::create([
                'name' => $request->email,
                'email' => $request->email,
                'password' => $request->password,
            ]);

            return response()->json([
                'status' => true,
                'message' => 'User Created Successfully',
                'user' => $user,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'User Registration failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * For User Login
     */
    public function UserLogin(Request $request)
    {
        $validateUser = Validator::make($request->all(), [
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        if ($validateUser->fails()) {
            return response()->json([
                'status' => false,
                'error' => $validateUser->errors()->all(),
            ], 422);
        }

        try {

            if (Auth::attempt(['email' => $request->email, 'password' => $request->password])) {
                $token = Auth::user()->createToken("API TOKEN")->plainTextToken;
                return response()->json([
                    'status' => true,
                    'message' => 'User Logged In Successfully',
                    'token' => $token,
                ], 200);
            } else {
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid Wrong email or password',
                ], 401);
            }
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'User Login failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * For User Logout
     */
    public function UserLogout(Request $request)
    {
        try {

            Auth::user()->tokens()->delete();

            return response()->json([
                'status' => true,
                'message' => 'User Logged Out Successfully',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'User Logout failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
