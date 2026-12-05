<x-layouts.auth :title="__('account.auth.register_title')"
                :heading="__('account.auth.register_title')"
                :subheading="__('account.auth.register_subtitle')">

    <form method="POST" action="{{ route('register.store') }}" class="space-y-6">
        @csrf

        <div>
            <label for="name" class="field-label">{{ __('account.auth.name') }}</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}"
                   required autofocus autocomplete="name"
                   class="field @error('name') field-error @enderror" @error('name') aria-invalid="true" aria-describedby="auth-register-name-error" @enderror>
            @error('name') <p id="auth-register-name-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="field-label">{{ __('account.auth.email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}"
                   required autocomplete="email" dir="ltr"
                   class="field @error('email') field-error @enderror" @error('email') aria-invalid="true" aria-describedby="auth-register-email-error" @enderror>
            @error('email') <p id="auth-register-email-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="phone" class="field-label">{{ __('account.auth.phone') }}</label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}"
                   required autocomplete="tel" dir="ltr" placeholder="01012345678"
                   class="field tnum @error('phone') field-error @enderror" @error('phone') aria-invalid="true" aria-describedby="auth-register-phone-error" @enderror>
            @error('phone') <p id="auth-register-phone-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="field-label">{{ __('account.auth.password') }}</label>
            <input id="password" name="password" type="password" required autocomplete="new-password"
                   class="field @error('password') field-error @enderror" @error('password') aria-invalid="true" aria-describedby="auth-register-password-error" @enderror>
            @error('password')
                <p id="auth-register-password-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p>
            @else
                <p class="mt-1.5 text-[0.75rem] text-charcoal/65">{{ __('account.security.subtitle') }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="field-label">{{ __('account.auth.password_confirm') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password"
                   required autocomplete="new-password" class="field">
        </div>

        <button type="submit" class="btn btn-primary w-full">{{ __('account.auth.register') }}</button>

        <p class="text-center text-sm text-charcoal/65">
            {{ __('account.auth.have_account') }}
            <a href="{{ route('login') }}" class="tap-target link-underline text-copper">{{ __('account.auth.login') }}</a>
        </p>
    </form>
</x-layouts.auth>
