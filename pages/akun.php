<div class="card"><form method="post"><input type="hidden" name="aksi" value="akun"><div class="row">
<div><label>Kode</label><input name="kode" required placeholder="5-205"></div><div><label>Nama Akun</label><input name="nama" required></div>
<div><label>Tipe</label><select name="tipe"><option value="aset">Aset</option><option value="kewajiban">Kewajiban</option><option value="modal">Modal</option><option value="pendapatan">Pendapatan</option><option value="beban">Beban</option></select></div>
<div><label>Kelompok Arus Kas</label><select name="arus"><option value="operasi">Operasi</option><option value="investasi">Investasi</option><option value="pendanaan">Pendanaan</option></select></div></div>
<label><input type="checkbox" name="is_kas" style="width:auto"> Ini akun kas/bank</label>
<label><input type="checkbox" name="prive" style="width:auto"> Pengurang modal (prive)</label><br><button>Tambah Akun</button></form></div>
<div class="card"><table><tr><th>Kode</th><th>Nama</th><th>Tipe</th><th>Saldo Normal</th></tr>
<?php foreach($accounts as $a) echo "<tr><td>".e($a['kode'])."</td><td>".e($a['nama'])."</td><td>{$a['tipe']}</td><td>".($a['saldo_normal']=='D'?'Debit':'Kredit')."</td></tr>"; ?></table></div>
