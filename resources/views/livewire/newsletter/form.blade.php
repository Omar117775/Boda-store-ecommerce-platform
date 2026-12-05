<div>
    @if ($subscribed)
        <p class="flex items-center gap-3 text-ivory" role="status">
            <svg class="h-4 w-4 shrink-0 text-gold" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                <path d="m3 8.5 3.2 3.2L13 4.9" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            {{ __('common.footer.subscribed') }}
        </p>
    @else
        <form wire:submit="subscribe" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="newsletter-email" class="sr-only">{{ __('common.footer.email_placeholder') }}</label>
                <input id="newsletter-email" type="email" wire:model="email"
                       placeholder="{{ __('common.footer.email_placeholder') }}"
                       autocomplete="email" dir="ltr"
                       class="w-full border-0 border-b border-ivory/30 bg-transparent py-3 text-ivory placeholder:text-ivory/40 focus:border-gold focus:outline-none">
                @error('email')
                    <p id="newsletter-form-email-error" role="alert" class="mt-2 text-[0.75rem] text-gold">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="btn btn-ghost-light shrink-0" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="subscribe">{{ __('common.actions.subscribe') }}</span>
                <span wire:loading wire:target="subscribe">{{ __('common.labels.loading') }}</span>
            </button>
        </form>
    @endif
</div>
