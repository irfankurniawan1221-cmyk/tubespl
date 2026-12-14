<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Database;
use Tests\FeatureTestCase;
use Tests\TestEnvironment;

final class HttpFlowTest extends FeatureTestCase
{
    /** @testcase TC-F01 Tanpa profil, dashboard mengarahkan ke form "Profil Baru" */
    public function testOnboardingRedirect(): void
    {
        $response = $this->get('dashboard');
        $this->assertRedirectTo('users/create', $response);
        $page = $this->follow($response);
        $this->assertSame(200, $page->getStatus());
        $this->assertContains('Selamat datang', $page->getBody());
        $this->assertContains('Buat profil pengguna terlebih dahulu', $page->getBody());
    }

    /** @testcase TC-F02 Buat profil lewat form lalu dashboard "Overview" tampil dengan profil aktif */
    public function testCreateProfileThenDashboard(): void
    {
        $response = $this->post('users/store', ['full_name' => 'Ahmad Fauzi', 'gender' => 'Laki-laki', 'date_of_birth' => '2003-05-14', 'height_cm' => '172', 'weight_kg' => '68.5']);
        $this->assertRedirectTo('dashboard', $response);
        $page = $this->follow($response);
        $this->assertSame(200, $page->getStatus());
        $this->assertContains('Overview', $page->getBody());
        $this->assertContains('Profil Ahmad Fauzi dibuat dan sekarang aktif.', $page->getBody());
        $this->assertContains('Belum ada catatan kalori', $page->getBody());
    }

    /** @testcase TC-F03 Request POST tanpa token CSRF ditolak (419) dan tidak mengubah data */
    public function testCsrfProtection(): void
    {
        $response = $this->post('users/store', ['full_name' => 'Penyusup', 'gender' => 'Laki-laki', 'date_of_birth' => '2000-01-01', 'height_cm' => '170', 'weight_kg' => '60'], false);
        $this->assertSame(419, $response->getStatus());
        $this->assertContains('Sesi kedaluwarsa', $response->getBody());
        $this->assertSame(0, $this->count('users'));
    }

    /** @testcase TC-F04 Route tidak dikenal = 404, method salah = 405, ID tidak valid = 404 */
    public function testErrorStatuses(): void
    {
        $this->makeUser();
        $this->assertSame(404, $this->get('tidak/ada')->getStatus());
        $this->assertSame(405, $this->get('records/delete')->getStatus());
        $this->assertSame(404, $this->get('records/show', ['id' => 'abc'])->getStatus());
        $this->assertSame(404, $this->get('records/edit', ['id' => '999'])->getStatus());
    }

    /** @testcase TC-F05 Form record tidak valid: status 422, pesan error per field, input lama dipertahankan */
    public function testInvalidRecordFormShowsErrors(): void
    {
        $this->makeUser();
        $response = $this->post('records/store', [
            'record_date' => date('Y-m-d'),
            'notes' => 'Catatan lama',
            'in' => [['category_id' => '1', 'name' => 'Roti bakar', 'calories' => '-50']],
            'out' => [['category_id' => '', 'name' => 'Lari', 'calories' => '300']],
        ]);
        $body = $response->getBody();
        $this->assertSame(422, $response->getStatus());
        $this->assertContains('Kalori tidak boleh negatif.', $body);
        $this->assertContains('Pilih kategori.', $body);
        $this->assertContains('value="Roti bakar"', $body);
        $this->assertContains('Catatan lama', $body);
        $this->assertSame(0, $this->count('daily_records'));
    }

    /** @testcase TC-F06 Simpan record lewat form: redirect, pesan sukses berisi balance, data tampil di tabel */
    public function testStoreRecordAndSeeItListed(): void
    {
        $this->makeUser();
        $response = $this->post('records/store', [
            'record_date' => date('Y-m-d'),
            'notes' => 'Morning gym & protein shake',
            'in' => [['category_id' => '1', 'name' => 'Oatmeal', 'calories' => '700'], ['category_id' => '2', 'name' => 'Nasi ayam', 'calories' => '1500']],
            'out' => [['category_id' => '5', 'name' => 'Aktivitas harian', 'calories' => '2000']],
        ]);
        $this->assertRedirectTo('dashboard', $response);
        $page = $this->follow($response)->getBody();
        $this->assertContains('Balance +200 kcal (Surplus)', $page);
        $this->assertContains('2,200', $page);
        $this->assertContains('SURPLUS', $page);
        $this->assertContains('Morning gym &amp; protein shake', $page);
        $this->assertContains('Menampilkan 1–1 dari 1 catatan', $page);
    }

    /** @testcase TC-F07 Teks berisi HTML/JavaScript di-escape (pencegahan XSS) */
    public function testOutputIsEscaped(): void
    {
        $user = $this->makeUser();
        $id = $this->makeRecord($user, date('Y-m-d'), [[1, '<img src=x onerror=alert(1)>', 300]], [], '<script>alert("xss")</script>');
        $dashboard = $this->get('dashboard')->getBody();
        $this->assertNotContains('<script>alert("xss")</script>', $dashboard);
        $this->assertContains('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', $dashboard);

        $detail = $this->get('records/show', ['id' => (string) $id])->getBody();
        $this->assertNotContains('<img src=x', $detail);
        $this->assertContains('&lt;img src=x onerror=alert(1)&gt;', $detail);
    }

    /** @testcase TC-F08 Edit lewat form: data lama terisi, setelah disimpan status berubah Surplus → Deficit */
    public function testEditFlow(): void
    {
        $user = $this->makeUser();
        $id = $this->makeRecord($user, date('Y-m-d'), [[1, 'Sarapan', 2200]], [[5, 'Harian', 2000]]);
        $form = $this->get('records/edit', ['id' => (string) $id])->getBody();
        $this->assertContains('Edit Calorie Record', $form);
        $this->assertContains('value="Sarapan"', $form);
        $this->assertContains('value="2200"', $form);

        $response = $this->post('records/update', [
            'id' => (string) $id,
            'record_date' => date('Y-m-d'),
            'in' => [['category_id' => '1', 'name' => 'Sarapan', 'calories' => '1800']],
            'out' => [['category_id' => '5', 'name' => 'Harian', 'calories' => '2000']],
        ]);
        $this->assertRedirectTo('records/show', $response);
        $detail = $this->follow($response)->getBody();
        $this->assertContains('Balance dihitung ulang: −200 kcal (Defisit)', $detail);
        $this->assertContains('DEFICIT', $detail);
    }

    /** @testcase TC-F09 Hapus dari tabel: hanya baris terpilih terhapus, filter & halaman dikembalikan */
    public function testDeleteKeepsFilters(): void
    {
        $user = $this->makeUser();
        $keep = $this->makeRecord($user, $this->daysAgo(1), [[1, 'Roti', 300]]);
        $drop = $this->makeRecord($user, $this->daysAgo(0), [[1, 'Oat', 300]]);

        $response = $this->post('records/delete', ['id' => (string) $drop, 'return' => 'q=surplus&page=2&evil=1']);
        $location = (string) $response->getHeader('Location');
        $this->assertContains('q=surplus', $location);
        $this->assertContains('page=2', $location);
        $this->assertNotContains('evil', $location);
        $this->assertSame(1, $this->count('daily_records'));
        $this->assertSame(200, $this->get('records/show', ['id' => (string) $keep])->getStatus());
    }

    /** @testcase TC-F10 Pencarian "defisit" di dashboard hanya menampilkan baris DEFICIT */
    public function testDashboardSearch(): void
    {
        $user = $this->makeUser();
        $this->makeRecord($user, $this->daysAgo(0), [[2, 'Makan', 2200]], [[5, 'Harian', 2000]]);
        $this->makeRecord($user, $this->daysAgo(1), [[2, 'Makan', 1800]], [[5, 'Harian', 2000]]);
        $body = $this->get('dashboard', ['q' => 'defisit'])->getBody();
        $table = substr($body, (int) strpos($body, '<table'));
        $this->assertContains('badge--deficit', $table);
        $this->assertNotContains('badge--surplus', $table);
        $this->assertContains('Menampilkan 1–1 dari 1 catatan', $body);
    }

    /** @testcase TC-F11 Export CSV sesuai filter (nice to have) */
    public function testExportCsv(): void
    {
        $user = $this->makeUser();
        $this->makeRecord($user, $this->daysAgo(0), [[2, 'Makan', 2200]], [[5, 'Harian', 2000]], 'Hari, dengan koma');
        $this->makeRecord($user, $this->daysAgo(1), [[2, 'Makan', 1800]], [[5, 'Harian', 2000]]);
        $response = $this->get('records/export', ['q' => 'surplus']);
        $this->assertSame(200, $response->getStatus());
        $this->assertContains('text/csv', (string) $response->getHeader('Content-Type'));
        $this->assertContains('attachment; filename="calorie-records-ahmad-fauzi-', (string) $response->getHeader('Content-Disposition'));
        $lines = array_values(array_filter(explode("\n", trim($response->getBody()))));
        $this->assertCount(2, $lines, 'Header + 1 baris surplus');
        $this->assertContains('Tanggal,Hari,"Calories In (kcal)"', $lines[0]);
        $this->assertContains('SURPLUS', $lines[1]);
        $this->assertContains('"Hari, dengan koma"', $lines[1]);
    }

    /** @testcase TC-F12 Database mati: halaman 503 dengan langkah perbaikan, tanpa membocorkan password */
    public function testDatabaseDownPage(): void
    {
        Database::disconnect();
        $config = TestEnvironment::config();
        $config['db']['port'] = 1;
        $config['db']['host'] = '127.0.0.1';
        $config['db']['pass'] = 'Rahasia-Pa55word';
        $config['app']['debug'] = false;
        try {
            $response = $this->send('GET', 'dashboard', [], [], $config);
            $this->assertSame(503, $response->getStatus());
            $this->assertContains('Database belum terhubung', $response->getBody());
            $this->assertContains('Start Servers', $response->getBody());
            $this->assertContains('Database Offline', $response->getBody());
            $this->assertNotContains((string) $config['db']['pass'], $response->getBody());
        } finally {
            Database::disconnect();
            Database::connect(TestEnvironment::config()['db']);
        }
    }

    /** @testcase TC-F13 Pelanggaran business rule tampil sebagai pesan, bukan halaman error (BR-11, BR-12) */
    public function testBusinessRuleMessages(): void
    {
        $user = $this->makeUser();
        $this->makeRecord($user, $this->daysAgo(0), [[1, 'Roti', 300]]);

        $page = $this->follow($this->post('users/delete', ['id' => (string) $user->getId()]))->getBody();
        $this->assertContains('masih memiliki 1 catatan harian', $page);

        $page = $this->follow($this->post('categories/delete', ['type' => 'in', 'id' => '1']))->getBody();
        $this->assertContains('Nonaktifkan kategori ini sebagai gantinya', $page);
        $this->assertSame(1, $this->count('users'));
    }

    /** @testcase TC-F14 Pengalih profil: data dashboard mengikuti profil aktif */
    public function testProfileSwitch(): void
    {
        $ahmad = $this->makeUser();
        $siti = $this->makeUser('Siti Rahma', 'Perempuan', '2004-09-02');
        $this->makeRecord($ahmad, $this->daysAgo(0), [[1, 'Nasi Ahmad', 2222]]);

        $this->post('users/switch', ['id' => (string) $siti->getId()]);
        $body = $this->get('dashboard')->getBody();
        $this->assertContains('Belum ada catatan kalori', $body);

        $this->post('users/switch', ['id' => (string) $ahmad->getId()]);
        $this->assertContains('2,222', $this->get('dashboard')->getBody());
    }
}
