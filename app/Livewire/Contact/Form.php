<?php

namespace App\Livewire\Contact;

use App\Models\ContactMessage;
use App\Rules\EgyptianPhone;
use App\Livewire\Concerns\ThrottlesActions;
use Livewire\Component;

class Form extends Component
{
    use ThrottlesActions;
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $subject = '';

    public string $message = '';

    /** Honeypot: a real person never fills a field they cannot see. */
    public string $website = '';

    public bool $sent = false;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', new EgyptianPhone],
            'subject' => ['required', 'string', 'min:3', 'max:160'],
            'message' => ['required', 'string', 'min:10', 'max:4000'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'name' => __('pages.contact.name'),
            'email' => __('pages.contact.email'),
            'phone' => __('pages.contact.phone'),
            'subject' => __('pages.contact.subject'),
            'message' => __('pages.contact.message'),
        ];
    }

    public function send(): void
    {
        $validated = $this->validate();
        $this->throttle('contact', 4, 600, 'message');

        if ($this->website !== '') {
            // Silently accept and discard: a bot gets no feedback to learn from.
            $this->sent = true;

            return;
        }

        ContactMessage::create([
            'name' => $validated['name'],
            'email' => mb_strtolower($validated['email']),
            'phone' => $this->phone ? EgyptianPhone::normalise($this->phone) : null,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
        ]);

        $this->reset(['name', 'email', 'phone', 'subject', 'message']);
        $this->sent = true;
    }

    public function render()
    {
        return view('livewire.contact.form');
    }
}
