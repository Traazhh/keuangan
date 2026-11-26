<?php
require __DIR__.'/config.php';
try {
  $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4", DB_USER, DB_PASS,
    [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
} catch (Exception $e) { die("<h3>Koneksi database gagal.</h3><p>Periksa isi <b>config.php</b> (user/password MySQL) dan pastikan <b>database.sql</b> sudah di-import.</p>"); }

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES); }
function rp($n){ $n=round($n,2); return ($n<0?'(':'').'Rp '.number_format(abs($n),0,',','.').($n<0?')':''); }
function tgl($d){ return date('d/m/Y', strtotime($d)); }

// Simpan jurnal: WAJIB seimbang, atomik (semua tersimpan atau tidak sama sekali)
function post_journal($pdo, $tanggal, $ket, $lines) {
  $lines = array_values(array_filter($lines, fn($l)=>$l[1]>0 || $l[2]>0));
  $d = array_sum(array_column($lines,1)); $k = array_sum(array_column($lines,2));
  if (count($lines) < 2) throw new Exception("Minimal 2 baris jurnal.");
  if ($d <= 0 || abs($d-$k) > 0.001) throw new Exception("Jurnal TIDAK SEIMBANG: Debit ".rp($d)." ≠ Kredit ".rp($k));
  $pdo->beginTransaction();
  try {
    $pdo->prepare("INSERT INTO journals(tanggal,keterangan) VALUES(?,?)")->execute([$tanggal,$ket]);
    $id = $pdo->lastInsertId();
    $st = $pdo->prepare("INSERT INTO journal_lines(journal_id,account_id,debit,credit) VALUES(?,?,?,?)");
    foreach ($lines as $l) $st->execute([$id,$l[0],$l[1],$l[2]]);
    $pdo->commit();
  } catch (Throwable $x) { $pdo->rollBack(); throw $x; }
}

// Saldo tiap akun pada rentang tanggal (saldo sesuai saldo normal)
function saldo($pdo, $from, $to) {
  $st = $pdo->prepare("SELECT a.*, COALESCE(x.d,0) d, COALESCE(x.k,0) k FROM accounts a
    LEFT JOIN (SELECT l.account_id, SUM(l.debit) d, SUM(l.credit) k FROM journal_lines l
      JOIN journals j ON j.id=l.journal_id WHERE j.tanggal BETWEEN ? AND ? GROUP BY l.account_id) x
    ON x.account_id=a.id ORDER BY a.kode");
  $st->execute([$from,$to]);
  $r = $st->fetchAll();
  foreach ($r as &$a) $a['saldo'] = $a['saldo_normal']=='D' ? $a['d']-$a['k'] : $a['k']-$a['d'];
  return $r;
}
function laba($rows){ $l=0; foreach($rows as $a){ if($a['tipe']=='pendapatan')$l+=$a['saldo']; if($a['tipe']=='beban')$l-=$a['saldo']; } return $l; }
