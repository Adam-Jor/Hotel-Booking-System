<div class="rounded-card border border-line bg-white p-5 sm:p-6">
    <h2 class="text-xl font-bold">Send us a message</h2>
    <p class="mt-1 text-sm text-muted">Booking question, payment issue or feedback — write to the staff inbox.</p>

    <form wire:submit="send" class="mt-4 space-y-3">
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="contact-name" class="label">Your name</label>
                <input id="contact-name" wire:model="name" type="text" class="field" autocomplete="name">
                @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="contact-email" class="label">Email</label>
                <input id="contact-email" wire:model="email" type="email" class="field" autocomplete="email">
                @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="contact-subject" class="label">Subject</label>
            <input id="contact-subject" wire:model="subject" type="text" class="field" maxlength="150">
            @error('subject') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="contact-message" class="label">Message</label>
            <textarea id="contact-message" wire:model="message" rows="5" class="field" maxlength="2000"></textarea>
            @error('message') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="hidden" aria-hidden="true">
            <label for="contact-website">Website</label>
            <input id="contact-website" wire:model="website" type="text" tabindex="-1" autocomplete="off">
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="send">
                <span wire:loading.remove wire:target="send">Send message</span>
                <span wire:loading wire:target="send">Sending…</span>
            </button>
            <p class="text-xs text-muted">Goes to the staff inbox ({{ config('mail.from.address') }}).</p>
        </div>
    </form>
</div>
