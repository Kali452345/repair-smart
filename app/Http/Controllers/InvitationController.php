<?php

namespace App\Http\Controllers;

use App\Invitations\InvitationRedeemer;
use App\Invitations\InvitationTokens;
use App\Models\ShopInvitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function show(string $token): View
    {
        $invitation = $this->activeInvitation($token);
        $shop = $invitation->shop;
        $existingUser = User::query()->where('email', $invitation->email)->first();
        $authenticatedUser = request()->user();

        $canRedeem = $authenticatedUser
            ? (strcasecmp($authenticatedUser->email, $invitation->email) === 0
                && $authenticatedUser->enabled)
            : ! $existingUser;

        return view('invitations.show', [
            'invitation' => $invitation,
            'shop' => $shop,
            'existingUser' => $existingUser,
            'authenticatedUser' => $authenticatedUser,
            'canRedeem' => $canRedeem,
        ]);
    }

    public function authenticate(string $token): RedirectResponse
    {
        $invitation = $this->activeInvitation($token);

        if (auth()->check() && auth()->user()->email === $invitation->email) {
            return redirect()->route('invite.show', ['token' => $token]);
        }

        session()->put('url.intended', route('invite.show', ['token' => $token]));

        return redirect()->route('login');
    }

    public function redeem(
        Request $request,
        string $token,
        InvitationRedeemer $redeemer,
    ): RedirectResponse {
        $result = $redeemer->redeem(
            token: $token,
            authenticatedUser: $request->user(),
            name: $request->input('name'),
            password: $request->input('password'),
            passwordConfirmation: $request->input('password_confirmation'),
        );

        if ($result->createdUser) {
            return redirect()
                ->route('login')
                ->with('status', 'Your account is ready. Sign in to continue.');
        }

        return redirect()->route('filament.shop.pages.dashboard', [
            'tenant' => $result->shop->slug,
        ]);
    }

    private function activeInvitation(string $token): ShopInvitation
    {
        $invitation = ShopInvitation::query()
            ->where('token_digest', InvitationTokens::digest($token))
            ->first();

        abort_unless(
            $invitation
                && $invitation->isActive()
                && $invitation->shop?->enabled,
            404,
        );

        return $invitation;
    }
}
