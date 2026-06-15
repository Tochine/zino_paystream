<?php

namespace Modules\Notification\Listeners;

use Modules\Notification\app\Events\UserCreated;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;

class CreateUserWallet
{
    /**
     * Create the event listener.
     */
    public function __construct() {}

    /**
     * Handle the event.
     */
    public function handle(UserCreated $event): void 
    {
        $user = $event->user;

        // Create the user's starting wallet
        $wallet = $user->wallet()->create([
            'balance' => 0.00,
            'currency' => 'NGN',
        ]);

        // Eager load the wallet back onto the user object 
        // This ensures Reverb broadcasts the user object *with* their new wallet attached
        $user->setRelation('wallet', $wallet);
    }
}
