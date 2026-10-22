<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * Validate and reset the user's password.
     *
     * @param array<string, string> $input
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        // Alleen nieuwe klantaccounts moeten nog geactiveerd worden.
        $isFirstActivation = $user->hasRole('customer')
            && $user->password_activated_at === null
            && ! $user->hasVerifiedEmail();

        $user->forceFill([
            'password' => $input['password'],
            ...($isFirstActivation ? [
                'password_activated_at' => now(),
            ] : []),
        ])->save();

        // Laravel verstuurt via Registered een verificatiemail
        // wanneer de gebruiker MustVerifyEmail implementeert.
        if ($isFirstActivation) {
            event(new Registered($user));
        }
    }
}