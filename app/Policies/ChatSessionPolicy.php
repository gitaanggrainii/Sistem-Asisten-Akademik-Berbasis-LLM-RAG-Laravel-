<?php

namespace App\Policies;

use App\Models\ChatSession;
use App\Models\User;

/** Mahasiswa hanya boleh mengakses sesi chat miliknya sendiri. */
class ChatSessionPolicy
{
    public function view(User $user, ChatSession $chatSession): bool
    {
        return $user->id === $chatSession->user_id;
    }

    public function update(User $user, ChatSession $chatSession): bool
    {
        return $user->id === $chatSession->user_id;
    }

    public function delete(User $user, ChatSession $chatSession): bool
    {
        return $user->id === $chatSession->user_id;
    }
}
