<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Validator;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\DatabaseException;
use App\Exceptions\NotFoundException;
use App\Models\User;
use App\Repositories\UserRepository;
use DateTimeImmutable;

/**
 * Logika bisnis profil pengguna (BR-01, BR-02, BR-11).
 */
final class UserService
{
    /** @param list<string> $genders */
    public function __construct(private UserRepository $users, private array $genders)
    {
    }

    /** @return list<string> */
    public function genders(): array
    {
        return $this->genders;
    }

    public function get(int $id): User
    {
        return $this->users->find($id) ?? throw new NotFoundException('Profil pengguna tidak ditemukan.');
    }

    public function create(array $input, ?DateTimeImmutable $today = null): User
    {
        $user = $this->validate($input, null, $today);
        return $user->withId($this->users->create($user));
    }

    public function update(int $id, array $input, ?DateTimeImmutable $today = null): User
    {
        $this->get($id);
        $user = $this->validate($input, $id, $today);
        $this->users->update($user);
        return $user;
    }

    /** BR-11: pengguna yang masih memiliki daily records tidak boleh dihapus. */
    public function delete(int $id): User
    {
        $user = $this->get($id);
        $count = $this->users->countRecords($id);
        if ($count > 0) {
            throw new BusinessRuleException(sprintf(
                'Profil "%s" masih memiliki %d catatan harian sehingga tidak dapat dihapus. Hapus catatannya terlebih dahulu.',
                $user->getFullName(),
                $count
            ));
        }
        try {
            $this->users->delete($id);
        } catch (DatabaseException $e) {
            if ($e->isForeignKeyViolation()) {
                throw new BusinessRuleException('Profil masih dipakai oleh catatan harian sehingga tidak dapat dihapus.');
            }
            throw $e;
        }
        return $user;
    }

    public function validate(array $input, ?int $id = null, ?DateTimeImmutable $today = null): User
    {
        $today ??= new DateTimeImmutable('today');
        $name = trim((string) ($input['full_name'] ?? ''));
        $name = preg_replace('/\s+/', ' ', $name) ?? $name;
        $gender = trim((string) ($input['gender'] ?? ''));
        $dob = trim((string) ($input['date_of_birth'] ?? ''));
        $height = $input['height_cm'] ?? '';
        $weight = $input['weight_kg'] ?? '';

        $v = new Validator();
        $v->required('full_name', $name, 'Nama lengkap')
            ->minLength('full_name', $name, 2, 'Nama lengkap')
            ->maxLength('full_name', $name, 100, 'Nama lengkap');
        if (!$v->hasError('full_name') && !preg_match("/^[\p{L}\p{M} .,'\-]+$/u", $name)) {
            $v->addError('full_name', 'Nama hanya boleh berisi huruf, spasi, titik, koma, apostrof, atau tanda hubung.');
        }

        $v->required('gender', $gender, 'Jenis kelamin')
            ->in('gender', $gender, $this->genders, 'Jenis kelamin');

        $v->required('date_of_birth', $dob, 'Tanggal lahir')
            ->date('date_of_birth', $dob, 'Tanggal lahir')
            ->notFuture('date_of_birth', $dob, 'Tanggal lahir', $today)
            ->notBefore('date_of_birth', $dob, $today->modify('-120 years'), 'Tanggal lahir tidak masuk akal (lebih dari 120 tahun).');
        if (!$v->hasError('date_of_birth')) {
            $birth = Validator::parseDate($dob);
            if ($birth !== null && $birth->diff($today)->y < 5) {
                $v->addError('date_of_birth', 'Usia minimal 5 tahun.');
            }
        }

        $v->required('height_cm', $height, 'Tinggi badan')
            ->numberBetween('height_cm', $height, 50, 250, 'Tinggi badan', 'cm');
        $v->required('weight_kg', $weight, 'Berat badan')
            ->numberBetween('weight_kg', $weight, 10, 300, 'Berat badan', 'kg');

        $v->throwIfFailed();

        return new User(
            $id,
            $name,
            $gender,
            $dob,
            round((float) Validator::toNumber($height), 2),
            round((float) Validator::toNumber($weight), 2)
        );
    }
}
