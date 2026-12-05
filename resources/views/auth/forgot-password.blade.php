<x-layouts.auth :title="__('account.auth.reset_title')"
                :heading="__('account.auth.reset_title')"
                :subheading="__('account.auth.reset_subtitle')">

    <form method="POST" action="{{ route('password.email') }}" class="space-y-6">
        @csrf

        <div>
            <label for="email" class="field-label">{{ __('account.auth.email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}"
                   required autofocus autocomplete="email" dir="ltr"
                   class="field @error('email') field-error @enderror" @error('email') aria-invalid="true" aria-describedby="auth-forgot-password-email-error" @enderror>
            @error('email') <p id="auth-forgot-password-email-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="btn btn-primary w-full">{{ __('account.auth.send_link') }}</button>

        <p class="text-center text-sm">
            <a href="{{ route('login') }}" class="link-underline text-copper">{{ __('common.actions.back') }}</a>
        </p>
    </form>
</x-layouts.auth>
