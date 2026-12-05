<?php

namespace App\Livewire\Account;

use App\Models\Address;
use App\Models\City;
use App\Rules\EgyptianPhone;
use App\Services\ShippingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Addresses extends Component
{
    public bool $formOpen = false;

    public ?int $editingId = null;

    public string $label = '';

    public string $fullName = '';

    public string $phone = '';

    public ?int $governorateId = null;

    public string $city = '';

    public string $streetAddress = '';

    public string $building = '';

    public string $apartment = '';

    public string $landmark = '';

    public bool $isDefault = false;

    protected function rules(): array
    {
        return [
            'label' => ['nullable', 'string', 'max:60'],
            'fullName' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', new EgyptianPhone],
            'governorateId' => ['required', 'integer', 'exists:governorates,id'],
            'city' => ['required', 'string', 'max:120'],
            'streetAddress' => ['required', 'string', 'min:5', 'max:255'],
            'building' => ['nullable', 'string', 'max:60'],
            'apartment' => ['nullable', 'string', 'max:60'],
            'landmark' => ['nullable', 'string', 'max:160'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'fullName' => __('checkout.contact.name'),
            'phone' => __('checkout.contact.phone'),
            'governorateId' => __('checkout.address.governorate'),
            'city' => __('checkout.address.city'),
            'streetAddress' => __('checkout.address.street'),
        ];
    }

    public function create(): void
    {
        $this->resetForm();
        $this->fullName = Auth::user()->name;
        $this->phone = (string) Auth::user()->phone;
        $this->formOpen = true;
    }

    public function edit(int $id): void
    {
        $address = $this->ownedAddress($id);

        if (! $address) {
            return;
        }

        $this->editingId = $address->id;
        $this->label = (string) $address->label;
        $this->fullName = $address->full_name;
        $this->phone = $address->phone;
        $this->governorateId = $address->governorate_id;
        $this->city = $address->city;
        $this->streetAddress = $address->street_address;
        $this->building = (string) $address->building;
        $this->apartment = (string) $address->apartment;
        $this->landmark = (string) $address->landmark;
        $this->isDefault = $address->is_default;
        $this->formOpen = true;
    }

    public function save(): void
    {
        $validated = $this->validate();
        $user = Auth::user();

        $address = $this->editingId
            ? $this->ownedAddress($this->editingId)
            : new Address(['user_id' => $user->id]);

        if (! $address) {
            return;
        }

        DB::transaction(function () use ($address, $validated, $user) {
            $address->fill([
                'user_id' => $user->id,
                'label' => $validated['label'] ?: null,
                'full_name' => $validated['fullName'],
                'phone' => EgyptianPhone::normalise($validated['phone']),
                'governorate_id' => $validated['governorateId'],
                'city' => $validated['city'],
                'street_address' => $validated['streetAddress'],
                'building' => $this->building ?: null,
                'apartment' => $this->apartment ?: null,
                'landmark' => $this->landmark ?: null,
                // The very first address is the default whether asked for or not.
                'is_default' => $this->isDefault || $user->addresses()->count() === 0,
            ])->save();

            if ($address->is_default) {
                $user->addresses()->whereKeyNot($address->id)->update(['is_default' => false]);
            }
        });

        $this->resetForm();
        $this->formOpen = false;
        $this->dispatch('toast', message: __('account.addresses.saved'), type: 'success');
    }

    public function makeDefault(int $id): void
    {
        $address = $this->ownedAddress($id);

        if (! $address) {
            return;
        }

        DB::transaction(function () use ($address) {
            Auth::user()->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });
    }

    public function delete(int $id): void
    {
        $address = $this->ownedAddress($id);

        if (! $address) {
            return;
        }

        $wasDefault = $address->is_default;
        $address->delete();

        // Promote another address so the account is never left without a default.
        if ($wasDefault) {
            Auth::user()->addresses()->first()?->update(['is_default' => true]);
        }

        $this->dispatch('toast', message: __('account.addresses.deleted'), type: 'info');
    }

    private function ownedAddress(int $id): ?Address
    {
        return Auth::user()->addresses()->find($id);
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'label', 'fullName', 'phone', 'governorateId', 'city',
            'streetAddress', 'building', 'apartment', 'landmark', 'isDefault']);
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->formOpen = false;
    }

    public function render()
    {
        return view('livewire.account.addresses', [
            'addresses' => Auth::user()->addresses()->with('governorate')->get(),
            'governorates' => app(ShippingService::class)->governorates(),
            'cities' => $this->governorateId
                ? City::active()->where('governorate_id', $this->governorateId)->orderBy('sort_order')->get()
                : collect(),
        ]);
    }
}
