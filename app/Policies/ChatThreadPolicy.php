<?php

namespace App\Policies;

use App\Models\ChatThread;
use App\Models\User;

class ChatThreadPolicy
{
    public function view(User $user, ChatThread $thread): bool
    {
        return in_array($user->role, ['client', 'trainer'], true)
            && ChatThread::forParticipant($user)->whereKey($thread->id)->exists();
    }

    public function send(User $user, ChatThread $thread): bool
    {
        return $this->view($user, $thread);
    }
}
