<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use App\Support\JwtService;
use App\Support\UserPresenter;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function __construct(private UserRepository $users)
    {
    }

    public function register(array $validated): array
    {
        $user = $this->users->create([
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'terms_accepted' => $validated['termsAccepted'],
            'connections' => 0,
            'posts_count' => 0,
            'websites' => [],
            'phones' => [],
            'location' => ['country' => '', 'city' => '', 'district' => ''],
            'profession' => ['category' => '', 'subcategory' => '', 'profession' => ''],
            'profile_image' => 'false',
            'profile_set_up' => false,
            'handyman_details' => [],
            'shown_informations' => [
                'aboutMeInformations' => false,
                'email' => false,
                'address' => false,
                'phone' => false,
                'website' => false,
                'shownEmail' => $validated['email'],
                'shownPhone' => '',
            ],
        ]);

        return $this->buildAuthPayload($user);
    }

    public function login(array $validated): array
    {
        $user = $this->users->findByIdentifier($validated['username']);

        if (!$user) {
            return ['error' => 'not_found'];
        }

        if (!Hash::check($validated['password'], $user->password)) {
            return ['error' => 'wrong_password'];
        }

        return ['data' => $this->buildAuthPayload($user)];
    }

    public function setLocation(User $user, array $validated): array
    {
        $user->location = [
            'country' => $validated['country'] ?? '',
            'city' => $validated['city'] ?? '',
            'district' => $validated['district'] ?? '',
        ];
        $this->users->save($user);

        return $user->location;
    }

    public function setProfession(User $user, array $validated): array
    {
        $user->profession = [
            'category' => $validated['category'] ?? '',
            'subcategory' => $validated['subcategory'] ?? '',
            'profession' => $validated['profession'] ?? '',
        ];
        $this->users->save($user);

        return $user->profession;
    }

    public function setShowInformations(User $user, bool $show): bool
    {
        $shown = $user->shown_informations ?? [];
        $shown['aboutMeInformations'] = $show;
        $shown['email'] = $show;
        $shown['phone'] = $show;
        $shown['address'] = $show;
        $shown['website'] = $show;

        $user->shown_informations = $shown;
        $this->users->save($user);

        return (bool) ($shown['aboutMeInformations'] ?? false);
    }

    public function presentUser(User $user): array
    {
        return UserPresenter::present($user);
    }

    private function buildAuthPayload(User $user): array
    {
        $token = JwtService::encode([
            'id' => (string) $user->id,
            'role' => $user->role,
            'exp' => time() + (24 * 60 * 60),
        ], (string) env('JWT_SECRET', 'dev-secret'));

        return [
            'token' => $token,
            'user' => UserPresenter::present($user),
        ];
    }
}
