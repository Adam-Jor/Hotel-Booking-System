<?php

namespace App\Livewire\Front;

use App\Mail\ContactMessageMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class ContactForm extends Component
{
    public string $name = '';
    public string $email = '';
    public string $subject = '';
    public string $message = '';

    /** Honeypot: real guests never fill this field. */
    public string $website = '';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', 'not_regex:/[\r\n]/'],
            'email' => ['required', 'email', 'max:180'],
            'subject' => ['required', 'string', 'max:150', 'not_regex:/[\r\n]/'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    public function send(): void
    {
        if (filled($this->website)) {
            $this->reset('name', 'email', 'subject', 'message', 'website');

            return;
        }

        $this->validate();

        $throttleKey = 'contact:'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $this->addError('message', 'Too many messages from this network. Try again in a minute.');

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        Mail::to(config('mail.from.address'))->send(new ContactMessageMail(
            $this->name,
            $this->email,
            $this->subject,
            $this->message,
        ));

        $this->reset('name', 'email', 'subject', 'message');
        $this->dispatch('toast', message: 'Message sent. We usually reply within one hour.');
    }

    public function render()
    {
        return view('livewire.front.contact-form');
    }
}
