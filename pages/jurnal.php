<?php $list = $pdo->query("SELECT j.*, (SELECT SUM(debit) FROM journal_lines WHERE journal_id=j.id) tot FROM journals j ORDER BY tanggal DESC, id DESC LIMIT 100")->fetchAll(); ?>
<div class="card"><h3>Jurnal Manual (penjualan kredit, beli barang utang, dll.)</h3>
<form method="post"><input type="hidden" name="aksi" value="jurnal">
<div class="row"><div><label>Tanggal</label><input type="date" name="tanggal" value="<?=date('Y-m-d')?>" required></div>
<div><label>Keterangan</label><input name="keterangan" required></div></div><br>
<table><thead><tr><th>Akun</th><th class="n">Debit</th><th class="n">Kredit</th></tr></thead><tbody id="rows"></tbody>
<tfoot><tr class="tot"><td>Total <span id="st"></span></td><td class="n" id="td">0</td><td class="n" id="tk">0</td></tr></tfoot></table>
<br><button type="button" class="y" onclick="add()">+ Tambah baris</button> <button id="sv">Simpan Jurnal</button></form></div>
<script>
const opts = `<option value="">-- pilih akun --</option><?php foreach($accounts as $a) echo "<option value='{$a['id']}'>".e($a['kode'].' '.$a['nama'])."</option>"; ?>`;
function add(){const t=document.createElement('tr');t.innerHTML=`<td><select name="akun[]">${opts}</select></td><td><input type="number" step="any" min="0" name="debit[]" value="0" oninput="hit()"></td><td><input type="number" step="any" min="0" name="kredit[]" value="0" oninput="hit()"></td>`;document.getElementById('rows').appendChild(t)}
function hit(){let d=0,k=0;document.querySelectorAll('[name="debit[]"]').forEach(i=>d+=+i.value||0);document.querySelectorAll('[name="kredit[]"]').forEach(i=>k+=+i.value||0);
td.textContent=d.toLocaleString('id-ID');tk.textContent=k.toLocaleString('id-ID');const ok=d>0&&Math.abs(d-k)<0.01;
st.innerHTML=ok?'<span class="badge b-ok">Seimbang</span>':'<span class="badge b-bad">Belum seimbang</span>';sv.disabled=!ok}
add();add();hit();
</script>
<div class="card"><h3>Riwayat (100 terakhir)</h3><table><tr><th>Tgl</th><th>Keterangan</th><th class="n">Nilai</th><th></th></tr>
<?php foreach($list as $j): $ls=$pdo->prepare("SELECT a.nama,l.debit,l.credit FROM journal_lines l JOIN accounts a ON a.id=l.account_id WHERE journal_id=? ORDER BY l.debit DESC"); $ls->execute([$j['id']]); ?>
<tr><td><?=tgl($j['tanggal'])?></td><td><b><?=e($j['keterangan'])?></b><br><?php foreach($ls as $l) echo '<span class="hint">'.($l['debit']>0?'D ':'&nbsp;&nbsp;&nbsp;K ').e($l['nama']).' '.rp($l['debit']>0?$l['debit']:$l['credit']).'</span><br>'; ?></td><td class="n"><?=rp($j['tot'])?></td>
<td><form method="post" onsubmit="return confirm('Hapus jurnal ini?')"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?=$j['id']?>"><button class="sm">Hapus</button></form></td></tr>
<?php endforeach; ?></table></div>
