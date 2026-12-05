<x-layouts.auth :title="__('account.auth.login_title')"
                :heading="__('account.auth.login_title')"
                :subheading="__('account.auth.login_subtitle')">

    <form method="POST" action="{{ route('login.store') }}" class="space-y-6">
        @csrf

        <div>
            <label for="email" class="field-label">{{ __('account.auth.email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}"
                   required autofocus autocomplete="email" dir="ltr"
                   class="field @error('email') field-error @enderror" @error('email') aria-invalid="true" aria-describedby="auth-login-email-error" @enderror>
            @error('email') <p id="auth-login-email-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
        </div>

        <div>
            <div class="flex items-baseline justify-between">
                <label for="password" class="field-label">{{ __('account.auth.password') }}</label>
                <a href="{{ route('password.request') }}" class="link-underline tap-target mb-2.5 text-[0.75rem] text-copper">
                    {{ __('account.auth.forgot') }}
                </a>
            </div>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                   class="field @error('password') field-error @enderror" @error('password') aria-invalid="true" aria-describedby="auth-login-password-error" @enderror>
            @error('password') <p id="auth-login-password-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
        </div>

        <label class="flex cursor-pointer items-center gap-2.5 py-2 text-sm">
            <input type="checkbox" name="remember" value="1"
                   class="h-4 w-4 rounded-none border-charcoal/30 text-copper focus:ring-copper focus:ring-offset-0">
            <span>{{ __('account.auth.remember') }}</span>
        </label>

        <button type="submit" class="btn btn-primary w-full">{{ __('account.auth.login') }}</button>

        <p class="text-center text-sm text-charcoal/65">
            {{ __('account.auth.no_account') }}
            <a href="{{ route('register') }}" class="tap-target link-underline text-copper">{{ __('account.auth.register') }}</a>
        </p>
    </form>
</x-layouts.auth>
