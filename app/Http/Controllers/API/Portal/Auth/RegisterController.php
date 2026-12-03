<?php

namespace App\Http\Controllers\API\Portal\Auth;

use App\Http\Controllers\BaseController;
use App\Http\Requests\Auth\RegisterRequest;
use App\Mail\WelcomeMail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class RegisterController extends BaseController
{
    /**
     * Register a new user
     *
     * @param RegisterRequest $request
     * @return JsonResponse
     */
    public function register(RegisterRequest $request) : JsonResponse
    {
        try {

            $user = User::query()->create([
                'name'     => $request->input('name'),
                'email'    => $request->input('email'),
                'password' => bcrypt($request->input('password')),
            ]);

            $token = $user->createToken('auth_token')->plainTextToken;

            // A warm hello and a "confirm your email" link. Neither can break sign-up: both are logged and swallowed
            // on failure, and the account is created and signed in regardless.
            try {
                Mail::to($user->email, $user->name)->send(new WelcomeMail([
                    'guest'    => $user->name ?: 'there',
                    'home_url' => rtrim((string) config('app.frontend_url'), '/'),
                ]));
            } catch (\Throwable $e) {
                Log::warning('Welcome email was not sent for user ' . $user->id . ': ' . $e->getMessage());
            }

            $user->sendEmailVerificationNotification();   // already self-guarded (see User model)

            return $this->sendSuccess([
                'user'  => $user,
                'token' => $token,
            ], 'User registered successfully.');

        } catch (\Exception $e) {
            return $this->sendError('Error', ['errors' => $e->getMessage()], 500);
        }
    }
}
