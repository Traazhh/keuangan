<?php
require __DIR__.'/db.php';
$p = $_GET['p'] ?? 'dashboard';
$allowed = ['dashboard','kas','jurnal','akun','laporan'];
if (!in_array($p,$allowed)) $p='dashboard';
$msg = ''; $err = '';
$accounts = $pdo->query("SELECT * FROM accounts ORDER BY kode")->fetchAll();

if ($_SERVER['REQUEST_METHOD']==='POST') {
  try {
    $a = $_POST['aksi'] ?? '';
    if ($a==='kas') {
      $n = (float)$_POST['jumlah']; $kas=(int)$_POST['kas']; $lawan=(int)$_POST['lawan'];
      $lines = $_POST['arah']==='masuk' ? [[$kas,$n,0],[$lawan,0,$n]] : [[$lawan,$n,0],[$kas,0,$n]];
      post_journal($pdo,$_POST['tanggal'],$_POST['keterangan'],$lines);
      $msg = "Transaksi tersimpan (jurnal otomatis seimbang).";
    } elseif ($a==='jurnal') {
      $lines=[]; foreach($_POST['akun'] as $i=>$id) if($id) $lines[]=[(int)$id,(float)$_POST['debit'][$i],(float)$_POST['kredit'][$i]];
      post_journal($pdo,$_POST['tanggal'],$_POST['keterangan'],$lines);
      $msg = "Jurnal tersimpan.";
    } elseif ($a==='hapus') {
      $pdo->prepare("DELETE FROM journals WHERE id=?")->execute([(int)$_POST['id']]); $msg="Jurnal dihapus.";
    } elseif ($a==='akun') {
      $t=$_POST['tipe']; $sn=in_array($t,['aset','beban'])?'D':'K';
      if ($t==='modal' && !empty($_POST['prive'])) $sn='D';
      $pdo->prepare("INSERT INTO accounts(kode,nama,tipe,saldo_normal,is_kas,arus) VALUES(?,?,?,?,?,?)")
        ->execute([$_POST['kode'],$_POST['nama'],$t,$sn,!empty($_POST['is_kas'])?1:0,$_POST['arus']]);
      $msg="Akun ditambahkan.";
    }
    $accounts = $pdo->query("SELECT * FROM accounts ORDER BY kode")->fetchAll();
  } catch (Throwable $x) { $err = $x->getMessage(); }
}
$nav = [
 'dashboard'=>['Beranda','<path d="M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10"/>'],
 'kas'=>['Uang Masuk / Keluar','<path d="M7 17L17 7M9 7h8v8"/>'],
 'jurnal'=>['Jurnal','<path d="M5 4h11a3 3 0 013 3v13H8a3 3 0 01-3-3V4zM9 9h6M9 13h6"/>'],
 'laporan'=>['Laporan','<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>'],
 'akun'=>['Daftar Akun','<path d="M4 6h16M4 12h16M4 18h10"/>'],
];
$bad = $pdo->query("SELECT COUNT(*) FROM v_jurnal_tidak_seimbang")->fetchColumn();
?><!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($nav[$p][0])?> · <?=e(NAMA_USAHA)?></title><link rel="stylesheet" href="assets/style.css"></head><body>
<input type="checkbox" id="mn" hidden>
<aside class="side">
  <div class="brand"><span class="logo">K</span><div><b><?=e(NAMA_USAHA)?></b><small>Pembukuan UMKM</small></div></div>
  <nav><?php foreach($nav as $k=>$v): ?>
    <a href="?p=<?=$k?>" class="<?=$p==$k?'on':''?>"><svg viewBox="0 0 24 24"><?=$v[1]?></svg><?=$v[0]?></a>
  <?php endforeach; ?></nav>
  <div class="side-foot"><span class="dot <?=$bad?'r':''?>"></span><?=$bad?'Ada jurnal tidak seimbang':'Semua jurnal seimbang'?></div>
</aside>
<label for="mn" class="burger"><svg viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg></label>
<label for="mn" class="scrim"></label>
<main>
  <div class="page-h"><div><h1><?=e($nav[$p][0])?></h1><span><?=date('d/m/Y')?></span></div></div>
  <?php if($msg):?><div class="alert ok"><?=e($msg)?></div><?php endif; if($err):?><div class="alert bad"><?=e($err)?></div><?php endif; ?>
  <?php include __DIR__."/pages/$p.php"; ?>
</main></body></html>
