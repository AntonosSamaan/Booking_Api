<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Notifications\EmailVerificationNotify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{

    public function register(Request $request)
    {

        $validator = Validator::make(
            $request->all(),
            [
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255|unique:users,email',
                'password' => [
                    'required',
                    Password::min(8)
                        ->letters()
                        ->mixedCase()
                        ->numbers()
                        ->symbols()
                ],
            ],

            [
                'password.*' => 'Password must be strong (uppercase, lowercase, number, symbol).'
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }


        // Create User
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role ?? 'user',
            'password' => Hash::make($request->password)
        ]);


        // Send Verification Email Notification
        $user->notify(new EmailVerificationNotify());


        // Create Token
        $token = $user->createToken('ApiToken')->plainTextToken;


        return response()->json([
            'success' => true,
            'message' => 'User Created Successfully',
            'token' => $token,
            'user' => new UserResource($user)
        ], 201);
    }



    public function login(LoginRequest $request)
    {

        $request->validated();

        $user = User::where('email', $request->email)->first();


        // Check Email & Password
        if (!$user || !Hash::check($request->password, $user->password)) {

            return response()->json([
                'status' => false,
                'message' => 'Unauthorized'
            ], 401);
        }


        // Check Email Verification
        if (!$user->hasVerifiedEmail()) {

            return response()->json([
                'status' => false,
                'message' => 'Please verify your email first'
            ], 403);
        }


        // Create Token
        $token = $user->createToken('API TOKEN')->plainTextToken;


        return response()->json([
            'status' => true,
            'message' => 'Login Successfully',
            'token' => $token,
            'user' => new UserResource($user),
        ], 200);
    }



    public function logout(Request $request)
    {

        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => true,
            'message' => 'Logout Successfully',
        ], 200);
    }
}