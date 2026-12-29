<?php

namespace App\Livewire\Account;

use App\Actions\Account\ConfirmTwoFactorSetup;
use App\Actions\Account\VerifySecondFactor;
use App\Livewire\Concerns\RequiresRecentPassword;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Livewire\Component;

class TwoFactorSettings extends Component
{
    use RequiresRecentPassword;

    /** Encrypted in the session until the new device is confirmed. Never a public property. */
    private const PENDING_SECRET = 'two_factor.pending_secret';

    private const SECRET_LENGTH = 32;

    public string $code = '';

    /**
     * Shown in one response only. Not public, so it never enters Livewire's page state.
     *
     * @var list<string>
     */
    private array $newRecoveryCodes = [];

    public function beginSetup(VerifySecondFactor $verify, TwoFactorAuthenticationProvider $provider): void
    {
        if (! $this->passwordWasConfirmedRecently()) {
            return;
        }

        if ($this->user()->hasEnabledTwoFactorAuthentication()) {
            $verify->handle($this->user(), $this->pullCode());
        }

        session()->put(self::PENDING_SECRET, Crypt::encryptString($provider->generateSecretKey(self::SECRET_LENGTH)));
        $this->resetErrorBag();
    }

    public function cancelSetup(): void
    {
        session()->forget(self::PENDING_SECRET);
        $this->reset('code');
        $this->resetErrorBag();
    }

    public function confirmSetup(ConfirmTwoFactorSetup $confirm): void
    {
        $secret = $this->pendingSecret();

        if ($secret === null || ! $this->passwordWasConfirmedRecently()) {
            return;
        }

        $this->newRecoveryCodes = $confirm->handle($this->user(), $secret, $this->pullCode());
        session()->forget(self::PENDING_SECRET);
        $this->resetErrorBag();
    }

    public function regenerateRecoveryCodes(VerifySecondFactor $verify, GenerateNewRecoveryCodes $generate): void
    {
        if (! $this->passwordWasConfirmedRecently()) {
            return;
        }

        $verify->handle($this->user(), $this->pullCode());
        $generate($this->user());
        $this->newRecoveryCodes = $this->user()->recoveryCodes();
        $this->resetErrorBag();
    }

    public function disable(VerifySecondFactor $verify, DisableTwoFactorAuthentication $disable): void
    {
        abort_if($this->user()->requiresTwoFactor(), 403);

        if (! $this->passwordWasConfirmedRecently()) {
            return;
        }

        $verify->handle($this->user(), $this->pullCode());
        $disable($this->user());
        $this->resetErrorBag();
    }

    public function render(): View
    {
        $secret = $this->pendingSecret();

        return view('livewire.account.two-factor-settings', [
            'enabled' => $this->user()->hasEnabledTwoFactorAuthentication(),
            'required' => $this->user()->requiresTwoFactor(),
            'secret' => $secret,
            'qrCode' => $secret === null ? null : $this->qrCode($secret),
            'recoveryCodes' => $this->newRecoveryCodes,
        ]);
    }

    private function user(): User
    {
        return Auth::user();
    }

    private function pullCode(): string
    {
        return $this->pull('code');
    }

    private function pendingSecret(): ?string
    {
        $encrypted = session(self::PENDING_SECRET);

        return $encrypted === null ? null : Crypt::decryptString($encrypted);
    }

    /** Uses an unsaved copy of the account, because Fortify draws the code from the stored secret. */
    private function qrCode(#[\SensitiveParameter] string $secret): string
    {
        return (clone $this->user())
            ->forceFill(['two_factor_secret' => Fortify::currentEncrypter()->encrypt($secret)])
            ->twoFactorQrCodeSvg();
    }
}
