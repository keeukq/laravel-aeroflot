<?php

namespace App\Events;

class FriendshipAdded
{
    public function __construct(
        public readonly int $userId,
        public readonly int $friendId,
    ) {}
}
