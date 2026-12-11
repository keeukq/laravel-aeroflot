<?php

namespace App\Listeners;

use App\Events\FriendshipAdded;
use Illuminate\Support\Facades\DB;

class CreateReciprocalFriendship
{
    public function handle(FriendshipAdded $event): void
    {
        DB::table('friendships')->insertOrIgnore([
            'user_id' => $event->friendId,
            'friend_id' => $event->userId,
        ]);
    }
}
