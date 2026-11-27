<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

/** Mahasiswa hanya boleh mengakses dokumen miliknya sendiri. */
class DocumentPolicy
{
    public function view(User $user, Document $document): bool
    {
        return $user->id === $document->user_id;
    }

    public function update(User $user, Document $document): bool
    {
        return $user->id === $document->user_id;
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->id === $document->user_id;
    }
}
