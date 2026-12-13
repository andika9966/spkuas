<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../helpers/flash.php';
require_once __DIR__ . '/../helpers/ahp.php';

require_admin();
$pdo = get_pdo();
$kriteria = fetch_kriteria($pdo);
$ahp = compute_aggregated_ahp($pdo);
$pairs = [];
foreach ($pdo->query('SELECT kriteria_1_id,kriteria_2_id,nilai FROM perbandingan_kriteria_admin')->fetchAll() as $row) {
    $pairs[(int)$row['kriteria_1_id'] . '_' . (int)$row['kriteria_2_id']] = (float)$row['nilai'];
}
$saatyOptions = [
    ['value'=>9, 'label'=>'9 — Mutlak'], ['value'=>8, 'label'=>'8'], ['value'=>7, 'label'=>'7 — Sangat kuat'],
    ['value'=>6, 'label'=>'6'], ['value'=>5, 'label'=>'5 — Kuat'], ['value'=>4, 'label'=>'4'],
    ['value'=>3, 'label'=>'3 — Sedang'], ['value'=>2, 'label'=>'2'], ['value'=>1, 'label'=>'1 — Sama penting'],
    ['value'=>1/2, 'label'=>'1/2'], ['value'=>1/3, 'label'=>'1/3'], ['value'=>1/4, 'label'=>'1/4'],
    ['value'=>1/5, 'label'=>'1/5'], ['value'=>1/6, 'label'=>'1/6'], ['value'=>1/7, 'label'=>'1/7'],
    ['value'=>1/8, 'label'=>'1/8'], ['value'=>1/9, 'label'=>'1/9'],
];
$pageTitle = 'Perbandingan Kriteria AHP';
$headerTitle = 'Perbandingan Kriteria AHP';
$activePage = 'perbandingan';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<section class="flex flex-col gap-gutter-md">
  <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
    <div>
      <p class="text-label-md uppercase tracking-wide text-secondary">Tahap 1 · Bobot kriteria</p>
      <h2 class="font-headline text-headline-md text-on-surface mt-1">Perbandingan berpasangan</h2>
      <p class="text-body-md text-on-surface-variant mt-1 max-w-3xl">Admin mengisi satu matriks berdasarkan kesepakatan lima PK. Pilih tingkat kepentingan kriteria pada segitiga atas; nilai kebalikannya akan ditampilkan pada segitiga bawah.</p>
    </div>
    <span class="inline-flex items-center gap-2 self-start sm:self-auto px-3 py-2 rounded-full <?= $ahp['is_complete'] ? 'bg-success-container text-on-success-container' : 'bg-warning-container text-on-warning-container' ?> text-label-md">
      <span class="w-2 h-2 rounded-full <?= $ahp['is_complete'] ? 'bg-success' : 'bg-warning' ?>"></span>
      <?= (int)$ahp['filled_pairs'] ?> dari <?= (int)$ahp['expected_pairs'] ?> pasangan terisi
    </span>
  </div>

  <div class="grid grid-cols-1 xl:grid-cols-12 gap-gutter-md items-start">
    <article class="xl:col-span-9 bg-surface-container-lowest border border-outline-variant rounded-lg overflow-hidden shadow-sm">
      <header class="px-gutter-md py-gutter-md border-b border-outline-variant flex items-center justify-between gap-3">
        <div>
          <h3 class="font-headline text-title-lg text-on-surface">Matriks perbandingan</h3>
          <p class="text-body-sm text-on-surface-variant mt-0.5">Skala Saaty 1–9 dan nilai resiprokalnya</p>
        </div>
        <span class="hidden sm:inline-flex px-2.5 py-1 rounded bg-primary-tint text-primary text-label-sm">5 kriteria · 10 pasangan</span>
      </header>
      <form method="post" action="<?= e(url('process/perbandingan_action.php')) ?>">
        <?= csrf_field() ?>
        <div class="overflow-x-auto">
          <table class="w-full min-w-[760px] text-center border-collapse">
            <thead>
              <tr class="bg-surface-container-low border-b border-outline-variant">
                <th class="px-4 py-3 text-left text-label-md text-on-surface-variant">Kriteria</th>
                <?php foreach ($kriteria as $criterion): ?>
                <th class="px-3 py-3 text-label-md text-primary"><span class="block font-mono"><?= e($criterion['kode']) ?></span><span class="block mt-0.5"><?= e($criterion['nama']) ?></span></th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant">
              <?php foreach ($kriteria as $i => $rowCriterion): ?>
              <tr class="hover:bg-surface-container-low/60">
                <th scope="row" class="px-4 py-3 text-left whitespace-nowrap bg-surface-container-low/40">
                  <span class="font-mono text-mono-md text-primary"><?= e($rowCriterion['kode']) ?></span>
                  <span class="text-body-sm text-on-surface ml-1"><?= e($rowCriterion['nama']) ?></span>
                </th>
                <?php foreach ($kriteria as $j => $columnCriterion): ?>
                  <?php if ($i === $j): ?>
                  <td class="px-3 py-3"><span class="inline-flex w-10 h-9 items-center justify-center rounded-md bg-surface-container text-on-surface-variant font-mono">1</span></td>
                  <?php elseif ($i < $j):
                      $pairKey = (int)$rowCriterion['id'] . '_' . (int)$columnCriterion['id'];
                      $currentValue = $pairs[$pairKey] ?? 1.0;
                      $bestIndex = 0;
                      foreach ($saatyOptions as $optionIndex => $option) {
                          if (abs((float)$option['value'] - $currentValue) < abs((float)$saatyOptions[$bestIndex]['value'] - $currentValue)) $bestIndex = $optionIndex;
                      }
                  ?>
                  <td class="px-2 py-2">
                    <label class="sr-only" for="pair-<?= $pairKey ?>"><?= e($rowCriterion['nama'].' dibandingkan dengan '.$columnCriterion['nama']) ?></label>
                    <select id="pair-<?= $pairKey ?>" name="pairs[<?= $pairKey ?>]" required class="w-full min-w-[116px] rounded-md border border-outline-variant bg-white px-2 py-2 text-body-sm font-mono text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20">
                      <?php foreach ($saatyOptions as $optionIndex => $option): ?>
                      <option value="<?= e((string)$option['value']) ?>" <?= $optionIndex === $bestIndex ? 'selected' : '' ?>><?= e($option['label']) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </td>
                  <?php else:
                      $reverseKey = (int)$columnCriterion['id'] . '_' . (int)$rowCriterion['id'];
                      $reciprocal = isset($pairs[$reverseKey]) && (float)$pairs[$reverseKey] > 0 ? 1/(float)$pairs[$reverseKey] : 1.0;
                  ?>
                  <td class="px-3 py-3 font-mono text-mono-md text-on-surface-variant bg-surface-container-low/30"><?= e(fmt_num($reciprocal, 4)) ?></td>
                  <?php endif; ?>
                <?php endforeach; ?>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <footer class="px-gutter-md py-3 border-t border-outline-variant bg-surface-container-low/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
          <p class="text-body-sm text-on-surface-variant">Nilai 1 berarti kedua kriteria sama penting. Nilai pecahan berarti kriteria pada baris kurang penting.</p>
          <button type="submit" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-md bg-secondary text-on-secondary hover:bg-secondary-container text-label-lg transition-colors">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">save</span>Simpan Matriks
          </button>
        </footer>
      </form>
    </article>

    <aside class="xl:col-span-3 flex flex-col gap-gutter-md">
      <article class="bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-md">
        <h3 class="font-headline text-title-lg text-on-surface">Panduan skala</h3>
        <div class="mt-3 flex flex-col gap-2 text-body-sm">
          <?php foreach ([['1','Sama penting'],['3','Sedikit lebih penting'],['5','Lebih penting'],['7','Sangat lebih penting'],['9','Mutlak lebih penting'],['1/n','Kebalikan pilihan di atas']] as [$scale,$meaning]): ?>
          <div class="flex items-center justify-between gap-2 border-b border-outline-variant/60 pb-2 last:border-0"><span class="font-mono font-semibold text-primary"><?= e($scale) ?></span><span class="text-right text-on-surface-variant"><?= e($meaning) ?></span></div>
          <?php endforeach; ?>
        </div>
      </article>

      <article class="bg-surface-container-lowest border border-outline-variant rounded-lg p-gutter-md">
        <div class="flex items-start justify-between gap-2">
          <div><p class="text-label-md uppercase tracking-wide text-on-surface-variant">Konsistensi matriks</p><p class="font-mono text-headline-md text-primary mt-1">CR <?= $ahp['is_complete'] ? e(fmt_num($ahp['cr'], 4)) : '—' ?></p></div>
          <span class="material-symbols-outlined <?= $ahp['is_konsisten'] ? 'text-success' : 'text-warning' ?>" aria-hidden="true"><?= $ahp['is_konsisten'] ? 'verified' : 'pending' ?></span>
        </div>
        <div class="grid grid-cols-2 gap-2 mt-3">
          <div class="rounded-md bg-surface-container-low p-2"><p class="text-label-sm text-on-surface-variant">Lambda Max</p><p class="font-mono text-mono-md font-semibold mt-1"><?= $ahp['is_complete'] ? e(fmt_num($ahp['lambda_max'], 4)) : '—' ?></p></div>
          <div class="rounded-md bg-surface-container-low p-2"><p class="text-label-sm text-on-surface-variant">CI · RI</p><p class="font-mono text-mono-md font-semibold mt-1"><?= $ahp['is_complete'] ? e(fmt_num($ahp['ci'], 4)) . ' · 1,12' : '— · 1,12' ?></p></div>
        </div>
        <p class="mt-3 text-body-sm <?= $ahp['is_konsisten'] ? 'text-success' : 'text-on-surface-variant' ?>"><?= $ahp['is_konsisten'] ? 'Matriks konsisten (CR ≤ 0,10).' : ($ahp['is_complete'] ? 'CR harus ≤ 0,10. Tinjau kembali nilai perbandingan.' : 'Lengkapi semua pasangan untuk menghitung konsistensi.') ?></p>
      </article>

      <article class="bg-primary text-on-primary rounded-lg p-gutter-md">
        <h3 class="font-headline text-title-lg">Bobot prioritas</h3>
        <?php if ($ahp['is_complete']): ?>
        <div class="mt-3 flex flex-col gap-2">
          <?php foreach ($kriteria as $i => $criterion): $weight=(float)($ahp['weights'][$i]??0); ?>
          <div>
            <div class="flex justify-between gap-2 text-body-sm"><span><?= e($criterion['kode'].' · '.$criterion['nama']) ?></span><span class="font-mono font-semibold"><?= e(fmt_pct($weight, 2)) ?></span></div>
            <div class="h-1.5 rounded-full bg-white/20 mt-1 overflow-hidden"><div class="h-full rounded-full bg-secondary-container" style="width:<?= e((string)max(0,min(100,$weight*100))) ?>%"></div></div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p class="mt-3 text-body-sm text-on-primary-container">Bobot prioritas akan ditampilkan setelah semua pasangan perbandingan diisi.</p>
        <?php endif; ?>
      </article>
    </aside>
  </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
