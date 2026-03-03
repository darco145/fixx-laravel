<?php

namespace App\Support;

use App\Models\User;

class UserPresenter
{
    public static function present(User $user): array
    {
        $handymanDetails = $user->handyman_details ?? [];
        $shownInformations = $user->shown_informations ?? [];

        return [
            '_id' => (string) $user->id,
            'id' => (string) $user->id,
            'role' => $user->role,
            'username' => $user->username,
            'email' => $user->email,
            'profileImage' => $user->profile_image ?? 'false',
            'handymanDetails' => array_merge([
                'fullName' => '',
                'phone' => '',
                'experience' => '',
                'workingHours' => '',
                'pricePerHour' => null,
                'reviews' => [],
                'totalVisits' => 0,
                'satisfactionScore' => 0,
                'handymanRating' => 0,
                'totalRatings' => 0,
                'description' => '',
                'nextAvailableDate' => null,
                'handymanCreated' => null,
                'certifications' => [],
                'portfolioImages' => [],
            ], $handymanDetails),
            'profileSetUp' => (bool) $user->profile_set_up,
            'connections' => $user->connections,
            'postsCount' => $user->posts_count,
            'profession' => $user->profession ?? ['category' => '', 'subcategory' => '', 'profession' => ''],
            'location' => $user->location ?? ['country' => '', 'city' => '', 'district' => ''],
            'shownInformations' => array_merge([
                'aboutMeInformations' => false,
                'email' => false,
                'address' => false,
                'phone' => false,
                'website' => false,
                'shownEmail' => $user->email,
                'shownPhone' => '',
            ], $shownInformations),
            'phones' => $user->phones ?? [],
            'websites' => $user->websites ?? [],
            'sponsored' => (bool) $user->sponsored,
            'createdAt' => optional($user->created_at)->toISOString(),
        ];
    }
}
