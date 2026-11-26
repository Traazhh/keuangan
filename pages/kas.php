<div class="card"><p class="hint">Cukup isi jumlah & pilih kategori. Sistem membuat jurnal debit-kredit otomatis dan pasti seimbang.</p>
<form method="post"><input type="hidden" name="aksi" value="kas">
<div class="row">
<div><label>Jenis</label><select name="arah"><option value="masuk">Uang MASUK</option><option value="keluar">Uang KELUAR</option></select></div>
<div><label>Tanggal</label><input type="date" name="tanggal" value="<?=date('Y-m-d')?>" required></div>
<div><label>Jumlah (Rp)</label><input type="number" name="jumlah" min="1" step="any" required></div>
<div><label>Lewat (Kas/Bank)</label><select name="kas"><?php foreach($accounts as $a) if($a['is_kas']) echo "<option value='{$a['id']}'>".e($a['nama'])."</option>"; ?></select></div>
<div><label>Kategori (akun lawan)</label><select name="lawan"><?php foreach($accounts as $a) if(!$a['is_kas']) echo "<option value='{$a['id']}'>".e($a['kode'].' - '.$a['nama'])."</option>"; ?></select></div>
</div>
<label>Keterangan</label><input name="keterangan" placeholder="contoh: Penjualan harian / Bayar listrik" required><br><br>
<button>Simpan Transaksi</button></form></div>
<p class="hint">Contoh: Penjualan tunai → Uang MASUK, kategori Pendapatan Penjualan. Bayar sewa → Uang KELUAR, kategori Beban Sewa. Modal awal → Uang MASUK, kategori Modal Pemilik. Penjualan/pembelian kredit → gunakan menu Jurnal.</p>
