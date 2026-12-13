<?php
/**
 * Ekspor Laporan Seleksi SPK AHP dalam Format PDF Resmi
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../helpers/flash.php';
require_once __DIR__ . '/../helpers/ahp.php';
require_once __DIR__ . '/../helpers/simple_pdf.php';

require_admin();

$pdo = get_pdo();
$res = sync_ahp_results($pdo);
$ahp = $res['ahp'];
$candidates = $res['candidates'];
$skippedCandidates = $res['alternative_analysis']['skipped_candidates'] ?? [];
$kriteria = $ahp['kriteria'];
$pks = $ahp['pks'];
$pkSummary = get_pk_completion_summary($pdo);

$pdf = new SimpleReportPDF();
$pdf->addHeader();

// 1. Data Kriteria & Bobot
$pdf->addSectionTitle('1. Data Kriteria & Bobot Prioritas AHP');
$critRows = [];
foreach ($kriteria as $idx => $k) {
    $critRows[] = [
        $k['kode'],
        $k['nama'],
        $k['jenis'],
        $k['skala'],
        fmt_num($ahp['weights'][$idx] ?? 0.0, 4),
    ];
}
$pdf->addTable(
    ['Kode', 'Nama Kriteria', 'Jenis', 'Skala', 'Bobot AHP'],
    [55, 190, 80, 90, 96],
    $critRows,
    ['L', 'L', 'L', 'L', 'R']
);

// 2. Hasil Uji Konsistensi
$pdf->addSectionTitle('2. Hasil Pengujian Konsistensi AHP');
$pdf->addParagraph(
    sprintf(
        'Lambda Maks = %s | CI = %s | RI (n=%d) = %s | CR = %s | Status: %s',
        fmt_num($ahp['lambda_max'], 4),
        fmt_num($ahp['ci'], 4),
        count($kriteria),
        fmt_num($ahp['ri'], 2),
        fmt_num($ahp['cr'], 4),
        $ahp['is_konsisten'] ? 'Konsisten (CR <= 0,10)' : 'Tidak Konsisten (CR > 0,10)'
    )
);
$pdf->addSpace(6);

// 3. Data Pengambil Keputusan
$pdf->addSectionTitle('3. Data Pengambil Keputusan (PK)');
$pkRows = [];
foreach ($pks as $pk) {
    $pkRows[] = [
        $pk['kode'],
        $pk['nama'],
        $pk['jabatan'],
        $pkSummary[(int) $pk['id']]['status_label'] ?? 'Belum Menilai',
    ];
}
$pdf->addTable(
    ['Kode', 'Nama Pengambil Keputusan', 'Jabatan', 'Status'],
    [48, 195, 178, 90],
    $pkRows,
    ['L', 'L', 'L', 'L']
);

// 4. Rekap Nilai Rata-Rata Kandidat
$pdf->addSectionTitle('4. Rekap Nilai Rata-Rata Kandidat');
$aggHeaders = ['Kode', 'Nama Kandidat'];
$aggWidths = [45, 146];
$aggAlign = ['L', 'L'];
$critColW = count($kriteria) > 0 ? floor(320 / count($kriteria)) : 64;
foreach ($kriteria as $k) {
    $aggHeaders[] = $k['kode'];
    $aggWidths[] = (float) $critColW;
    $aggAlign[] = 'R';
}
$aggRows = [];
foreach ($candidates as $row) {
    $r = [$row['kandidat']['kode'], format_candidate_name($row['kandidat']['nama'])];
    foreach ($kriteria as $k) {
        $r[] = fmt_num($row['avg_per_crit'][(int) $k['id']] ?? 0.0, 2);
    }
    $aggRows[] = $r;
}
$pdf->addTable($aggHeaders, $aggWidths, $aggRows, $aggAlign);

// 5. Ranking & Rekomendasi 3 Terbaik
$pdf->addSectionTitle('5. Ranking Akhir & Rekomendasi Tiga Kandidat Terbaik');
$pdf->addParagraph('Ranking memakai nilai rata-rata tiap kriteria yang dimasukkan Admin. Kandidat wajib memiliki nilai lengkap dan positif pada seluruh kriteria.');
if ($skippedCandidates) {
    $reasons = array_map(fn($item) => $item['kandidat']['kode'] . ' (' . $item['alasan'] . ')', $skippedCandidates);
    $pdf->addParagraph('Kandidat yang tidak masuk ranking: ' . implode(', ', $reasons) . '.');
}
$pdf->addParagraph('Nilai akhir memakai sintesis AHP: P_i = sum(w_j x p_ij). Bobot lokal p_ij diperoleh dari normalisasi kolom matriks rasio kandidat a_ij = x_i / x_j untuk setiap kriteria.');
$rankRows = [];
foreach ($candidates as $row) {
    $rankRows[] = [
        '#' . $row['peringkat'],
        $row['kandidat']['kode'],
        format_candidate_name($row['kandidat']['nama']),
        $row['kandidat']['bidang_unggulan'],
        fmt_num($row['nilai_akhir'], 4),
        $row['status_rekomendasi'],
    ];
}
$pdf->addTable(
    ['Rank', 'Kode', 'Nama Kandidat', 'Bidang', 'Nilai Akhir', 'Status'],
    [42, 46, 155, 92, 78, 98],
    $rankRows,
    ['L', 'L', 'L', 'L', 'R', 'L']
);

$pdf->addParagraph('Dokumen ini dihasilkan oleh Sistem Pendukung Keputusan Pemilihan Asisten Laboratorium Komputer (Metode AHP).');
$pdf->output('Laporan_Seleksi_SPK_Asisten_Lab.pdf');
