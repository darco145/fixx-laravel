<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\HandymanRepository;
use App\Repositories\UserRepository;
use App\Support\UserPresenter;

class HandymanService
{
    public function __construct(
        private HandymanRepository $handymen,
        private UserRepository $users
    ) {
    }

    public function list(string $professionId, ?User $authUser): array
    {
        $query = $this->handymen->baseQueryForProfession($professionId);

        if ($authUser) {
            $query->where('id', '!=', $authUser->id);
            $location = $authUser->location ?? [];
            if (!empty($location['district'])) {
                $query->where('location->district', $location['district']);
            }
            if (!empty($location['city'])) {
                $query->where('location->city', $location['city']);
            }
        }

        return $this->handymen->listWithLimit($query)
            ->map(fn (User $u) => UserPresenter::present($u))
            ->values()
            ->all();
    }

    public function detailSearch(string $professionId, ?User $authUser, array $filters): ?array
    {
        if ($professionId === '') {
            return null;
        }

        $query = $this->handymen->baseQueryForProfession($professionId);

        if ($authUser) {
            $query->where('id', '!=', $authUser->id);
        }

        foreach (['country', 'city'] as $field) {
            $value = trim((string) ($filters[$field] ?? ''));
            if ($value !== '') {
                $query->whereRaw('LOWER(location->>?) LIKE ?', [$field, '%'.mb_strtolower($value).'%']);
            }
        }

        $area = trim((string) ($filters['area'] ?? ''));
        if ($area !== '') {
            $query->whereRaw('LOWER(location->>?) LIKE ?', ['district', '%'.mb_strtolower($area).'%']);
        }

        $experience = trim((string) ($filters['experience'] ?? ''));
        if ($experience !== '') {
            if ($experience === '< 1') {
                $query->whereRaw("COALESCE((handyman_details->>'experience')::int,0) < 1");
            } elseif ($experience === '> 5') {
                $query->whereRaw("COALESCE((handyman_details->>'experience')::int,0) > 5");
            } else {
                $query->where('handyman_details->experience', $experience);
            }
        }

        if (($filters['priceMin'] ?? null) !== null && $filters['priceMin'] !== '') {
            $query->whereRaw("COALESCE((handyman_details->>'pricePerHour')::numeric,0) >= ?", [(float) $filters['priceMin']]);
        }
        if (($filters['priceMax'] ?? null) !== null && $filters['priceMax'] !== '') {
            $query->whereRaw("COALESCE((handyman_details->>'pricePerHour')::numeric,0) <= ?", [(float) $filters['priceMax']]);
        }

        $rows = $this->handymen->listAll($query);
        $userLocation = ['country' => 'Srbija', 'city' => 'Novi Sad', 'district' => 'Centar'];

        $rank = function (array $location) use ($userLocation): int {
            if (($location['district'] ?? '') !== '' && mb_strtolower($location['district']) === mb_strtolower($userLocation['district'])) {
                return 1;
            }
            if (($location['city'] ?? '') !== '' && mb_strtolower($location['city']) === mb_strtolower($userLocation['city'])) {
                return 2;
            }
            if (($location['country'] ?? '') !== '' && mb_strtolower($location['country']) === mb_strtolower($userLocation['country'])) {
                return 3;
            }
            return 4;
        };

        return $rows->sortBy(fn (User $u) => $rank($u->location ?? []))
            ->values()
            ->map(fn (User $u) => UserPresenter::present($u))
            ->all();
    }

    public function setProfile(User $user, array $validated): array
    {
        if (count(array_values(array_filter(explode(' ', trim($validated['fullName']))))) < 2) {
            return ['error' => 'invalid_full_name'];
        }

        if (!preg_match('/^(?:\+381|\+387|\+385|\+382|\+389)[0-9]{8,}$/', $validated['phone'])) {
            return ['error' => 'invalid_phone'];
        }

        $details = $user->handyman_details ?? [];
        $details = array_merge($details, [
            'user' => (string) $user->id,
            'fullName' => $validated['fullName'],
            'phone' => $validated['phone'],
            'avatar' => $validated['avatar'] ?? '',
            'description' => $validated['description'] ?? '',
            'workingHours' => $validated['workingHours'] ?? '',
            'pricePerHour' => isset($validated['pricePerHour']) ? (float) $validated['pricePerHour'] : null,
            'experience' => $validated['experience'] ?? '',
        ]);

        $phones = $user->phones ?? [];
        if (!in_array($validated['phone'], $phones, true)) {
            $phones[] = $validated['phone'];
        }

        $user->handyman_details = $details;
        $user->phones = $phones;
        $user->profile_set_up = true;
        $this->users->save($user);

        return ['data' => UserPresenter::present($user)];
    }

    public function listByCategory(string $category, ?User $authUser): array
    {
        $query = $this->handymen->baseQueryForCategory($category);

        if ($authUser) {
            $query->where('id', '!=', $authUser->id);
        }

        return $this->handymen->listWithLimit($query)
            ->map(fn (User $u) => UserPresenter::present($u))
            ->values()
            ->all();
    }

    public function getUserByUsername(string $username): ?array
    {
        $user = $this->users->findByUsername($username);
        if (!$user) {
            return null;
        }

        return UserPresenter::present($user);
    }
}

