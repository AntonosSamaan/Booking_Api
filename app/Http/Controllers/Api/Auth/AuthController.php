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

/**
 * @group Authentication
 *
 * Endpoints for registering, logging in, and logging out.
 */
class AuthController extends Controller
{

    /**
     * Register a new user
     *
     * Creates a new user account with role "user" or "organizer" (role "admin" cannot
     * be set through this endpoint) and sends an OTP verification email.
     *
     * @bodyParam name string required The user's full name. Example: John Doe
     * @bodyParam email string required A unique, valid email address. Example: john@example.com
     * @bodyParam password string required Strong password (min 8 chars, upper+lower+number+symbol). Example: Passw0rd!23
     * @bodyParam role string The account role, either "user" or "organizer". Defaults to "user". Example: organizer
     *
     * @response 201 {
     *   "success": true,
     *   "message": "User Created Successfully",
     *   "token": "1|abcdef123456",
     *   "user": {
     *     "id": 1,
     *     "name": "John Doe",
     *     "email": "john@example.com",
     *     "role": "user"
     *   }
     * }
     * @response 422 {
     *   "success": false,
     *   "errors": {
     *     "email": ["The email has already been taken."]
     *   }
     * }
     */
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
                'role' => 'nullable|string|in:user,organizer',
            ],

            [
                'password.*' => 'Password must be strong (uppercase, lowercase, number, symbol).',
                'role.in' => 'Role must be either user or organizer.'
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



    /**
     * Login
     *
     * Authenticates a user and returns a Sanctum API token. The email must already
     * be verified (see Email Verification endpoints) before login is allowed.
     *
     * @bodyParam email string required The user's email address. Example: john@example.com
     * @bodyParam password string required The user's password. Example: Passw0rd!23
     *
     * @response 200 {
     *   "status": true,
     *   "message": "Login Successfully",
     *   "token": "2|abcdef123456",
     *   "user": {
     *     "id": 1,
     *     "name": "John Doe",
     *     "email": "john@example.com",
     *     "role": "user"
     *   }
     * }
     * @response 401 {
     *   "status": false,
     *   "message": "Unauthorized"
     * }
     * @response 403 {
     *   "status": false,
     *   "message": "Please verify your email first"
     * }
     */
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



    /**
     * Logout
     *
     * Revokes the current access token, effectively logging the authenticated user out.
     *
     * @authenticated
     *
     * @response 200 {
     *   "status": true,
     *   "message": "Logout Successfully"
     * }
     */
    public function logout(Request $request)
    {

        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => true,
            'message' => 'Logout Successfully',
        ], 200);
    }
}
