# Referensi kota studi

`indonesia-regencies.json` memuat nama 514 kabupaten/kota dari 38 provinsi,
diambil dari [API Wilayah Indonesia oleh emsifa](https://github.com/emsifa/api-wilayah-indonesia),
branch `gh-pages`, endpoint v2. Commit sumber dan waktu pengambilan tercatat dalam JSON.
Data disertakan secara lokal; halaman profil tidak mengirim permintaan ke API luar.

Untuk memperbarui daftar, jalankan `python tools/update_study_cities.py` dari root
proyek, tinjau perubahan JSON, lalu jalankan tes profil mahasiswa. Pembaruan
mengambil satu revisi sumber agar semua provinsi konsisten; file lama dipertahankan
jika pengambilan gagal atau pemeriksaan kelengkapan tidak lolos.

Nama pilihan disimpan pada kolom `kota_studi` yang sudah ada. Nilai lama dan
pilihan “Lainnya (isi sendiri)” tetap didukung. Daftar ini merupakan salinan
referensi pihak ketiga, bukan sinkronisasi langsung dengan Kemendagri.
