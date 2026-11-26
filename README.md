# Aplikasi Laporan Keuangan UMKM
PHP 8 + MySQL. Neraca, Laba Rugi, Arus Kas; jurnal double-entry (debit = kredit selalu divalidasi), cetak & unduh PDF.

## Cara pakai (XAMPP/Laragon)
1. Salin folder ke `htdocs` (XAMPP) atau `www` (Laragon).
2. Import `database.sql` lewat phpMyAdmin.
3. Edit `config.php` -> isi `DB_PASS` (password MySQL) dan `NAMA_USAHA`.
4. Buka http://localhost/laporan-keuangan-umkm/
