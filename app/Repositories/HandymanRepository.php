<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class HandymanRepository
{
    public function baseQueryForProfession(string $professionId): Builder
    {
        return User::query()
            ->where('role', 'majstor')
            ->where('profile_set_up', true)
            ->where('profession->profession', $professionId);
    }

    public function baseQueryForCategory(string $category): Builder
    {
        return User::query()
            ->where('role', 'majstor')
            ->where('profile_set_up', true)
            ->where('profession->category', $category);
    }

    public function listWithLimit(Builder $query, int $limit = 10): Collection
    {
        return $query->limit($limit)->get();
    }

    public function listAll(Builder $query): Collection
    {
        return $query->get();
    }
}

