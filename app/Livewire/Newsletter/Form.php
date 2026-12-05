<?php

namespace App\Livewire\Newsletter;

use App\Models\NewsletterSubscriber;
use App\Livewire\Concerns\ThrottlesActions;
use Livewire\Attributes\Validate;
use Livewire\Component;

class Form extends Component
{
    use ThrottlesActions;
    #[Validate('required|email|max:255')]
    public string $email = '';

    public bool $subscribed = false;

    public function subscribe(): void
    {
        $this->validate();
        $this->throttle('newsletter', 5, 600, 'email');

        NewsletterSubscriber::updateOrCreate(
            ['email' => mb_strtolower(trim($this->email))],
            [
                'locale' => app()->getLocale(),
                'is_active' => true,
                'subscribed_at' => now(),
                'unsubscribed_at' => null,
            ],
        );

        $this->subscribed = true;
        $this->email = '';
    }

    public function render()
    {
        return view('livewire.newsletter.form');
    }
}
