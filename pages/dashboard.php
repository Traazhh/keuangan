<?php
$today = date('Y-m-d');
$all = saldo($pdo, '2000-01-01', $today);
$kas = $aset = $kew = 0;
foreach ($all as $a) {
  if ($a['is_kas']) $kas += $a['saldo'];
  if ($a['tipe'] == 'aset') $aset += $a['saldo'];
  if ($a['tipe'] == 'kewajiban') $kew += $a['saldo'];
}

// Data 6 bulan terakhir
$nm = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$m = [];
for ($i = 5; $i >= 0; $i--) {
  $t = strtotime("first day of -$i month");
  $m[date('Y-m', $t)] = ['l' => $nm[(int)date('n', $t) - 1], 'p' => 0, 'b' => 0];
}
$st = $pdo->prepare("SELECT DATE_FORMAT(j.tanggal,'%Y-%m') ym, a.tipe, SUM(l.credit-l.debit) v
  FROM journal_lines l JOIN journals j ON j.id=l.journal_id JOIN accounts a ON a.id=l.account_id
  WHERE a.tipe IN ('pendapatan','beban') AND j.tanggal >= ? GROUP BY ym, a.tipe");
$st->execute([date('Y-m-01', strtotime('first day of -5 month'))]);
foreach ($st as $r) {
  if (!isset($m[$r['ym']])) continue;
  if ($r['tipe'] == 'pendapatan') $m[$r['ym']]['p'] = (float)$r['v'];
  else $m[$r['ym']]['b'] = -(float)$r['v'];
}
$mv = array_values($m);
$cur = $mv[5]; $prev = $mv[4];
$labaC = $cur['p'] - $cur['b']; $labaP = $prev['p'] - $prev['b'];

function delta($c, $p, $naikBaik = true) {
  if ($p == 0) return '<span class="dl n0">bulan lalu: -</span>';
  $x = round(($c - $p) / abs($p) * 100);
  $baik = $naikBaik ? $x >= 0 : $x <= 0;
  return '<span class="dl '.($baik ? 'up' : 'dn').'">'.($x >= 0 ? '▲ ' : '▼ ').abs($x).'% dari bulan lalu</span>';
}

// Komposisi beban bulan ini
$bb = $pdo->prepare("SELECT a.nama, SUM(l.debit-l.credit) v FROM journal_lines l
  JOIN journals j ON j.id=l.journal_id JOIN accounts a ON a.id=l.account_id
  WHERE a.tipe='beban' AND j.tanggal BETWEEN ? AND ? GROUP BY a.nama HAVING v>0 ORDER BY v DESC");
$bb->execute([date('Y-m-01'), date('Y-m-t')]);
$beban = $bb->fetchAll();

// Transaksi terbaru
$recent = $pdo->query("SELECT j.*, (SELECT SUM(debit) FROM journal_lines WHERE journal_id=j.id) tot
  FROM journals j ORDER BY tanggal DESC, id DESC LIMIT 6")->fetchAll();
$jam = (int)date('G');
$salam = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
?>
<section class="hero">
  <div>
    <h2><?= $salam ?>, <?= e(NAMA_USAHA) ?></h2>
    <p>Ringkasan keuangan bulan <?= $nm[(int)date('n') - 1] ?> <?= date('Y') ?>.</p>
  </div>
  <div class="hero-act">
    <a class="btn" href="?p=kas">Catat Transaksi</a>
    <a class="btn y" href="?p=laporan">Lihat Laporan</a>
  </div>
</section>

<div class="kpis">
  <div class="kpi k-g"><span>Kas &amp; Bank</span><b><?= rp($kas) ?></b><small>Total aset <?= rp($aset) ?></small></div>
  <div class="kpi"><span>Pendapatan</span><b><?= rp($cur['p']) ?></b><?= delta($cur['p'], $prev['p']) ?></div>
  <div class="kpi"><span>Beban</span><b><?= rp($cur['b']) ?></b><?= delta($cur['b'], $prev['b'], false) ?></div>
  <div class="kpi k-y"><span><?= $labaC >= 0 ? 'Laba' : 'Rugi' ?> Bulan Ini</span><b><?= rp($labaC) ?></b><?= delta($labaC, $labaP) ?></div>
</div>

<div class="dash2">
  <div class="card">
    <div class="card-h"><h3>Pendapatan vs Beban</h3><span class="hint">6 bulan terakhir</span></div>
    <div class="chart-box"><canvas id="cTren"></canvas></div>
  </div>
  <div class="card">
    <div class="card-h"><h3>Komposisi Beban</h3><span class="hint">Bulan ini</span></div>
    <div class="chart-box" id="boxDonut"><canvas id="cBeban"></canvas></div>
    <div class="empty" id="emptyDonut" style="display:none">Belum ada beban bulan ini</div>
  </div>
</div>

<div class="dash2 d-b">
  <div class="card">
    <div class="card-h"><h3>Transaksi Terbaru</h3><a href="?p=jurnal" class="hint">Lihat semua</a></div>
    <?php if (!$recent): ?><div class="empty">Belum ada transaksi. Mulai dengan mencatat modal awal.</div>
    <?php else: ?><table>
      <?php foreach ($recent as $j): ?>
      <tr><td style="width:90px" class="hint"><?= tgl($j['tanggal']) ?></td><td><?= e($j['keterangan']) ?></td><td class="n"><b><?= rp($j['tot']) ?></b></td></tr>
      <?php endforeach; ?></table><?php endif; ?>
  </div>
  <div class="card">
    <div class="card-h"><h3>Posisi Keuangan</h3></div>
    <div class="mini"><span>Total Aset</span><b><?= rp($aset) ?></b></div>
    <div class="mini"><span>Total Utang</span><b><?= rp($kew) ?></b></div>
    <div class="mini"><span>Modal Bersih</span><b><?= rp($aset - $kew) ?></b></div>
    <div class="mini"><span>Pembukuan</span>
      <?= $pdo->query("SELECT COUNT(*) FROM v_jurnal_tidak_seimbang")->fetchColumn()
        ? '<span class="badge b-bad">Tidak seimbang</span>' : '<span class="badge b-ok">Seimbang</span>' ?></div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
const G='#2e7d32', Y='#f9b800', rpf=v=>'Rp '+Number(v).toLocaleString('id-ID');
Chart.defaults.font.family='"Segoe UI",system-ui,sans-serif';
Chart.defaults.color='#6b7a72';
const tren=<?= json_encode($mv) ?>;
new Chart(cTren,{type:'bar',data:{labels:tren.map(x=>x.l),datasets:[
  {label:'Pendapatan',data:tren.map(x=>x.p),backgroundColor:G,borderRadius:5,maxBarThickness:28},
  {label:'Beban',data:tren.map(x=>x.b),backgroundColor:Y,borderRadius:5,maxBarThickness:28}]},
 options:{responsive:true,maintainAspectRatio:false,
  plugins:{legend:{position:'bottom',labels:{usePointStyle:true,boxWidth:8}},tooltip:{callbacks:{label:c=>' '+c.dataset.label+': '+rpf(c.raw)}}},
  scales:{x:{grid:{display:false}},y:{beginAtZero:true,border:{display:false},grid:{color:'#eef1ee'},
   ticks:{callback:v=>v>=1e6?(v/1e6)+' jt':v>=1e3?(v/1e3)+' rb':v}}}}});

const bb=<?= json_encode($beban) ?>;
if(!bb.length){boxDonut.style.display='none';emptyDonut.style.display='block'}
else new Chart(cBeban,{type:'doughnut',data:{labels:bb.map(x=>x.nama),datasets:[{data:bb.map(x=>+x.v),
  backgroundColor:['#2e7d32','#f9b800','#66bb6a','#ffd54f','#1b5e20','#c0ca33','#a5d6a7'],borderWidth:2,borderColor:'#fff'}]},
 options:{responsive:true,maintainAspectRatio:false,cutout:'62%',
  plugins:{legend:{position:'bottom',labels:{usePointStyle:true,boxWidth:8}},tooltip:{callbacks:{label:c=>' '+c.label+': '+rpf(c.raw)}}}}});
</script>