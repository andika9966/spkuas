<?php
declare(strict_types=1);

function saaty_ri(int $n): float { return $n === 5 ? 1.12 : ([3=>0.58,4=>0.90,6=>1.24,7=>1.32,8=>1.41,9=>1.45,10=>1.49][$n] ?? 0.0); }
function fetch_kriteria(PDO $pdo): array { return $pdo->query('SELECT * FROM kriteria ORDER BY urutan ASC, kode ASC, id ASC')->fetchAll(); }
function fetch_kandidat(PDO $pdo): array { return $pdo->query('SELECT * FROM kandidat ORDER BY kode ASC, id ASC')->fetchAll(); }
function fetch_pk(PDO $pdo): array { return $pdo->query('SELECT * FROM pengambil_keputusan ORDER BY kode ASC, id ASC')->fetchAll(); }
function format_candidate_name(string $name): string
{
    $name=trim($name);
    return preg_replace_callback('/\s*\((A\d+)\)/i',fn(array $match): string=>' ('.strtoupper($match[1]).')',$name) ?? $name;
}

function compute_aggregated_ahp(PDO $pdo): array
{
    $criteria=fetch_kriteria($pdo); $n=count($criteria); $matrix=array_fill(0,$n,array_fill(0,$n,1.0));
    $idx=[]; foreach($criteria as $i=>$c) $idx[(int)$c['id']]=$i;
    $rows=$pdo->query('SELECT kriteria_1_id,kriteria_2_id,nilai FROM perbandingan_kriteria_admin')->fetchAll();
    $filled=0; foreach($rows as $r){$a=(int)$r['kriteria_1_id'];$b=(int)$r['kriteria_2_id'];$v=(float)$r['nilai'];if(isset($idx[$a],$idx[$b])&&$a!==$b&&$v>0){$i=$idx[$a];$j=$idx[$b];$matrix[$i][$j]=$v;$matrix[$j][$i]=1/$v;$filled++;}}
    $expected=$n*($n-1)/2; $complete=$expected>0&&$filled===$expected;
    $sums=array_fill(0,$n,0.0); for($j=0;$j<$n;$j++)for($i=0;$i<$n;$i++)$sums[$j]+=$matrix[$i][$j];
    $norm=[];$weights=[];for($i=0;$i<$n;$i++){$s=0.;for($j=0;$j<$n;$j++){$norm[$i][$j]=$sums[$j]>0?$matrix[$i][$j]/$sums[$j]:0;$s+=$norm[$i][$j];}$weights[$i]=$n?$s/$n:0;}
    $weightTotal=array_sum($weights);if($weightTotal>0)foreach($weights as &$weight)$weight/=$weightTotal;unset($weight);
    $weightedSum=[];$consistencyVector=[];$lambdaTotal=0.;
    for($i=0;$i<$n;$i++){$weightedSum[$i]=0.;for($j=0;$j<$n;$j++)$weightedSum[$i]+=$matrix[$i][$j]*$weights[$j];$consistencyVector[$i]=$weights[$i]>0?$weightedSum[$i]/$weights[$i]:0.;$lambdaTotal+=$consistencyVector[$i];}
    $lambda=$n?$lambdaTotal/$n:0.;$ci=$n>1?($lambda-$n)/($n-1):0.;$ri=saaty_ri($n);$cr=$ri>0?$ci/$ri:0.;
    return ['kriteria'=>$criteria,'pks'=>fetch_pk($pdo),'pk_status'=>[],'participating_pk_count'=>0,'matrix'=>$matrix,'agg_matrix'=>$matrix,'col_sums'=>$sums,'norm_matrix'=>$norm,'weights'=>$weights,'weighted_sum'=>$weightedSum,'consistency_vec'=>$consistencyVector,'lambda_max'=>$lambda,'ci'=>$ci,'ri'=>$ri,'cr'=>$cr,'is_konsisten'=>$complete&&$cr<=.10,'has_data'=>$filled>0,'is_complete'=>$complete,'filled_pairs'=>$filled,'expected_pairs'=>$expected];
}

function compute_candidate_aggregation(PDO $pdo,array $kriteria,array $weights,?array &$analysis=null): array
{
    $allCandidates=fetch_kandidat($pdo);$stmt=$pdo->query('SELECT kandidat_id,kriteria_id,nilai FROM penilaian_rata_rata');$scores=[];foreach($stmt->fetchAll() as $r)$scores[(int)$r['kandidat_id']][(int)$r['kriteria_id']]=(float)$r['nilai'];
    $candidates=[];$skipped=[];foreach($allCandidates as $candidate){$reason=null;foreach($kriteria as $criterion){$key=(int)$criterion['id'];if(!array_key_exists($key,$scores[(int)$candidate['id']]??[])){$reason='nilai belum lengkap';break;}if((float)$scores[(int)$candidate['id']][$key]<=0){$reason='terdapat nilai nol atau negatif';break;}}if($reason===null)$candidates[]=$candidate;else $skipped[]=['kandidat'=>$candidate,'alasan'=>$reason];}
    if(!$candidates){$analysis=['matrices'=>[],'norm_matrices'=>[],'col_sums'=>[],'local_weights'=>[],'candidate_order'=>[],'skipped_candidates'=>$skipped];return [];}
    $result=[];$matrices=[];$norms=[];$sums=[];$local=[];
    foreach($kriteria as $ci=>$crit){$id=(int)$crit['id'];$n=count($candidates);$matrix=array_fill(0,$n,array_fill(0,$n,1.));$cs=array_fill(0,$n,0.);
      foreach($candidates as $i=>$a){$x=(float)($scores[(int)$a['id']][$id]??0);foreach($candidates as $j=>$b){$y=(float)($scores[(int)$b['id']][$id]??0);if($x<=0||$y<=0)throw new DomainException('Matriks rasio untuk '.$crit['nama'].' tidak terdefinisi jika ada nilai nol. Masukkan nilai kandidat lebih besar dari nol.');$matrix[$i][$j]=$x/$y;$cs[$j]+=$matrix[$i][$j];}}
      $nm=[];foreach($candidates as $i=>$a){$rs=0.;foreach($candidates as $j=>$b){$nm[$i][$j]=$cs[$j]?$matrix[$i][$j]/$cs[$j]:0;$rs+=$nm[$i][$j];}$local[$id][$i]=$n?$rs/$n:0;}
      $matrices[$id]=$matrix;$norms[$id]=$nm;$sums[$id]=$cs;
    }
    foreach($candidates as $i=>$c){$total=0.;$avg=[];$localRow=[];$weighted=[];foreach($kriteria as $ci=>$crit){$id=(int)$crit['id'];$avg[$id]=$scores[(int)$c['id']][$id];$localRow[$id]=$local[$id][$i];$weighted[$id]=($weights[$ci]??0)*$local[$id][$i];$total+=$weighted[$id];}$result[]=['kandidat'=>$c,'kandidat_id'=>(int)$c['id'],'avg_per_crit'=>$avg,'local_weights'=>$localRow,'weighted_per_crit'=>$weighted,'nilai_akhir'=>$total];}
    usort($result,fn($a,$b)=>($b['nilai_akhir']<=>$a['nilai_akhir'])?:strcmp($a['kandidat']['kode'],$b['kandidat']['kode']));foreach($result as $i=>&$r){$r['peringkat']=$i+1;$r['status_rekomendasi']=$i<3?'Direkomendasikan':'Cadangan';}unset($r);
    $analysis=['matrices'=>$matrices,'norm_matrices'=>$norms,'col_sums'=>$sums,'local_weights'=>$local,'candidate_order'=>$candidates,'skipped_candidates'=>$skipped];return $result;
}
function sync_ahp_results(PDO $pdo): array
{
    $ahp=compute_aggregated_ahp($pdo);$analysis=null;$candidates=[];if($ahp['is_complete'])$candidates=compute_candidate_aggregation($pdo,$ahp['kriteria'],$ahp['weights'],$analysis);
    $pdo->beginTransaction();
    try {
        $weightUpdate=$pdo->prepare('UPDATE kriteria SET bobot=? WHERE id=?');
        foreach($ahp['kriteria'] as $i=>$criterion)$weightUpdate->execute([$ahp['weights'][$i]??0,(int)$criterion['id']]);

        // Keep existing derived rows and update them in place; never clear stored data.
        $staleStatus=$ahp['is_complete']?'Tidak Memenuhi Syarat':'Perbandingan Belum Lengkap';
        $stale=$pdo->prepare('UPDATE hasil_perhitungan SET peringkat=0,status_rekomendasi=?,status_konsistensi=?');
        $stale->execute([$staleStatus,$ahp['is_complete']?'Tidak Dihitung':'Belum Diuji']);

        if($ahp['is_complete']&&$candidates){
            $save=$pdo->prepare('INSERT INTO hasil_perhitungan(kandidat_id,nilai_akhir,peringkat,status_rekomendasi,lambda_max,ci,ri,cr,status_konsistensi) VALUES(?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE nilai_akhir=VALUES(nilai_akhir),peringkat=VALUES(peringkat),status_rekomendasi=VALUES(status_rekomendasi),lambda_max=VALUES(lambda_max),ci=VALUES(ci),ri=VALUES(ri),cr=VALUES(cr),status_konsistensi=VALUES(status_konsistensi)');
            foreach($candidates as $candidate)$save->execute([$candidate['kandidat_id'],$candidate['nilai_akhir'],$candidate['peringkat'],$candidate['status_rekomendasi'],$ahp['lambda_max'],$ahp['ci'],$ahp['ri'],$ahp['cr'],$ahp['is_konsisten']?'Konsisten':'Tidak Konsisten']);
        }
        $pdo->commit();
    } catch(Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return ['ahp'=>$ahp,'candidates'=>$candidates,'alternative_analysis'=>$analysis??[]];
}
function get_pk_completion_summary(PDO $pdo): array { $out=[];foreach(fetch_pk($pdo) as $i=>$pk)$out[(int)$pk['id']]=['pairs_filled'=>0,'pairs_expected'=>0,'scores_filled'=>0,'scores_expected'=>0,'pair_done'=>false,'score_done'=>false,'status_label'=>'Terlibat dalam penilaian di luar sistem','badge_variant'=>'success'];return $out; }
