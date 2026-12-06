<?php

namespace App\Http\Controllers\API\Portal\Auth;

use App\Http\Controllers\BaseController;
use App\Http\Requests\Auth\RegisterRequest;
use App\Mail\WelcomeMail;
use App\Models\User;
use App\Support\Mail\DeferMail;
use Illuminate\Http\JsonResponse;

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

            // A warm hello and a "confirm your email" link. Both are deferred past the response and
            // self-guarded (see DeferMail), so a slow or dead mail server can never delay or break sign-up.
            DeferMail::send($user->email, $user->name, new WelcomeMail([
                'guest'    => $user->name ?: 'there',
                'home_url' => rtrim((string) config('app.frontend_url'), '/'),
            ]));

            $user->sendEmailVerificationNotification();   // deferred + self-guarded (see User model)

            return $this->sendSuccess([
                'user'  => $user,
                'token' => $token,
            ], 'User registered successfully.');

        } catch (\Exception $e) {
            return $this->sendError('Error', ['errors' => $e->getMessage()], 500);
        }
    }
}
