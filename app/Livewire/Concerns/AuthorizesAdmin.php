<?php

namespace App\Livewire\Concerns;

/**
 * Server-side guard for admin Livewire components.
 *
 * Route middleware only protects the first page load; a hydrated component
 * request is still a normal Livewire update. This boot hook re-checks the role
 * on every request so customer snapshots can never drive admin actions.
 */
trait AuthorizesAdmin
{
    public function bootAuthorizesAdmin(): void
    {
        abort_unless(auth()->check() && auth()->user()->isAdmin(), 403);
    }
}
