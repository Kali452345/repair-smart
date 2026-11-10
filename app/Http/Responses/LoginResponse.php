<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;

class LoginResponse implements LoginResponseContract
{
    /**
     * Create an HTTP response that represents the object.
     */
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        $fallback = $this->safeUrl((string) Fortify::redirects('login'), $request, '/account');
        $intended = $request->session()->pull('url.intended', $fallback);

        return redirect()->to($this->safeUrl((string) $intended, $request, $fallback));
    }

    private function safeUrl(string $url, Request $request, string $fallback): string
    {
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//') && ! str_contains($url, '\\')) {
            return $url;
        }

        $origin = $request->getSchemeAndHttpHost();

        if ($url === $origin || str_starts_with($url, $origin.'/')) {
            return $url;
        }

        return $fallback;
    }
}
