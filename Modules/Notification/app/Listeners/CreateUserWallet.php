<?php

namespace Modules\Notification\Listeners;

use Modules\Notification\Events\UserCreated;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\Wallet\Services\WalletService;

class CreateUserWallet
{
    /**
     * Create the event listener.
     */
    public function __construct(private WalletService $walletService) {}

    /**
     * Handle the event.
     */
    public function handle(UserCreated $event): void 
    {
        $user = $event->user;

        // Use the WalletService to get or create the user's default NGN wallet
        $wallet = $this->walletService->getOrCreateWallet($user, 'NGN');

        // Eager load the wallet back onto the user object that is part of the event.
        // This ensures that if the UserCreated event is broadcasted (as it is ShouldBroadcast),
        // the broadcasted user object will include its newly created wallet relationship.
        // $user->setRelation('wallet', $wallet); // Assuming 'wallet' is the relationship name in the User model
    }
}
