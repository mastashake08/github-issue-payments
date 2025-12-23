<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\GitHubService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GitHubController extends Controller
{
    public function __construct(
        protected GitHubService $githubService
    ) {}

    /**
     * Redirect to GitHub for authentication.
     */
    public function redirect(): JsonResponse
    {
        $url = Socialite::driver('github')
            ->stateless()
            ->scopes(['user:email', 'repo', 'read:org'])
            ->redirect()
            ->getTargetUrl();

        return response()->json(['url' => $url]);
    }

    /**
     * Handle GitHub OAuth callback.
     */
    public function callback(): RedirectResponse
    {
        try {
            $githubUser = Socialite::driver('github')->stateless()->user();

            // Find or create user
            $user = User::updateOrCreate(
                [
                    'github_id' => $githubUser->getId(),
                ],
                [
                    'name' => $githubUser->getName() ?? $githubUser->getNickname(),
                    'email' => $githubUser->getEmail(),
                    'github_username' => $githubUser->getNickname(),
                    'github_token' => $githubUser->token,
                    'github_refresh_token' => $githubUser->refreshToken,
                    'email_verified_at' => now(), // GitHub email is verified
                    'password' => bcrypt(Str::random(32)), // Random password for OAuth users
                ]
            );

            // Log the user in and regenerate session
            Auth::login($user, remember: true);
            request()->session()->regenerate();

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Successfully connected with GitHub!');
        } catch (\Exception $e) {
            \Log::error('GitHub OAuth error: ' . $e->getMessage());
            return redirect()->route('login')
                ->with('error', 'Failed to authenticate with GitHub. Please try again.');
        }
    }

    /**
     * Disconnect GitHub account.
     */
    public function disconnect(): RedirectResponse
    {
        $user = Auth::user();

        $user->update([
            'github_id' => null,
            'github_username' => null,
            'github_token' => null,
            'github_refresh_token' => null,
        ]);

        return redirect()->route('profile.edit')
            ->with('success', 'GitHub account disconnected successfully!');
    }
}
