<?php
$t = $_GET['t'] ?? 'neraca'; if(!in_array($t,['neraca','labarugi','aruskas'])) $t='neraca';
$from = $_GET['from'] ?? date('Y-m-01'); $to = $_GET['to'] ?? date('Y-m-t');
$judul = ['neraca'=>'Neraca (Laporan Posisi Keuangan)','labarugi'=>'Laporan Laba Rugi','aruskas'=>'Laporan Arus Kas'][$t];
$periode = $t=='neraca' ? 'Per '.tgl($to) : 'Periode '.tgl($from).' s/d '.tgl($to);
function baris($label,$v,$cls=''){ return "<tr class='$cls'><td>".e($label)."</td><td class='n'>".rp($v)."</td></tr>"; }
?>
<div class="tabs noprint"><?php foreach(['neraca'=>'Neraca','labarugi'=>'Laba Rugi','aruskas'=>'Arus Kas'] as $k=>$v) echo "<a class='".($t==$k?'on':'')."' href='?p=laporan&t=$k&from=$from&to=$to'>$v</a>"; ?></div>
<div class="card noprint"><form method="get" class="row" style="align-items:end"><input type="hidden" name="p" value="laporan"><input type="hidden" name="t" value="<?=$t?>">
<div><label><?=$t=='neraca'?'(tidak dipakai)':'Dari'?></label><input type="date" name="from" value="<?=$from?>"></div><div><label>Sampai</label><input type="date" name="to" value="<?=$to?>"></div>
<div><button>Tampilkan</button> <button type="button" class="y" onclick="window.print()">Cetak</button> <button type="button" class="y" onclick="pdf()">Unduh PDF</button></div></form></div>
<div class="card" id="report"><div class="rep-h"><h3><?=e(NAMA_USAHA)?></h3><b><?=$judul?></b><br><span class="hint"><?=$periode?></span></div>
<table>
<?php
if ($t=='neraca') {
  $r = saldo($pdo,'2000-01-01',$to); $lb = laba($r);
  $g = ['aset'=>0,'kewajiban'=>0,'modal'=>0];
  foreach(['aset'=>'ASET','kewajiban'=>'KEWAJIBAN','modal'=>'MODAL'] as $k=>$lbl){
    echo "<tr class='sec'><td colspan=2>$lbl</td></tr>";
    foreach($r as $a) if($a['tipe']==$k && $a['saldo']!=0){ $v=$a['saldo_normal']==($k=='aset'?'D':'K')?$a['saldo']:-$a['saldo']; $g[$k]+=$v; echo baris($a['nama'],$v); }
    if($k=='modal'){ $g[$k]+=$lb; echo baris('Laba (Rugi) Berjalan',$lb); }
    echo baris("Total $lbl",$g[$k],'tot');
  }
  $pas=$g['kewajiban']+$g['modal'];
  echo baris('TOTAL KEWAJIBAN + MODAL',$pas,'tot');
  $ok = abs($g['aset']-$pas)<0.01;
  echo "</table><p>Kontrol: Aset = Kewajiban + Modal → ".($ok?'<span class="badge b-ok">SEIMBANG</span>':'<span class="badge b-bad">TIDAK SEIMBANG</span>')."</p><table>";
} elseif ($t=='labarugi') {
  $r = saldo($pdo,$from,$to); $tp=0;$tb=0;
  echo "<tr class='sec'><td colspan=2>PENDAPATAN</td></tr>"; foreach($r as $a) if($a['tipe']=='pendapatan'&&$a['saldo']!=0){$tp+=$a['saldo'];echo baris($a['nama'],$a['saldo']);} echo baris('Total Pendapatan',$tp,'tot');
  echo "<tr class='sec'><td colspan=2>BEBAN</td></tr>"; foreach($r as $a) if($a['tipe']=='beban'&&$a['saldo']!=0){$tb+=$a['saldo'];echo baris($a['nama'],$a['saldo']);} echo baris('Total Beban',$tb,'tot');
  echo baris($tp-$tb>=0?'LABA BERSIH':'RUGI BERSIH',$tp-$tb,'tot');
} else {
  // Arus kas metode langsung: uang masuk/keluar dikelompokkan menurut akun lawan
  $aw = $pdo->prepare("SELECT COALESCE(SUM(l.debit-l.credit),0) FROM journal_lines l JOIN accounts a ON a.id=l.account_id JOIN journals j ON j.id=l.journal_id WHERE a.is_kas=1 AND j.tanggal<?");
  $aw->execute([$from]); $awal=(float)$aw->fetchColumn();
  $q = $pdo->prepare("SELECT a.arus, a.nama, SUM(l.credit-l.debit) v FROM journal_lines l JOIN accounts a ON a.id=l.account_id JOIN journals j ON j.id=l.journal_id
    WHERE a.is_kas=0 AND j.tanggal BETWEEN ? AND ? AND l.journal_id IN (SELECT journal_id FROM journal_lines jl JOIN accounts ak ON ak.id=jl.account_id WHERE ak.is_kas=1)
    GROUP BY a.arus,a.nama HAVING v<>0 ORDER BY a.arus,a.nama");
  $q->execute([$from,$to]); $d=['operasi'=>[],'investasi'=>[],'pendanaan'=>[]]; foreach($q as $x) $d[$x['arus']][]=$x;
  $net=0;
  foreach(['operasi'=>'AKTIVITAS OPERASI','investasi'=>'AKTIVITAS INVESTASI','pendanaan'=>'AKTIVITAS PENDANAAN'] as $k=>$lbl){
    echo "<tr class='sec'><td colspan=2>$lbl</td></tr>"; $s=0;
    foreach($d[$k] as $x){ $s+=$x['v']; echo baris(($x['v']>0?'Penerimaan dari ':'Pembayaran untuk ').$x['nama'],$x['v']); }
    if(!$d[$k]) echo "<tr><td colspan=2 class='hint'>Tidak ada transaksi</td></tr>";
    echo baris("Kas bersih dari $k",$s,'tot'); $net+=$s;
  }
  echo baris('Kenaikan (Penurunan) Kas',$net,'tot'); echo baris('Saldo Kas Awal',$awal); echo baris('SALDO KAS AKHIR',$awal+$net,'tot');
  $ak=$pdo->prepare("SELECT COALESCE(SUM(l.debit-l.credit),0) FROM journal_lines l JOIN accounts a ON a.id=l.account_id JOIN journals j ON j.id=l.journal_id WHERE a.is_kas=1 AND j.tanggal<=?"); $ak->execute([$to]);
  echo "</table><p>Kontrol dengan saldo Kas+Bank di buku: ".(abs($ak->fetchColumn()-($awal+$net))<0.01?'<span class="badge b-ok">COCOK</span>':'<span class="badge b-bad">TIDAK COCOK</span>')."</p><table>";
}
?></table></div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>function pdf(){html2pdf().set({margin:12,filename:'<?=$t?>-<?=$to?>.pdf',html2canvas:{scale:2},jsPDF:{unit:'mm',format:'a4'}}).from(document.getElementById('report')).save()}</script>
