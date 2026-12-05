<?php

namespace App\Livewire\Account;

use App\Http\Middleware\SetLocale;
use App\Rules\EgyptianPhone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class Profile extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $locale = 'ar';

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    public function mount(): void
    {
        $user = Auth::user();

        $this->name = $user->name;
        $this->email = (string) $user->email;
        $this->phone = (string) $user->phone;
        $this->locale = $user->locale ?: 'ar';
    }

    public function saveProfile(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['required', 'string', new EgyptianPhone],
            'locale' => ['required', Rule::in(SetLocale::SUPPORTED)],
        ], attributes: [
            'name' => __('account.auth.name'),
            'email' => __('account.auth.email'),
            'phone' => __('account.auth.phone'),
            'locale' => __('account.profile.language'),
        ]);

        $emailChanged = mb_strtolower($validated['email']) !== mb_strtolower((string) $user->email);

        $user->fill([
            'name' => $validated['name'],
            'email' => mb_strtolower($validated['email']),
            'phone' => EgyptianPhone::normalise($validated['phone']),
            'locale' => $validated['locale'],
        ]);

        // Changing the address invalidates the previous verification.
        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        session([SetLocale::SESSION_KEY => $validated['locale']]);

        $this->dispatch('toast', message: __('account.profile.saved'), type: 'success');
        $this->redirect(route('account.profile'), navigate: false);
    }

    public function updatePassword(): void
    {
        $validated = $this->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', 'confirmed:newPasswordConfirmation', Password::min(8)],
        ], attributes: [
            'currentPassword' => __('account.auth.current_password'),
            'newPassword' => __('account.auth.new_password'),
        ]);

        $user = Auth::user();

        if (! Hash::check($validated['currentPassword'], $user->password)) {
            $this->addError('currentPassword', __('account.security.wrong_current'));

            return;
        }

        $user->forceFill(['password' => Hash::make($validated['newPassword'])])->save();

        // Keep this session signed in, invalidate every other one.
        Auth::logoutOtherDevices($validated['newPassword']);

        $this->reset(['currentPassword', 'newPassword', 'newPasswordConfirmation']);
        $this->dispatch('toast', message: __('account.security.changed'), type: 'success');
    }

    public function render()
    {
        return view('livewire.account.profile');
    }
}
