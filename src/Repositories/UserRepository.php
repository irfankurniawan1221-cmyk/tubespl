<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;

/**
 * Akses data tabel `users`.
 */
final class UserRepository extends BaseRepository
{
    private const SELECT = 'SELECT u.*, (SELECT COUNT(*) FROM daily_records dr WHERE dr.user_id = u.user_id) AS record_count FROM users u';

    /** @return list<User> */
    public function all(): array
    {
        $rows = $this->fetchAll(self::SELECT . ' ORDER BY u.full_name ASC, u.user_id ASC');
        return array_map(static fn (array $row) => User::fromRow($row), $rows);
    }

    public function find(int $id): ?User
    {
        $row = $this->fetchOne(self::SELECT . ' WHERE u.user_id = ?', [$id]);
        return $row ? User::fromRow($row) : null;
    }

    public function first(): ?User
    {
        $row = $this->fetchOne(self::SELECT . ' ORDER BY u.full_name ASC, u.user_id ASC LIMIT 1');
        return $row ? User::fromRow($row) : null;
    }

    public function count(): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM users');
    }

    public function create(User $user): int
    {
        return $this->insert(
            'INSERT INTO users (full_name, gender, date_of_birth, height_cm, weight_kg) VALUES (?, ?, ?, ?, ?)',
            [$user->getFullName(), $user->getGender(), $user->getDateOfBirth(), $user->getHeightCm(), $user->getWeightKg()]
        );
    }

    public function update(User $user): bool
    {
        $this->execute(
            'UPDATE users SET full_name = ?, gender = ?, date_of_birth = ?, height_cm = ?, weight_kg = ? WHERE user_id = ?',
            [$user->getFullName(), $user->getGender(), $user->getDateOfBirth(), $user->getHeightCm(), $user->getWeightKg(), (int) $user->getId()]
        );
        return true;
    }

    public function delete(int $id): bool
    {
        return $this->execute('DELETE FROM users WHERE user_id = ?', [$id]) > 0;
    }

    /** BR-11: dipakai untuk mencegah penghapusan user yang masih punya catatan. */
    public function countRecords(int $id): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM daily_records WHERE user_id = ?', [$id]);
    }
}
