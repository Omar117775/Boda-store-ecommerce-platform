<div>
    @if ($sent)
        <div role="status" class="flex items-start gap-4 border border-forest/25 bg-forest/5 p-6">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-forest" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <path d="m4 10.5 4 4L16 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <p class="text-sm leading-relaxed text-forest">{{ __('pages.contact.sent') }}</p>
        </div>
    @else
        <form wire:submit="send" class="grid gap-6 sm:grid-cols-2">

            {{-- Honeypot, hidden from people and assistive technology alike. --}}
            <div aria-hidden="true" class="hidden">
                <label for="contact-website">Website</label>
                <input id="contact-website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
            </div>

            <div>
                <label for="contact-name" class="field-label">{{ __('pages.contact.name') }}</label>
                <input id="contact-name" type="text" wire:model.blur="name" autocomplete="name"
                       class="field @error('name') field-error @enderror" @error('name') aria-invalid="true" aria-describedby="contact-form-name-error" @enderror>
                @error('name') <p id="contact-form-name-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="contact-email" class="field-label">{{ __('pages.contact.email') }}</label>
                <input id="contact-email" type="email" wire:model.blur="email" autocomplete="email" dir="ltr"
                       class="field @error('email') field-error @enderror" @error('email') aria-invalid="true" aria-describedby="contact-form-email-error" @enderror>
                @error('email') <p id="contact-form-email-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="contact-phone" class="field-label">
                    {{ __('pages.contact.phone') }}
                    <span class="normal-case tracking-normal text-charcoal/65">({{ __('common.labels.optional') }})</span>
                </label>
                <input id="contact-phone" type="tel" wire:model.blur="phone" autocomplete="tel" dir="ltr"
                       class="field tnum @error('phone') field-error @enderror" @error('phone') aria-invalid="true" aria-describedby="contact-form-phone-error" @enderror>
                @error('phone') <p id="contact-form-phone-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="contact-subject" class="field-label">{{ __('pages.contact.subject') }}</label>
                <input id="contact-subject" type="text" wire:model.blur="subject"
                       class="field @error('subject') field-error @enderror" @error('subject') aria-invalid="true" aria-describedby="contact-form-subject-error" @enderror>
                @error('subject') <p id="contact-form-subject-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="contact-message" class="field-label">{{ __('pages.contact.message') }}</label>
                <textarea id="contact-message" wire:model.blur="message" rows="5"
                          class="field resize-none @error('message') field-error @enderror" @error('message') aria-invalid="true" aria-describedby="contact-form-message-error" @enderror></textarea>
                @error('message') <p id="contact-form-message-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="send">
                    <span wire:loading.remove wire:target="send">{{ __('pages.contact.send') }}</span>
                    <span wire:loading wire:target="send" class="flex items-center gap-2">
                        <span class="h-3 w-3 animate-spin rounded-full border border-ivory/60 border-t-transparent"></span>
                        {{ __('common.labels.loading') }}
                    </span>
                </button>
            </div>
        </form>
    @endif
</div>
