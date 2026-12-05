<div>
    @if ($formOpen)
        <form wire:submit="save" class="mb-10 border border-charcoal/12 bg-ivory-50 p-6">
            <h2 class="font-display text-lg">
                {{ $editingId ? __('account.addresses.edit') : __('account.addresses.add') }}
            </h2>

            <div class="mt-6 grid gap-6 sm:grid-cols-2">
                <div>
                    <label for="ad-label" class="field-label">
                        {{ __('account.addresses.label') }}
                        <span class="normal-case tracking-normal text-charcoal/65">({{ __('common.labels.optional') }})</span>
                    </label>
                    <input id="ad-label" type="text" wire:model.blur="label"
                           placeholder="{{ __('account.addresses.label_placeholder') }}" class="field">
                </div>

                <div>
                    <label for="ad-name" class="field-label">{{ __('checkout.contact.name') }}</label>
                    <input id="ad-name" type="text" wire:model.blur="fullName"
                           class="field @error('fullName') field-error @enderror" @error('fullName') aria-invalid="true" aria-describedby="account-addresses-fullName-error" @enderror>
                    @error('fullName') <p id="account-addresses-fullName-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="ad-phone" class="field-label">{{ __('checkout.contact.phone') }}</label>
                    <input id="ad-phone" type="tel" wire:model.blur="phone" dir="ltr"
                           class="field tnum @error('phone') field-error @enderror" @error('phone') aria-invalid="true" aria-describedby="account-addresses-phone-error" @enderror>
                    @error('phone') <p id="account-addresses-phone-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="ad-gov" class="field-label">{{ __('checkout.address.governorate') }}</label>
                    <select id="ad-gov" wire:model.live="governorateId"
                            class="field @error('governorateId') field-error @enderror" @error('governorateId') aria-invalid="true" aria-describedby="account-addresses-governorateId-error" @enderror>
                        <option value="">{{ __('checkout.address.governorate_placeholder') }}</option>
                        @foreach ($governorates as $governorate)
                            <option value="{{ $governorate->id }}">{{ $governorate->name }}</option>
                        @endforeach
                    </select>
                    @error('governorateId') <p id="account-addresses-governorateId-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="ad-city" class="field-label">{{ __('checkout.address.city') }}</label>
                    @if ($cities->isNotEmpty())
                        <select id="ad-city" wire:model.blur="city" class="field @error('city') field-error @enderror" @error('city') aria-invalid="true" aria-describedby="account-addresses-city-error" @enderror>
                            <option value="">{{ __('checkout.address.city_placeholder') }}</option>
                            @foreach ($cities as $cityOption)
                                <option value="{{ $cityOption->name }}">{{ $cityOption->name }}</option>
                            @endforeach
                        </select>
                    @else
                        <input id="ad-city" type="text" wire:model.blur="city"
                               class="field @error('city') field-error @enderror" @error('city') aria-invalid="true" aria-describedby="account-addresses-city-error" @enderror>
                    @endif
                    @error('city') <p id="account-addresses-city-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="ad-street" class="field-label">{{ __('checkout.address.street') }}</label>
                    <input id="ad-street" type="text" wire:model.blur="streetAddress"
                           class="field @error('streetAddress') field-error @enderror" @error('streetAddress') aria-invalid="true" aria-describedby="account-addresses-streetAddress-error" @enderror>
                    @error('streetAddress') <p id="account-addresses-streetAddress-error" role="alert" class="mt-1.5 text-[0.75rem] text-[#A8453A]">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-3 gap-4 sm:col-span-2">
                    <div>
                        <label for="ad-building" class="field-label">{{ __('checkout.address.building') }}</label>
                        <input id="ad-building" type="text" wire:model.blur="building" class="field tnum">
                    </div>
                    <div>
                        <label for="ad-apt" class="field-label">{{ __('checkout.address.apartment') }}</label>
                        <input id="ad-apt" type="text" wire:model.blur="apartment" class="field tnum">
                    </div>
                    <div>
                        <label for="ad-landmark" class="field-label">{{ __('checkout.address.landmark') }}</label>
                        <input id="ad-landmark" type="text" wire:model.blur="landmark" class="field">
                    </div>
                </div>

                <label class="flex cursor-pointer items-center gap-2.5 text-sm sm:col-span-2">
                    <input type="checkbox" wire:model="isDefault"
                           class="h-4 w-4 rounded-none border-charcoal/30 text-copper focus:ring-copper focus:ring-offset-0">
                    <span>{{ __('checkout.address.set_default') }}</span>
                </label>

                <div class="flex gap-3 sm:col-span-2">
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                        {{ __('common.actions.save') }}
                    </button>
                    <button type="button" wire:click="cancel" class="btn btn-outline">
                        {{ __('common.actions.cancel') }}
                    </button>
                </div>
            </div>
        </form>
    @else
        <button type="button" wire:click="create" class="btn btn-primary mb-8">
            {{ __('account.addresses.add') }}
        </button>
    @endif

    @if ($addresses->isEmpty())
        <div class="border-y border-charcoal/12 py-16 text-center">
            <p class="text-sm text-charcoal/65">{{ __('account.addresses.empty') }}</p>
        </div>
    @else
        <ul class="grid gap-5 sm:grid-cols-2">
            @foreach ($addresses as $address)
                <li wire:key="address-{{ $address->id }}"
                    @class([
                        'relative border p-5',
                        'border-copper' => $address->is_default,
                        'border-charcoal/12' => ! $address->is_default,
                    ])>

                    @if ($address->is_default)
                        <span class="badge badge-sale absolute end-4 top-4">{{ __('account.addresses.default') }}</span>
                    @endif

                    @if ($address->label)
                        <p class="eyebrow">{{ $address->label }}</p>
                    @endif

                    <address class="mt-2 space-y-1 text-sm not-italic leading-relaxed text-charcoal/75">
                        <p class="font-medium text-charcoal">{{ $address->full_name }}</p>
                        <p><bdi>{{ $address->street_address }}</bdi></p>
                        @if ($address->building || $address->apartment)
                            <p class="tnum">
                                @if ($address->building) {{ __('checkout.building') }} {{ $address->building }} @endif
                                @if ($address->apartment) · {{ __('checkout.apartment') }} {{ $address->apartment }} @endif
                            </p>
                        @endif
                        @if ($address->landmark) <p><bdi>{{ $address->landmark }}</bdi></p> @endif
                        <p>{{ $address->city }}, {{ $address->governorate?->name }}</p>
                        <p class="tnum" dir="ltr">{{ $address->phone }}</p>
                    </address>

                    <div class="mt-5 flex flex-wrap items-center gap-4 border-t border-charcoal/10 pt-4 text-[0.75rem]">
                        <button type="button" wire:click="edit({{ $address->id }})"
                                class="tap-target link-underline text-copper">{{ __('common.actions.edit') }}</button>

                        @unless ($address->is_default)
                            <button type="button" wire:click="makeDefault({{ $address->id }})"
                                    class="tap-target link-underline text-charcoal/65">{{ __('account.addresses.make_default') }}</button>
                        @endunless

                        <button type="button" wire:click="delete({{ $address->id }})"
                                wire:confirm="{{ __('account.addresses.delete_confirm') }}"
                                class="tap-target link-underline ms-auto text-charcoal/65">{{ __('common.actions.remove') }}</button>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
