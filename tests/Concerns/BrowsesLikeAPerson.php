<?php

namespace Tests\Concerns;

use App\Models\User;
use Illuminate\Testing\TestResponse;

/**
 * Laravel's test client keeps one session object in memory, which hides mistakes in session handling. These
 * helpers store sessions in the database and carry only the cookie between requests, as a real browser does.
 */
trait BrowsesLikeAPerson
{
    private ?string $sessionCookie = null;

    protected function useRealSessions(): void
    {
        config(['session.driver' => 'database']);
        $this->forgetRequestState();
    }

    protected function browse(string $method, string $uri, array $data = []): TestResponse
    {
        $this->forgetRequestState();

        if ($this->sessionCookie !== null) {
            $this->withCookie(config('session.cookie'), $this->sessionCookie);
        }

        $response = $this->call($method, $uri, $data, $this->prepareCookiesForRequest());
        $this->sessionCookie = $response->getCookie(config('session.cookie'))?->getValue() ?? $this->sessionCookie;

        return $response;
    }

    protected function signIn(User $user, string $password = 'password'): TestResponse
    {
        return $this->browse('POST', route('login.store'), ['email' => $user->email, 'password' => $password]);
    }

    /** Leaves the current browser as it is and continues in another one. Returns the cookie of the first. */
    protected function openAnotherBrowser(): ?string
    {
        $previous = $this->sessionCookie;
        $this->sessionCookie = null;
        $this->defaultCookies = [];

        return $previous;
    }

    protected function returnToBrowser(?string $cookie): void
    {
        $this->sessionCookie = $cookie;
    }

    private function forgetRequestState(): void
    {
        $this->app->make('session')->forgetDrivers();
        $this->app->make('auth')->forgetGuards();
        $this->app->forgetInstance('auth.driver');
        $this->app->forgetInstance('session.store');
        $this->app->forgetInstance('redirect');
    }
}
