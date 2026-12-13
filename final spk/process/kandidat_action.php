<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../helpers/flash.php';
require_once __DIR__ . '/../helpers/ahp.php';
require_once __DIR__ . '/../helpers/score_validation.php';

require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('pages/kandidat.php');
verify_csrf();

$pdo = get_pdo();
$action = $_POST['action'] ?? '';
$allowedBidang = ['Pemrograman', 'Multimedia', 'Jaringan'];

try {
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) throw new InvalidArgumentException('ID kandidat tidak valid.');
        $stmt = $pdo->prepare('DELETE FROM kandidat WHERE id = ?');
        $stmt->execute([$id]);
        sync_ahp_results($pdo);
        set_flash('success', 'Kandidat beserta nilai rata-ratanya berhasil dihapus.');
        redirect('pages/kandidat.php');
    }

    if (!in_array($action, ['create', 'update'], true)) throw new InvalidArgumentException('Aksi tidak dikenal.');
    $id = (int)($_POST['id'] ?? 0);
    $kode = strtoupper(trim((string)($_POST['kode'] ?? '')));
    $nama = trim((string)($_POST['nama'] ?? ''));
    $bidang = trim((string)($_POST['bidang_unggulan'] ?? ''));
    $scores = $_POST['scores'] ?? [];
    $criteria = fetch_kriteria($pdo);
    if ($kode === '' || $nama === '' || !in_array($bidang, $allowedBidang, true) || ($action === 'update' && $id <= 0)) {
        throw new InvalidArgumentException('Kode, nama, bidang, dan data kandidat wajib valid.');
    }
    if (!is_array($scores) || count($scores) !== count($criteria)) throw new InvalidArgumentException('Masukkan nilai untuk seluruh kriteria.');
    $validated = [];
    foreach ($criteria as $criterion) {
        $criterionId = (int)$criterion['id'];
        if (!array_key_exists($criterionId, $scores)) throw new InvalidArgumentException('Nilai '.$criterion['nama'].' wajib diisi.');
        $validated[$criterionId] = parse_candidate_score($scores[$criterionId], (float)$criterion['nilai_maks'], $criterion['nama']);
        if ($validated[$criterionId] <= 0) throw new InvalidArgumentException('Nilai '.$criterion['nama'].' harus lebih besar dari nol agar rasio AHP terdefinisi.');
    }

    $pdo->beginTransaction();
    if ($action === 'create') {
        $stmt = $pdo->prepare('INSERT INTO kandidat (kode,nama,bidang_unggulan) VALUES (?,?,?)');
        $stmt->execute([$kode,$nama,$bidang]);
        $id = (int)$pdo->lastInsertId();
    } else {
        $stmt = $pdo->prepare('UPDATE kandidat SET kode=?,nama=?,bidang_unggulan=? WHERE id=?');
        $stmt->execute([$kode,$nama,$bidang,$id]);
        if ($stmt->rowCount() === 0) {
            $exists = $pdo->prepare('SELECT 1 FROM kandidat WHERE id=?');
            $exists->execute([$id]);
            if (!$exists->fetchColumn()) throw new InvalidArgumentException('Kandidat tidak ditemukan.');
        }
    }
    $scoreStmt = $pdo->prepare('INSERT INTO penilaian_rata_rata(kandidat_id,kriteria_id,nilai) VALUES(?,?,?) ON DUPLICATE KEY UPDATE nilai=VALUES(nilai)');
    foreach ($validated as $criterionId => $value) $scoreStmt->execute([$id,$criterionId,$value]);
    $pdo->commit();

    sync_ahp_results($pdo);
    set_flash('success', 'Data kandidat dan nilai rata-rata berhasil disimpan.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($e instanceof PDOException && (string)$e->getCode() === '23000') {
        set_flash('error', 'Kode kandidat sudah terdaftar. Gunakan kode yang berbeda.');
    } elseif ($e instanceof InvalidArgumentException || $e instanceof DomainException) {
        set_flash('error', $e->getMessage());
    } else {
        set_flash('error', 'Terjadi kesalahan saat menyimpan kandidat dan nilainya. Pastikan migration database sudah dijalankan.');
    }
}
redirect('pages/kandidat.php');
