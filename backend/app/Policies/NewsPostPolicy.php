<?php

namespace App\Policies;

use App\Models\NewsPost;
use App\Models\User;

class NewsPostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_news_posts');
    }

    public function view(User $user, NewsPost $record): bool
    {
        return $user->can('view_news_posts');
    }

    public function create(User $user): bool
    {
        return $user->can('create_news_posts');
    }

    public function update(User $user, NewsPost $record): bool
    {
        return $user->can('edit_news_posts');
    }

    public function delete(User $user, NewsPost $record): bool
    {
        return $user->can('delete_news_posts');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_news_posts');
    }
}
