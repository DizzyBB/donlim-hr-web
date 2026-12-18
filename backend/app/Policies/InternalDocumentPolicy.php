<?php

namespace App\Policies;

use App\Models\InternalDocument;
use App\Models\User;

class InternalDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_internal_documents');
    }

    public function view(User $user, InternalDocument $internalDocument): bool
    {
        return $user->can('view_internal_documents');
    }

    public function create(User $user): bool
    {
        return $user->can('create_internal_documents');
    }

    public function update(User $user, InternalDocument $internalDocument): bool
    {
        return $user->can('edit_internal_documents');
    }

    public function delete(User $user, InternalDocument $internalDocument): bool
    {
        return $user->can('delete_internal_documents');
    }
}
