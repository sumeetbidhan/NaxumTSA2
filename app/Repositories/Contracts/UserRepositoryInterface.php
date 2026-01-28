<?php

namespace App\Repositories\Contracts;

interface UserRepositoryInterface
{
    /**
     * Check if a user is a Customer
     *
     * @param int $userId
     * @return bool
     */
    public function isCustomer(int $userId): bool;

    /**
     * Check if a user is a Distributor
     *
     * @param int $userId
     * @return bool
     */
    public function isDistributor(int $userId): bool;

    /**
     * Get all categories for a user
     *
     * @param int $userId
     * @return array Array of category IDs
     */
    public function getUserCategories(int $userId): array;

    /**
     * Batch get users by IDs
     *
     * @param array $userIds
     * @return array Associative array [user_id => user_data]
     */
    public function getUsersByIds(array $userIds): array;

    /**
     * Find distributors by ID, first name, or last name
     *
     * @param string $searchTerm
     * @return array Array of distributor user IDs
     */
    public function findDistributorsByName(string $searchTerm): array;
}
