<?php

namespace App\Http\Responses;

use App\Models\Shop;
use App\Models\User;
use Filament\Facades\Filament;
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

        $target = $this->safeUrl(is_string($intended) ? $intended : '', $request, $fallback);
        $user = $request->user();
        if ($user instanceof User && ! $this->canOpenDestination($user, $target)) {
            return redirect()->route('account')->with('account_destination_notice', 'You signed in successfully. Open a workspace available to this account.');
        }

        return redirect()->to($target);
    }

    private function canOpenDestination(User $user, string $target): bool
    {
        $path = trim(rawurldecode((string) parse_url($target, PHP_URL_PATH)), '/');
        if ($path === 'platform' || str_starts_with($path, 'platform/')) {
            return $user->canAccessPanel(Filament::getPanel('platform'));
        }

        if ($path === 'shop' || str_starts_with($path, 'shop/')) {
            $slug = explode('/', $path)[1] ?? null;
            if ($slug === null) {
                return $user->canAccessPanel(Filament::getPanel('shop'));
            }

            $shop = Shop::query()->where('slug', $slug)->where('enabled', true)->first();

            return $shop && $user->canAccessTenant($shop);
        }

        return true;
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
