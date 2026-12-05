<div class="space-y-14">

    {{-- Details --}}
    <form wire:submit="saveProfile" class="grid max-w-2xl gap-6 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="pf-name" class="field-label">{{ __('account.auth.name') }}</label>
            <input id="pf-name" type="text" wire:model="name" autocomplete="name"
                   class="field @error('name') field-error @enderror" @error('name') aria-invalid="true" aria-describedby="account-profile-name-error" @enderror>
            @error('name') <p id="account-profile-name-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="pf-email" class="field-label">{{ __('account.auth.email') }}</label>
            <input id="pf-email" type="email" wire:model="email" autocomplete="email" dir="ltr"
                   class="field @error('email') field-error @enderror" @error('email') aria-invalid="true" aria-describedby="account-profile-email-error" @enderror>
            @error('email') <p id="account-profile-email-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="pf-phone" class="field-label">{{ __('account.auth.phone') }}</label>
            <input id="pf-phone" type="tel" wire:model="phone" autocomplete="tel" dir="ltr"
                   class="field tnum @error('phone') field-error @enderror" @error('phone') aria-invalid="true" aria-describedby="account-profile-phone-error" @enderror>
            @error('phone') <p id="account-profile-phone-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="pf-locale" class="field-label">{{ __('account.profile.language') }}</label>
            <select id="pf-locale" wire:model="locale" class="field">
                <option value="ar">{{ __('common.language.ar') }}</option>
                <option value="en">{{ __('common.language.en') }}</option>
            </select>
        </div>

        <div class="sm:col-span-2">
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveProfile">
                {{ __('common.actions.save') }}
            </button>
        </div>
    </form>

    {{-- Password --}}
    <form wire:submit="updatePassword" class="max-w-2xl border-t border-charcoal/12 pt-10">
        <h2 class="font-display text-xl">{{ __('account.security.title') }}</h2>
        <p class="mt-2 text-sm text-charcoal/65">{{ __('account.security.subtitle') }}</p>

        <div class="mt-6 grid gap-6 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="pf-current" class="field-label">{{ __('account.auth.current_password') }}</label>
                <input id="pf-current" type="password" wire:model="currentPassword" autocomplete="current-password"
                       class="field @error('currentPassword') field-error @enderror" @error('currentPassword') aria-invalid="true" aria-describedby="account-profile-currentPassword-error" @enderror>
                @error('currentPassword') <p id="account-profile-currentPassword-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="pf-new" class="field-label">{{ __('account.auth.new_password') }}</label>
                <input id="pf-new" type="password" wire:model="newPassword" autocomplete="new-password"
                       class="field @error('newPassword') field-error @enderror" @error('newPassword') aria-invalid="true" aria-describedby="account-profile-newPassword-error" @enderror>
                @error('newPassword') <p id="account-profile-newPassword-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="pf-confirm" class="field-label">{{ __('account.auth.password_confirm') }}</label>
                <input id="pf-confirm" type="password" wire:model="newPasswordConfirmation" autocomplete="new-password"
                       class="field">
            </div>

            <div class="sm:col-span-2">
                <button type="submit" class="btn btn-outline" wire:loading.attr="disabled" wire:target="updatePassword">
                    {{ __('common.actions.save') }}
                </button>
            </div>
        </div>
    </form>
</div>
