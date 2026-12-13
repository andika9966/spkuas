<?php
/**
 * Handler CRUD Data Kriteria
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../helpers/flash.php';
require_once __DIR__ . '/../helpers/ahp.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/kriteria.php');
}

verify_csrf();

$pdo = get_pdo();
$action = $_POST['action'] ?? '';

try {
    if ($action === 'create') {
        $kode = strtoupper(trim((string) ($_POST['kode'] ?? '')));
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $jenis = ($_POST['jenis'] ?? 'Benefit') === 'Cost' ? 'Cost' : 'Benefit';
        $skala = trim((string) ($_POST['skala'] ?? '0–100'));
        $nilaiMaks = (float) ($_POST['nilai_maks'] ?? 100);
        $keterangan = trim((string) ($_POST['keterangan'] ?? ''));

        if ($kode === '' || $nama === '' || $skala === '' || $nilaiMaks <= 0) {
            set_flash('error', 'Kode, nama, skala, dan nilai maksimal kriteria wajib diisi dengan benar.');
            redirect('pages/kriteria.php');
        }

        $maxOrder = (int) $pdo->query('SELECT COALESCE(MAX(urutan), 0) FROM kriteria')->fetchColumn();
        $stmt = $pdo->prepare(
            'INSERT INTO kriteria (kode, nama, jenis, skala, nilai_maks, keterangan, urutan)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$kode, $nama, $jenis, $skala, $nilaiMaks, $keterangan, $maxOrder + 1]);

        sync_ahp_results($pdo);
        set_flash('success', "Kriteria {$kode} — {$nama} berhasil ditambahkan.");
    } elseif ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $kode = strtoupper(trim((string) ($_POST['kode'] ?? '')));
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $jenis = ($_POST['jenis'] ?? 'Benefit') === 'Cost' ? 'Cost' : 'Benefit';
        $skala = trim((string) ($_POST['skala'] ?? '0–100'));
        $nilaiMaks = (float) ($_POST['nilai_maks'] ?? 100);
        $keterangan = trim((string) ($_POST['keterangan'] ?? ''));

        if ($id <= 0 || $kode === '' || $nama === '' || $skala === '' || $nilaiMaks <= 0) {
            set_flash('error', 'Data perubahan kriteria tidak valid.');
            redirect('pages/kriteria.php');
        }

        $stmt = $pdo->prepare(
            'UPDATE kriteria SET kode = ?, nama = ?, jenis = ?, skala = ?, nilai_maks = ?, keterangan = ? WHERE id = ?'
        );
        $stmt->execute([$kode, $nama, $jenis, $skala, $nilaiMaks, $keterangan, $id]);

        sync_ahp_results($pdo);
        set_flash('success', "Kriteria {$kode} — {$nama} berhasil diperbarui.");
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            set_flash('error', 'ID kriteria tidak valid.');
            redirect('pages/kriteria.php');
        }

        $stmt = $pdo->prepare('DELETE FROM kriteria WHERE id = ?');
        $stmt->execute([$id]);

        sync_ahp_results($pdo);
        set_flash('success', 'Kriteria berhasil dihapus dan perhitungan AHP telah diperbarui.');
    } else {
        set_flash('error', 'Aksi tidak dikenal.');
    }
} catch (PDOException $e) {
    if ((string) $e->getCode() === '23000') {
        set_flash('error', 'Kode kriteria sudah digunakan. Gunakan kode yang unik.');
    } else {
        set_flash('error', 'Terjadi kesalahan saat menyimpan data kriteria.');
    }
}

redirect('pages/kriteria.php');
