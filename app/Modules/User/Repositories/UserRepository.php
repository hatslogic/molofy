<?php

namespace App\Modules\User\Repositories;

use App\Modules\Auth\Models\User;
use App\Modules\Core\Repositories\CommonFilterRepository;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Data access for users.
 */
class UserRepository
{
    /**
     * Columns allowed for sorting on the users index.
     *
     * @var list<string>
     */
    public const SORTABLE_COLUMNS = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'created_at',
    ];

    /**
     * Status values accepted by the users list filter.
     *
     * @var list<string>
     */
    public const STATUS_VALUES = [
        '0',
        '1',
    ];

    /**
     * Create a new user repository instance.
     */
    public function __construct(private readonly CommonFilterRepository $commonFilter) {}

    /**
     * Paginate users with search, status, and sort filters.
     *
     * @param  array{search?: string, status?: string, sort_by?: string, sort_order?: string, per_page?: int}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = User::query()
            ->select(['id', 'first_name', 'last_name', 'email', 'phone', 'is_active', 'created_at'])
            ->where('is_platform_admin', true)
            ->with('roles:id,name');

        $this->commonFilter->searchToMultipleFields($query, ['first_name', 'last_name', 'email', 'phone'], $filters['search'] ?? '');

        $this->commonFilter->filterWithBooleanFields($query, 'is_active', $filters['status'] ?? '');

        $sortBy = in_array($filters['sort_by'] ?? '', self::SORTABLE_COLUMNS, true)
            ? $filters['sort_by']
            : 'created_at';

        $sortOrder = ($filters['sort_order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return $query
            ->orderBy($sortBy, $sortOrder)
            ->orderBy('id', $sortOrder)
            ->paginate(max(5, min(50, (int) ($filters['per_page'] ?? 10))));
    }

    /**
     * Persist a new user.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): User
    {
        return User::create($attributes);
    }

    /**
     * Persist changes on the given user.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $user, array $attributes): User
    {
        $user->forceFill($attributes)->save();

        return $user;
    }

    /**
     * Delete the given user.
     */
    public function delete(User $user): void
    {
        $user->delete();
    }
}
