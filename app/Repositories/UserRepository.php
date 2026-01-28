<?php

namespace App\Repositories;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\DB;

class UserRepository implements UserRepositoryInterface
{
    public function isCustomer(int $userId): bool
    {
        return DB::table('user_category')
            ->where('user_id', $userId)
            ->where('category_id', 2) // Customer
            ->exists();
    }

    public function isDistributor(int $userId): bool
    {
        return DB::table('user_category')
            ->where('user_id', $userId)
            ->where('category_id', 1) // Distributor
            ->exists();
    }

    public function getUserCategories(int $userId): array
    {
        return DB::table('user_category')
            ->where('user_id', $userId)
            ->pluck('category_id')
            ->toArray();
    }

    public function getUsersByIds(array $userIds): array
    {
        if (empty($userIds)) {
            return [];
        }

        $users = User::whereIn('id', $userIds)
            ->select(['id', 'first_name', 'last_name', 'referred_by', 'enrolled_date'])
            ->get();

        $result = [];
        foreach ($users as $user) {
            $result[$user->id] = [
                'id' => $user->id,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'referred_by' => $user->referred_by,
                'enrolled_date' => $user->enrolled_date?->format('Y-m-d'),
            ];
        }

        return $result;
    }

    public function findDistributorsByName(string $searchTerm): array
    {
        // Try to parse as integer (distributor ID)
        $isNumeric = is_numeric($searchTerm);
        $searchPattern = '%' . $searchTerm . '%';

        $query = DB::table('users as u')
            ->join('user_category as uc', 'u.id', '=', 'uc.user_id')
            ->where('uc.category_id', 1) // Distributor
            ->select('u.id')
            ->distinct();

        if ($isNumeric) {
            $query->where(function ($q) use ($searchTerm, $searchPattern) {
                $q->where('u.id', $searchTerm)
                  ->orWhere('u.first_name', 'LIKE', $searchPattern)
                  ->orWhere('u.last_name', 'LIKE', $searchPattern);
            });
        } else {
            $query->where(function ($q) use ($searchPattern) {
                $q->where('u.first_name', 'LIKE', $searchPattern)
                  ->orWhere('u.last_name', 'LIKE', $searchPattern);
            });
        }

        return $query->pluck('id')->toArray();
    }
}
