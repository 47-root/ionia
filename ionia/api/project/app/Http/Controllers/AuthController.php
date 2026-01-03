<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use App\Helpers\JWT;
use App\Helpers\Form;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;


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
        'password' => 'required|string|min:6'  // Ensure password confirmation is handled
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => 'error',
            'message' => $validator->errors()
        ], 422);
    }

    // Create a new user with a hashed password
    $lastUser = User::orderBy('user_id', 'desc')->first();
    $newUserId = $lastUser ? $lastUser->user_id + 1 : 1;

    $user = User::create([
        'name' => $request->name,
        'email' => $request->email,
        'password' => Hash::make($request->password),  // Hash the password before saving
        'user_id' => $newUserId  // Assign a unique user_id
    ]);

    // Generate a JWT token for the newly created user
    $tokenData = [
        'user' => [
            'id' => $user->user_id,
            'name' => $user->name,
            'email' => $user->email
        ],
        'exp' => (new \DateTime())->modify('+3 hours')->getTimestamp() // Token expires in 3 hours
    ];

    $token = JWT::encode($tokenData); // Ensure the JWT secret key is in .env

    // Return the response with user details and the JWT token
    return response()->json([
        'status' => 'success',
        'message' => 'User registered successfully',
        'user' => $user,
        'token' => $token
    ], 201);
}

    public function login(Request $request)
    {

            $user = User::where('email', $request->email)->first();
            if (!$user) {
                return response()->json(['status' => 'error', 'message' => 'user not found'], 401);
            }

            if (!Hash::check($request->password, $user->password)) {
                return response()->json(['status' => 'error', 'message' => 'Invalid password'], 401);
            }

            // Generate JWT token for authenticated user
            $tokenData = [
                'user' => [
                    'id' => $user->user_id,
                    'name' => $user->name,
                    'email' => $user->email
                ],
                'exp' => (new \DateTime())->modify('+3 hours')->getTimestamp() // Token expires in 24 hours
            ];
            $token = JWT::encode($tokenData); // Ensure your JWT secret is in .env

            // Return token and user details in response
            return response()->json([
                'status' => 'success',
                'user' => $user,
                'token' => $token
            ], 200);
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