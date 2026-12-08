<?php

namespace App\Livewire\Front;

use App\Mail\ContactMessageMail;
use Illuminate\Support\Facades\Mail;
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
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180'],
            'subject' => ['required', 'string', 'max:150'],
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
