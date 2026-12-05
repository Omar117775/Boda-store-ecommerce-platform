<x-layouts.auth :title="__('account.auth.reset_title')" :heading="__('account.auth.reset_title')">

    <form method="POST" action="{{ route('password.update') }}" class="space-y-6">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="field-label">{{ __('account.auth.email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}"
                   required autocomplete="email" dir="ltr"
                   class="field @error('email') field-error @enderror" @error('email') aria-invalid="true" aria-describedby="auth-reset-password-email-error" @enderror>
            @error('email') <p id="auth-reset-password-email-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="field-label">{{ __('account.auth.new_password') }}</label>
            <input id="password" name="password" type="password" required autofocus autocomplete="new-password"
                   class="field @error('password') field-error @enderror" @error('password') aria-invalid="true" aria-describedby="auth-reset-password-password-error" @enderror>
            @error('password') <p id="auth-reset-password-password-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password_confirmation" class="field-label">{{ __('account.auth.password_confirm') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password"
                   required autocomplete="new-password" class="field">
        </div>

        <button type="submit" class="btn btn-primary w-full">{{ __('common.actions.save') }}</button>
    </form>
</x-layouts.auth>
