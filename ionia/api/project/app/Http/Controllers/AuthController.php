<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Helpers\JWT;

class AuthController extends Controller
{
    // Create a new user
    public function getUsers()
    {
        $users = User::all(['id', 'name']);
        return response()->json(['status' => 'success', 'users' => $users]);
    }
    public function create(Request $request)
    {
        // Validate incoming request data
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6'
        ]);

        if ($validator->fails()) {
            return ['status' => 'error', 'message' => $validator->errors()];
        }
        $lastUser = User::orderBy('user_id', 'desc')->first();
        $newUserId = $lastUser ? $lastUser->user_id + 1 : 1;
        // Create a new user
        $user = User::create([
            'user_id' => $newUserId,
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
        ]);

        // Generate a JWT token for the newly created user
        $tokenData = [
            'user' => [
                'id' => $user->user_id, // Use user_id instead of id
                'name' => $user->name,
                'email' => $user->email
            ],
            'exp' => (new \DateTime())->modify('+24 hours')->getTimestamp() // Token expires in 24 hours
        ];
        $token = Jwt::Encode($tokenData);

        return response()->json([
            'status' => 'success',
            'user' => $user,
            'token' => $token['token']
        ], 201);
    }


    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' => $validator->errors()], 422);
        }

        $user = User::where('name', $request->name)->first();

        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'User not found'], 404);
        }

        // Generate a JWT token with your existing logic
        $tokenData = [
            'user' => [
                'id' => $user->user_id,
                'name' => $user->name,
                'email' => $user->email
            ],
            'exp' => (new \DateTime())->modify('+24 hours')->getTimestamp()
        ];

        $token = JWT::encode($tokenData);

        // Set the token in a cookie
        $cookie = cookie('auth_token', $token['token'], 60 * 24, '/', null, false, true, false, 'Strict'); // 1-day expiry

        // Also return the token in the response body (for localStorage)
        return response()->json([
            'status' => 'success',
            'user' => $user,
            'token' => $token['token']
        ], 200)->cookie($cookie);
    }

    public function validateToken(Request $request)
{
    $authHeader = $request->header('Authorization');

    if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
        return response()->json(['status' => 'error', 'message' => 'Unauthorized - No token provided'], 401);
    }

    $token = substr($authHeader, 7);

    $isValid = JWT::validate($token);

    if (!$isValid) {
        return response()->json(['status' => 'error', 'message' => 'Unauthorized - Invalid token'], 401);
    }

    return response()->json(['status' => 'success', 'message' => 'Token is valid'], 200);
}
}