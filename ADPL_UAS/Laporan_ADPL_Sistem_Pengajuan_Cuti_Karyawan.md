# LAPORAN TUGAS BESAR ANALISIS DAN DESAIN PERANGKAT LUNAK (ADPL)

## SISTEM INFORMASI PENGAJUAN CUTI KARYAWAN (BERBASIS WEB)

| No | Nama | NIM | Tanggung Jawab Fitur |
|---|---|---|---|
| 1 | Adrian Rangga Pandita | 60225131 | FR-01 Autentikasi, Hak Akses, Profil & Saldo Cuti |
| 2 | Ridho Alfathih | 60225125 | FR-02 Pengajuan Cuti oleh Karyawan |
| 3 | Muhammad Riza Raditya | 60225132 | FR-03 Persetujuan/Penolakan Cuti |
| 4 | Mahesa Gilang Purnama | 60225151 | FR-04 Rekapitulasi & Laporan Riwayat Cuti |

Program Studi Informatika — Universitas Islam Negeri K.H. Abdurrahman Wahid Pekalongan — 2026

> Untuk melihat diagram di VS Code: pasang Java, Graphviz, dan ekstensi **Markdown Preview Enhanced**, lalu tekan `Ctrl+K V`.

# BAB I — PENDAHULUAN

## 1.1 Latar Belakang

Pengelolaan cuti merupakan bagian penting dari manajemen sumber daya manusia (SDM). Pengelolaan ini memengaruhi kesejahteraan karyawan, akurasi administrasi kehadiran, dan kelancaran operasional perusahaan. Di Indonesia, pengusaha wajib memberikan waktu istirahat dan cuti kepada pekerja. Cuti tahunan diberikan sekurang-kurangnya 12 hari kerja setelah pekerja bekerja selama 12 bulan secara terus-menerus. Pelaksanaan lebih lanjut cuti tahunan diatur dalam perjanjian kerja, peraturan perusahaan, atau perjanjian kerja bersama. Perusahaan karenanya perlu menerjemahkan hak ini ke dalam aturan internal yang konsisten dan dapat dilacak, yang mencakup kuota, syarat pengambilan, dan prosedur persetujuan.

Dari sisi regulasi, ketentuan waktu istirahat dan cuti dalam Undang-Undang Ketenagakerjaan (UU No. 13 Tahun 2003) telah diubah melalui UU Cipta Kerja. Perubahan itu hanya mewajibkan cuti tahunan minimal 12 hari kerja, sedangkan istirahat atau cuti panjang tidak lagi menjadi kewajiban umum perusahaan dan dapat diberikan oleh perusahaan tertentu sesuai perjanjian kerja, peraturan perusahaan, atau perjanjian kerja bersama (PP No. 35 Tahun 2021; Putusan MK No. 168/PUU-XXI/2023). Selain cuti tahunan, terdapat pula cuti khusus yang diatur dalam Pasal 93 ayat (2) UU Ketenagakerjaan. Pekerja yang menggunakan hak cuti tahunan tetap berhak atas upah penuh, dan cuti tahunan yang belum diambil dapat berimplikasi finansial karena pekerja berhak atas uang penggantian hak cuti tahunan ketika mengalami PHK atau mengundurkan diri. Pencatatan saldo cuti yang akurat dengan demikian berdampak langsung pada hak pekerja dan kewajiban perusahaan.

Dalam praktiknya, banyak perusahaan skala menengah dan kantor operasional di Indonesia masih mengelola pengajuan cuti secara konvensional. Alat yang dipakai berupa formulir kertas, pesan singkat (*chat*), dan rekap *spreadsheet* terpisah. Pola kerja dinamis, seperti tugas luar kantor dan pembagian *shift*, membuat tanda tangan fisik dan konfirmasi berjenjang sering tersendat. Riwayat pengajuan tercecer di percakapan, dan atasan sulit memantau ketersediaan personel di divisinya. Akibatnya, rekapitulasi bulanan maupun tahunan oleh HRD memakan waktu dan rawan salah hitung.

Oleh karena itu, dibutuhkan Sistem Informasi Pengajuan Cuti Karyawan berbasis web yang terintegrasi. Sistem ini mempercepat pengajuan, mendukung persetujuan berjenjang, menjaga akurasi sisa kuota cuti secara *real-time*, serta mempermudah penyusunan laporan periodik. Penerapan *role-based access control* dan pola arsitektur MVC juga membuat sistem lebih mudah dikembangkan dan dipelihara.

## 1.2 Identifikasi Masalah

1. Proses pengajuan dan persetujuan cuti melalui formulir fisik atau *chat* lambat dan rawan terlewat.
2. Informasi sisa kuota cuti tidak *real-time* dan rentan salah hitung (*human error*) pada rekapitulasi manual.
3. Karyawan kurang mendapat transparansi tentang status pengajuan dan alasan penolakan.
4. Atasan sulit memantau jadwal cuti antar-karyawan dalam satu divisi, sehingga berisiko terjadi kekurangan personel pada jam sibuk atau saat tenggat proyek.
5. Rekapitulasi riwayat dan laporan cuti bulanan/tahunan oleh HRD memakan waktu lama karena data tersebar di banyak media.

## 1.3 Rumusan Masalah

1. Bagaimana merancang sistem yang memungkinkan karyawan mengajukan cuti secara daring dengan alur yang cepat, tercatat, dan tervalidasi?
2. Bagaimana sistem dapat menyajikan dan memperbarui sisa kuota cuti secara akurat dan *real-time*, serta membatasi hak akses sesuai peran pengguna?
3. Bagaimana sistem dapat memberi transparansi status dan alasan keputusan kepada karyawan melalui alur persetujuan berjenjang oleh atasan dan HRD?
4. Bagaimana sistem dapat membantu atasan memantau ketersediaan personel divisi saat memutuskan pengajuan cuti?
5. Bagaimana sistem dapat menghasilkan rekapitulasi dan laporan riwayat cuti periodik secara otomatis dan cepat bagi HRD?

## 1.4 Tujuan Pengembangan Sistem

1. Menyediakan fitur pengajuan cuti daring dengan validasi tanggal, jenis cuti, lampiran, dan saldo (menjawab rumusan 1).
2. Menyediakan autentikasi, manajemen hak akses berbasis peran, serta tampilan profil dan saldo cuti *real-time* (menjawab rumusan 2).
3. Menyediakan alur persetujuan/penolakan berjenjang (Atasan lalu HRD) dengan status dan catatan keputusan yang dapat dilihat karyawan (menjawab rumusan 3).
4. Menyediakan informasi ketersediaan personel divisi sebagai bahan pertimbangan persetujuan (menjawab rumusan 4).
5. Menyediakan fitur rekapitulasi dan laporan riwayat cuti yang dapat difilter dan diekspor (menjawab rumusan 5).

## 1.5 Gambaran Umum Sistem yang Diusulkan

Sistem yang diusulkan adalah aplikasi web dengan arsitektur MVC dan tiga aktor utama: **Karyawan**, **Atasan/Manajer Divisi**, dan **Admin HRD**. Alur kerja ringkasnya sebagai berikut.

1. **Autentikasi.** Pengguna masuk melalui halaman *login*. Sistem mengenali peran pengguna dan menampilkan dashboard serta menu sesuai hak aksesnya. Karyawan dapat melihat profil dan saldo cuti per jenis cuti.
2. **Pengajuan.** Karyawan memilih jenis cuti, tanggal, dan alasan. Untuk jenis cuti yang mewajibkan bukti, misalnya cuti sakit, karyawan mengunggah lampiran. Sistem memvalidasi tanggal, lampiran, dan kecukupan saldo, lalu menyimpan pengajuan berstatus *Diajukan* dan memberi notifikasi kepada atasan.
3. **Persetujuan berjenjang.** Atasan meninjau pengajuan, termasuk ketersediaan personel divisi, lalu menyetujui atau menolak. Jika disetujui, pengajuan diteruskan ke Admin HRD sebagai persetujuan final. Penolakan wajib disertai catatan. Saldo cuti dikurangi saat persetujuan final. Pengajuan atasan sendiri langsung masuk ke HRD.
4. **Pelaporan.** Admin HRD membuat rekapitulasi dan laporan riwayat cuti berdasarkan periode, divisi, dan status, lalu mengekspornya ke PDF atau Excel.
5. **Pendukung.** Admin HRD mengelola data karyawan, divisi, jenis cuti, dan saldo tahunan.

# BAB II — ANALISIS KEBUTUHAN

## 2.1 Analisis Permasalahan

Berikut perbandingan antara sistem berjalan (semi-manual) dan sistem yang diusulkan.

**Tabel 2.1 Perbandingan Sistem Berjalan dan Sistem yang Diusulkan**

| Aspek | Sistem Berjalan (Semi-Manual) | Sistem yang Diusulkan |
|---|---|---|
| Pengajuan | Formulir kertas atau pesan *chat* ke atasan | Formulir web dengan validasi otomatis |
| Persetujuan | Tanda tangan fisik atau balasan *chat*, sering tertunda | Alur berjenjang Atasan → HRD dengan notifikasi dan status |
| Saldo cuti | Dihitung manual di *spreadsheet*, tidak *real-time* | Dihitung otomatis dan diperbarui saat persetujuan final |
| Transparansi | Karyawan harus menanyakan status dan alasan penolakan | Status dan catatan keputusan tampil di akun karyawan |
| Pemantauan divisi | Tidak ada kalender terpusat | Informasi ketersediaan personel divisi saat persetujuan |
| Lampiran bukti | Foto di *chat*, mudah hilang | Unggahan terstruktur, tersimpan bersama pengajuan |
| Rekap/laporan | Menyalin data dari banyak sumber, lama dan rawan salah | Laporan otomatis dengan filter dan ekspor |
| Keamanan data | Berkas tersebar, tanpa kontrol akses | Hak akses per peran dan penyimpanan terpusat |

Analisis akar masalah menunjukkan lima penyebab utama: data cuti terfragmentasi di banyak media, alur persetujuan tidak terstandar, perhitungan saldo dilakukan manual, tidak ada pelacakan status, dan tidak ada pelaporan terpusat. Sistem yang diusulkan mengatasinya melalui basis data tunggal, alur kerja berstatus, dan perhitungan otomatis.

Aturan bisnis berikut menjadi dasar sistem dan bersifat konfigurasi agar dapat disesuaikan dengan kebijakan perusahaan.

**Tabel 2.2 Aturan Bisnis Sistem**

| Kode | Aturan Bisnis |
|---|---|
| BR-01 | Kuota cuti tahunan dikonfigurasi per perusahaan dan tidak boleh kurang dari 12 hari kerja. Hak muncul setelah masa kerja 12 bulan terus-menerus. |
| BR-02 | Jumlah hari cuti dihitung dalam hari kerja, tidak termasuk akhir pekan serta hari libur nasional/cuti bersama pada tabel `HariLibur`. |
| BR-03 | Cuti sakit mewajibkan lampiran surat dokter. Cuti khusus mengikuti kebijakan perusahaan, merujuk Pasal 93 ayat (2) UU 13/2003. |
| BR-04 | Pengajuan hanya dapat dibuat bila `sisa − dalamProses ≥ jumlahHari` untuk jenis cuti yang memotong saldo. |
| BR-05 | Persetujuan bersifat dua tingkat (Atasan lalu HRD). Pengajuan Atasan langsung ke tingkat HRD. Atasan tidak dapat memutuskan pengajuannya sendiri. |
| BR-06 | Penolakan wajib disertai catatan. Saldo dikurangi hanya saat persetujuan final, dan saldo dalam proses dilepas bila ditolak. |
| BR-07 | Pengajuan hanya dapat dibuat untuk tanggal yang belum lewat, dan tidak boleh tumpang tindih dengan pengajuan aktif milik karyawan yang sama. |

## 2.2 Identifikasi Pengguna atau Aktor

**Tabel 2.3 Aktor dan Hak Akses**

| Aktor | Peran | Hak Akses |
|---|---|---|
| **Karyawan** | Pegawai yang memiliki hak cuti | Login, melihat profil dan saldo, mengajukan cuti, mengunggah lampiran, melihat riwayat dan status pengajuan sendiri |
| **Atasan/Manajer Divisi** | Kepala divisi. Merupakan Karyawan (generalisasi) sekaligus pemberi persetujuan tingkat 1 | Seluruh hak Karyawan, serta melihat pengajuan anggota divisinya, melihat kalender cuti divisi, dan menyetujui/menolak (tingkat 1) |
| **Admin HRD** | Pengelola SDM | Persetujuan final (tingkat 2), kelola data karyawan/divisi/jenis cuti/saldo, membuat dan mengekspor laporan seluruh divisi |

## 2.3 Teknik Pengumpulan Kebutuhan

Catatan: bagian bertanda `[...]` perlu disesuaikan dengan kegiatan pengumpulan data yang benar-benar dilakukan kelompok.

**Tabel 2.4 Teknik Pengumpulan Kebutuhan**

| Teknik | Penerapan | Hasil yang Diharapkan |
|---|---|---|
| **Observasi** | Mengamati alur pengajuan cuti di `[nama perusahaan/unit]`, mulai dari pengisian formulir, tanda tangan, hingga pencatatan di *spreadsheet*. Tanggal observasi: `[...]`. | Titik hambatan alur, waktu tunggu, dan kesalahan pencatatan |
| **Wawancara** | Wawancara semi-terstruktur dengan `[jumlah]` staf HRD, `[jumlah]` atasan divisi, dan `[jumlah]` karyawan. Pertanyaan meliputi kendala pengajuan, cara menghitung saldo, dan kebutuhan laporan. | Daftar kebutuhan, aturan bisnis, dan ekspektasi pengguna per aktor |
| **Studi Dokumen** | Mempelajari SOP/peraturan perusahaan tentang cuti, formulir cuti, rekap *spreadsheet*, dan regulasi ketenagakerjaan (cuti tahunan minimal 12 hari kerja, cuti khusus, cuti panjang bagi perusahaan tertentu). | Jenis cuti, kuota, tingkatan persetujuan, dan format laporan |

## 2.4 Kebutuhan Fungsional (Functional Requirements / FR)

**Tabel 2.5 Pemetaan Kebutuhan Fungsional**

| Kode FR | Nama Kebutuhan | Deskripsi Sistem | Aktor Terkait | Penanggung Jawab |
|---|---|---|---|---|
| **FR-01** | Autentikasi, Hak Akses, Profil & Saldo Cuti | Sistem memverifikasi kredensial, membatasi percobaan gagal, membuat sesi, mengarahkan pengguna sesuai peran, dan menampilkan profil serta saldo cuti per jenis cuti | Karyawan, Atasan, Admin HRD | Adrian Rangga Pandita (60225131) |
| **FR-02** | Pengajuan Cuti oleh Karyawan | Karyawan mengisi jenis cuti, tanggal, alasan, dan lampiran. Sistem memvalidasi tanggal, lampiran, dan saldo, menyimpan pengajuan berstatus *Diajukan*, dan memberi notifikasi ke atasan | Karyawan, Atasan | Ridho Alfathih (60225125) |
| **FR-03** | Persetujuan/Penolakan Cuti | Atasan (tingkat 1) dan HRD (tingkat 2) meninjau, menyetujui, atau menolak dengan catatan. Sistem memperbarui status, mengurangi/melepas saldo, dan memberi notifikasi | Atasan, Admin HRD | Muhammad Riza Raditya (60225132) |
| **FR-04** | Rekapitulasi & Laporan Riwayat Cuti | Sistem menyusun laporan berdasarkan periode, divisi, dan status, menghitung total per divisi, lalu mengekspor ke PDF/Excel | Admin HRD | Mahesa Gilang Purnama (60225151) |
| FR-05 | Kelola Data Karyawan & Divisi | Admin HRD menambah, mengubah, dan menonaktifkan karyawan dan divisi, serta menetapkan atasan divisi | Admin HRD | Pendukung (usulan: Adrian) |
| FR-06 | Kelola Jenis Cuti & Saldo Tahunan | Admin HRD mengelola jenis cuti (kuota, wajib lampiran, memotong saldo) dan menginisialisasi saldo tahunan | Admin HRD | Pendukung (usulan: Mahesa) |
| FR-07 | Riwayat & Status Pengajuan | Karyawan melihat daftar pengajuan sendiri beserta status dan catatan keputusan | Karyawan, Atasan | Pendukung (usulan: Ridho) |
| FR-08 | Kalender Cuti Divisi | Atasan melihat jadwal cuti anggota divisi dan jumlah personel hadir pada rentang tanggal pengajuan | Atasan | Pendukung (usulan: Riza) |

## 2.5 Kebutuhan Non-Fungsional (Non-Functional Requirements / NFR)

**Tabel 2.6 Kebutuhan Non-Fungsional**

| Kode | Aspek | Deskripsi |
|---|---|---|
| **NFR-01** | Keamanan | Kata sandi disimpan sebagai *hash* (misalnya bcrypt/Argon2). Komunikasi memakai HTTPS. Akun terkunci setelah 5 kali gagal login. Sesi berakhir otomatis setelah ± 30 menit tidak aktif. Akses menu dan data dibatasi per peran (RBAC). Unggahan dibatasi pada tipe dan ukuran berkas tertentu. |
| **NFR-02** | Kinerja | Halaman utama dan proses pengajuan dimuat/diproses ≤ 3 detik pada ± 50 pengguna bersamaan. Laporan periode satu tahun dihasilkan ≤ 10 detik. |
| **NFR-03** | Kemudahan Penggunaan | Antarmuka responsif (desktop dan *mobile*). Pengajuan cuti dapat diselesaikan ≤ 3 langkah dari dashboard. Pesan kesalahan jelas, dan istilah konsisten dalam Bahasa Indonesia. |
| **NFR-04** | Ketersediaan | Sistem tersedia ≥ 99% pada jam kerja. Dilakukan pencadangan basis data berkala (minimal harian) dan dapat dipulihkan. |
| **NFR-05** | Integritas Data | Transaksi basis data bersifat atomik (ACID), misalnya pembaruan status dan saldo dalam satu transaksi. Kunci asing dan batasan unik mencegah data yatim dan duplikat. Jejak audit (siapa, kapan, keputusan) dicatat untuk setiap persetujuan. |

# BAB III — PEMODELAN SISTEM

Seluruh diagram dimodelkan dengan notasi UML. Kode PlantUML setiap diagram ditampilkan langsung pada subbab terkait.

## 3.1 Use Case Diagram dan Deskripsinya

Use Case Diagram melibatkan tiga aktor: Karyawan, Atasan/Manajer, dan Admin HRD. Relasi yang dipakai adalah sebagai berikut.

- **Association** antara aktor dan use case.
- **Generalization**: Atasan mewarisi Karyawan, karena atasan juga dapat mengajukan cuti.
- **<<include>>**: semua fitur yang memerlukan autentikasi menyertakan Login (UC-01), dan Ajukan Cuti menyertakan Validasi Saldo & Tanggal (UC-04).
- **<<extend>>**: Unggah Lampiran Surat Dokter memperluas Ajukan Cuti (khusus cuti sakit), Lihat Kalender Cuti Divisi memperluas Setujui/Tolak Cuti, dan Ekspor Laporan memperluas Buat Laporan Rekapitulasi.

```plantuml
@startuml
skinparam backgroundColor white
skinparam dpi 120
left to right direction
skinparam packageStyle rectangle
skinparam shadowing false

actor "Karyawan" as KRY
actor "Atasan / Manajer" as ATS
actor "Admin HRD" as HRD

ATS --|> KRY

rectangle "Sistem Informasi Pengajuan Cuti Karyawan" {
  usecase "UC-01\nLogin" as UC01
  usecase "UC-02\nLihat Profil & Saldo Cuti" as UC02
  usecase "UC-03\nAjukan Cuti" as UC03
  usecase "UC-04\nValidasi Saldo & Tanggal" as UC04
  usecase "UC-05\nUnggah Lampiran Surat Dokter" as UC05
  usecase "UC-06\nLihat Riwayat & Status Pengajuan" as UC06
  usecase "UC-07\nSetujui / Tolak Cuti" as UC07
  usecase "UC-08\nLihat Kalender Cuti Divisi" as UC08
  usecase "UC-09\nBuat Laporan Rekapitulasi Cuti" as UC09
  usecase "UC-10\nEkspor Laporan (PDF/Excel)" as UC10
  usecase "UC-11\nKelola Data Karyawan & Divisi" as UC11
  usecase "UC-12\nKelola Jenis Cuti & Saldo Tahunan" as UC12
}

KRY --> UC01
KRY --> UC02
KRY --> UC03
KRY --> UC06

ATS --> UC07
ATS --> UC08

HRD --> UC01
HRD --> UC07
HRD --> UC09
HRD --> UC11
HRD --> UC12

UC02 ..> UC01 : <<include>>
UC03 ..> UC01 : <<include>>
UC06 ..> UC01 : <<include>>
UC07 ..> UC01 : <<include>>
UC09 ..> UC01 : <<include>>
UC11 ..> UC01 : <<include>>
UC12 ..> UC01 : <<include>>
UC03 ..> UC04 : <<include>>

UC05 ..> UC03 : <<extend>>
UC08 ..> UC07 : <<extend>>
UC10 ..> UC09 : <<extend>>

note right of UC05
  Extension point: jenis cuti
  mewajibkan lampiran (cuti sakit)
end note
@enduml
```

*Gambar 3.1 Use Case Diagram Sistem Informasi Pengajuan Cuti Karyawan*

### 3.1.1 Tabel Deskripsi Use Case

**Tabel Deskripsi UC-01 Login**

| Elemen | Deskripsi |
|---|---|
| **Aktor** | Karyawan, Atasan, Admin HRD |
| **Deskripsi** | Pengguna masuk ke sistem dengan username dan password |
| **Prakondisi** | Akun terdaftar dan berstatus aktif |
| **Skenario Normal** | 1. Pengguna membuka halaman login.<br>2. Pengguna mengisi username dan password, lalu menekan *Login*.<br>3. Sistem memverifikasi kredensial.<br>4. Sistem membuat sesi dan menampilkan dashboard sesuai peran. |
| **Skenario Alternatif** | 3a. Kredensial salah: sistem menambah hitungan gagal dan menampilkan pesan, lalu kembali ke langkah 2.<br>3b. Gagal ≥ 5 kali: akun dikunci dan pengguna diminta menghubungi Admin HRD.<br>3c. Akun nonaktif atau tidak ditemukan: pesan gagal ditampilkan. |
| **Pascakondisi** | Sesi aktif dan hak akses sesuai peran |

**Tabel Deskripsi UC-02 Lihat Profil & Saldo Cuti**

| Elemen | Deskripsi |
|---|---|
| **Aktor** | Karyawan (termasuk Atasan) |
| **Deskripsi** | Menampilkan data profil dan saldo cuti per jenis cuti pada tahun berjalan |
| **Prakondisi** | Pengguna sudah login (include UC-01) |
| **Skenario Normal** | 1. Pengguna memilih menu *Profil & Saldo Cuti*.<br>2. Sistem mengambil data karyawan dan saldo tahun berjalan.<br>3. Sistem menampilkan kuota, terpakai, dalam proses, dan sisa per jenis cuti. |
| **Skenario Alternatif** | 2a. Saldo belum diinisialisasi: sistem menampilkan pesan "Saldo belum tersedia, hubungi HRD".<br>2b. Peran Admin HRD (tanpa saldo): menu tidak ditampilkan. |
| **Pascakondisi** | Pengguna mengetahui sisa cuti terkini |

**Tabel Deskripsi UC-03 Ajukan Cuti**

| Elemen | Deskripsi |
|---|---|
| **Aktor** | Karyawan, Atasan |
| **Deskripsi** | Mengajukan permohonan cuti beserta jenis, rentang tanggal, dan alasan |
| **Prakondisi** | Sudah login. Karyawan memenuhi syarat masa kerja untuk jenis cuti tersebut |
| **Skenario Normal** | 1. Karyawan membuka form pengajuan.<br>2. Sistem menampilkan jenis cuti dan saldo.<br>3. Karyawan mengisi jenis, tanggal mulai/selesai, dan alasan, lalu mengirim.<br>4. Sistem menjalankan UC-04 (validasi tanggal dan saldo).<br>5. Sistem menyimpan pengajuan berstatus *Diajukan*, menambah saldo dalam proses, dan memberi notifikasi ke atasan. |
| **Skenario Alternatif** | 4a. Tanggal tidak valid atau tumpang tindih: pesan galat, kembali ke langkah 3.<br>4b. Saldo tidak cukup: penolakan dengan informasi sisa saldo.<br>4c. Jenis cuti wajib lampiran: UC-05 dijalankan.<br>5a. Personel divisi pada rentang itu di bawah minimum: sistem menampilkan peringatan, dan pengajuan tetap dapat dikirim. |
| **Pascakondisi** | Pengajuan tersimpan berstatus *Diajukan* dan terlihat oleh atasan |

**Tabel Deskripsi UC-04 Validasi Saldo & Tanggal (include dari UC-03)**

| Elemen | Deskripsi |
|---|---|
| **Aktor** | Sistem (dipicu oleh UC-03) |
| **Deskripsi** | Memeriksa kebenaran tanggal, perhitungan hari kerja, dan kecukupan saldo |
| **Prakondisi** | Data form pengajuan telah dikirim |
| **Skenario Normal** | 1. Sistem memeriksa tanggal selesai ≥ tanggal mulai dan belum lewat.<br>2. Sistem menghitung jumlah hari kerja (tanpa akhir pekan dan libur).<br>3. Sistem memeriksa `sisa − dalamProses ≥ jumlahHari` bila jenis cuti memotong saldo.<br>4. Sistem mengembalikan hasil valid. |
| **Skenario Alternatif** | 1a. Tanggal tidak valid: hasil tidak valid dengan pesan.<br>3a. Saldo kurang: hasil tidak valid dengan pesan saldo. |
| **Pascakondisi** | Hasil validasi tersedia bagi UC-03 |

**Tabel Deskripsi UC-05 Unggah Lampiran Surat Dokter (extend dari UC-03)**

| Elemen | Deskripsi |
|---|---|
| **Aktor** | Karyawan |
| **Deskripsi** | Mengunggah bukti (mis. surat dokter) pada pengajuan cuti sakit |
| **Prakondisi** | Jenis cuti yang dipilih mewajibkan lampiran |
| **Skenario Normal** | 1. Karyawan memilih berkas.<br>2. Sistem memeriksa format (PDF/JPG/PNG) dan ukuran.<br>3. Sistem menyimpan lampiran dan mengaitkannya dengan pengajuan. |
| **Skenario Alternatif** | 2a. Format/ukuran tidak sesuai: sistem menolak berkas dan meminta unggah ulang. |
| **Pascakondisi** | Lampiran tersimpan dan terkait pengajuan |

**Tabel Deskripsi UC-06 Lihat Riwayat & Status Pengajuan**

| Elemen | Deskripsi |
|---|---|
| **Aktor** | Karyawan, Atasan |
| **Deskripsi** | Menampilkan daftar pengajuan milik sendiri beserta status dan catatan keputusan |
| **Prakondisi** | Sudah login |
| **Skenario Normal** | 1. Pengguna membuka menu *Riwayat Cuti*.<br>2. Sistem menampilkan daftar pengajuan (terbaru di atas).<br>3. Pengguna memilih satu pengajuan untuk melihat detail dan catatan. |
| **Skenario Alternatif** | 2a. Belum ada pengajuan: sistem menampilkan "Belum ada riwayat". |
| **Pascakondisi** | Pengguna mengetahui status pengajuannya |

**Tabel Deskripsi UC-07 Setujui / Tolak Cuti**

| Elemen | Deskripsi |
|---|---|
| **Aktor** | Atasan (tingkat 1), Admin HRD (tingkat 2) |
| **Deskripsi** | Meninjau pengajuan dan memutuskan menyetujui atau menolak |
| **Prakondisi** | Sudah login. Terdapat pengajuan berstatus menunggu pada tingkat yang sesuai |
| **Skenario Normal** | 1. Pemroses membuka daftar pengajuan menunggu.<br>2. Pemroses memilih pengajuan dan meninjau detailnya.<br>3. Pemroses menekan *Setujui* (catatan opsional).<br>4. Sistem mencatat persetujuan.<br>5. Tingkat 1: status menjadi *Disetujui Atasan* dan diteruskan ke HRD. Tingkat 2: status menjadi *Disetujui*, saldo dikurangi, dan karyawan diberi notifikasi. |
| **Skenario Alternatif** | 3a. Pemroses menekan *Tolak*: catatan wajib diisi. Bila kosong, sistem menolak aksi.<br>4a. Penolakan: status *Ditolak*, saldo dalam proses dilepas, dan karyawan diberi notifikasi.<br>2b. Pemroses ingin melihat kalender divisi: UC-08 dijalankan. |
| **Pascakondisi** | Status pengajuan dan saldo diperbarui, serta keputusan tercatat di jejak audit |

**Tabel Deskripsi UC-08 Lihat Kalender Cuti Divisi (extend dari UC-07)**

| Elemen | Deskripsi |
|---|---|
| **Aktor** | Atasan |
| **Deskripsi** | Menampilkan jadwal cuti anggota divisi dan jumlah personel hadir pada rentang tanggal terkait |
| **Prakondisi** | Pemroses sedang meninjau pengajuan |
| **Skenario Normal** | 1. Atasan memilih *Lihat Kalender*.<br>2. Sistem menghitung personel yang cuti pada rentang tanggal.<br>3. Sistem menampilkan kalender dan indikator kecukupan personel. |
| **Skenario Alternatif** | 2a. Tidak ada anggota lain yang cuti: sistem menampilkan "Tidak ada bentrok". |
| **Pascakondisi** | Atasan memiliki informasi tambahan untuk keputusan |

**Tabel Deskripsi UC-09 Buat Laporan Rekapitulasi Cuti**

| Elemen | Deskripsi |
|---|---|
| **Aktor** | Admin HRD |
| **Deskripsi** | Menyusun rekap dan riwayat cuti berdasarkan periode, divisi, dan status |
| **Prakondisi** | Sudah login sebagai Admin HRD |
| **Skenario Normal** | 1. HRD membuka menu *Laporan*.<br>2. HRD memilih periode, divisi, dan status, lalu menekan *Buat Laporan*.<br>3. Sistem memvalidasi periode dan mengambil data pengajuan.<br>4. Sistem menghitung total per divisi dan menampilkan laporan. |
| **Skenario Alternatif** | 3a. Periode tidak valid: pesan galat.<br>4a. Data kosong: sistem menampilkan "Tidak ada data pada periode ini". |
| **Pascakondisi** | Laporan tampil di layar |

**Tabel Deskripsi UC-10 Ekspor Laporan (PDF/Excel) (extend dari UC-09)**

| Elemen | Deskripsi |
|---|---|
| **Aktor** | Admin HRD |
| **Deskripsi** | Mengunduh laporan dalam format PDF atau Excel |
| **Prakondisi** | Laporan sudah ditampilkan (UC-09) |
| **Skenario Normal** | 1. HRD memilih format ekspor.<br>2. Sistem membuat berkas dan menyediakan unduhan. |
| **Skenario Alternatif** | 2a. Pembuatan berkas gagal: sistem menampilkan pesan dan HRD dapat mengulang. |
| **Pascakondisi** | Berkas laporan terunduh |

**Tabel Deskripsi UC-11 Kelola Data Karyawan & Divisi**

| Elemen | Deskripsi |
|---|---|
| **Aktor** | Admin HRD |
| **Deskripsi** | Menambah, mengubah, dan menonaktifkan data karyawan dan divisi, serta menetapkan atasan |
| **Prakondisi** | Login sebagai Admin HRD |
| **Skenario Normal** | 1. HRD membuka menu *Data Karyawan*.<br>2. HRD memilih tambah/ubah/nonaktifkan.<br>3. HRD mengisi data dan menyimpan.<br>4. Sistem memvalidasi dan menyimpan. |
| **Skenario Alternatif** | 4a. NIK/username duplikat atau data wajib kosong: sistem menolak dan menampilkan pesan. |
| **Pascakondisi** | Data karyawan dan divisi terbarui |

**Tabel Deskripsi UC-12 Kelola Jenis Cuti & Saldo Tahunan**

| Elemen | Deskripsi |
|---|---|
| **Aktor** | Admin HRD |
| **Deskripsi** | Mengatur jenis cuti (kuota, wajib lampiran, memotong saldo) dan menginisialisasi saldo tahunan |
| **Prakondisi** | Login sebagai Admin HRD |
| **Skenario Normal** | 1. HRD membuka menu *Jenis Cuti*.<br>2. HRD menambah/mengubah jenis cuti.<br>3. HRD menjalankan inisialisasi saldo tahun berjalan.<br>4. Sistem menyimpan dan membuat `SaldoCuti` per karyawan. |
| **Skenario Alternatif** | 2a. Kuota cuti tahunan < 12: sistem menolak dan memberi peringatan sesuai batas minimal BR-01.<br>3a. Saldo tahun tersebut sudah ada: sistem meminta konfirmasi. |
| **Pascakondisi** | Konfigurasi cuti dan saldo tahunan tersedia |

## 3.2 Class Diagram

Class Diagram memuat 12 kelas entitas dan 1 enumerasi (`StatusCuti`). Ada juga 4 kelas *controller* (`<<controller>>`) agar nama method pada Sequence Diagram konsisten dengan Class Diagram. Kelas *boundary* (halaman UI) tidak digambar di sini dan muncul pada Sequence Diagram.

```plantuml
@startuml
skinparam backgroundColor white
skinparam dpi 120
skinparam classAttributeIconSize 0
skinparam shadowing false
hide empty members

enum StatusCuti {
  DIAJUKAN
  DISETUJUI_ATASAN
  DISETUJUI
  DITOLAK
}

abstract class User {
  -idUser : int
  -username : String
  -passwordHash : String
  -role : String
  -statusAktif : boolean
  -percobaanGagal : int
  {static} +cariByUsername(username : String) : User
  +verifikasiPassword(password : String) : boolean
  +tambahPercobaanGagal() : void
  +resetPercobaanGagal() : void
  +kunciAkun() : void
  +getRole() : String
}

class Karyawan {
  -nik : String
  -nama : String
  -email : String
  -tanggalMasuk : Date
  +getProfil() : Karyawan
  +getSaldoTahunBerjalan(tahun : int) : List<SaldoCuti>
  +getDivisi() : Divisi
}

class Atasan {
  -jabatan : String
  +getJabatan() : String
}

class AdminHRD {
  -namaAdmin : String
  +getNamaAdmin() : String
}

class Divisi {
  -idDivisi : int
  -namaDivisi : String
  -minPersonelHadir : int
  +getAnggotaAktif() : List<Karyawan>
  +hitungPersonelCuti(tglMulai : Date, tglSelesai : Date) : int
  +cekKetersediaanPersonel(tglMulai : Date, tglSelesai : Date) : boolean
}

class JenisCuti {
  -idJenis : int
  -namaJenis : String
  -kuotaHari : int
  -wajibLampiran : boolean
  -memotongSaldo : boolean
  {static} +getDaftarAktif() : List<JenisCuti>
  +isWajibLampiran() : boolean
  +isMemotongSaldo() : boolean
}

class SaldoCuti {
  -idSaldo : int
  -tahun : int
  -kuotaAwal : int
  -terpakai : int
  -dalamProses : int
  +hitungSisa() : int
  +cekCukup(jumlahHari : int) : boolean
  +tambahDalamProses(jumlahHari : int) : void
  +lepasDalamProses(jumlahHari : int) : void
  +kurangiSaldo(jumlahHari : int) : void
}

class HariLibur {
  -tanggal : Date
  -keterangan : String
  {static} +isLibur(tanggal : Date) : boolean
}

class PengajuanCuti {
  -idPengajuan : int
  -tanggalMulai : Date
  -tanggalSelesai : Date
  -jumlahHari : int
  -alasan : String
  -status : StatusCuti
  -tanggalPengajuan : DateTime
  {static} +cariById(idPengajuan : int) : PengajuanCuti
  {static} +cariMenungguPersetujuan(level : int, idDivisi : int) : List<PengajuanCuti>
  {static} +cariByPeriode(awal : Date, akhir : Date, idDivisi : int, status : StatusCuti) : List<PengajuanCuti>
  +validasiTanggal() : boolean
  +hitungJumlahHari() : int
  +simpan() : boolean
  +ubahStatus(statusBaru : StatusCuti) : void
}

class LampiranDokumen {
  -idLampiran : int
  -namaFile : String
  -tipeFile : String
  -ukuranKB : int
  -pathFile : String
  +validasiFormat() : boolean
  +simpan() : boolean
}

class PersetujuanCuti {
  -idPersetujuan : int
  -levelPersetujuan : int
  -keputusan : String
  -catatan : String
  -tanggalKeputusan : DateTime
  +setujui(catatan : String) : void
  +tolak(catatan : String) : void
  +simpan() : boolean
}

class LaporanCuti {
  -idLaporan : int
  -periodeAwal : Date
  -periodeAkhir : Date
  -idDivisi : int
  -status : StatusCuti
  -tanggalDibuat : DateTime
  +validasiPeriode() : boolean
  +generate() : List<PengajuanCuti>
  +hitungTotalPerDivisi(idDivisi : int) : int
  +eksporPDF() : File
  +eksporExcel() : File
  +simpan() : boolean
}

class AuthController <<controller>> {
  +login(username : String, password : String) : Session
  +tampilkanSaldo(idUser : int, tahun : int) : List<SaldoCuti>
}
class PengajuanController <<controller>> {
  +tampilFormPengajuan(idKaryawan : int) : void
  +ajukanCuti(idKaryawan : int, idJenis : int, tglMulai : Date, tglSelesai : Date, alasan : String, lampiran : File) : boolean
}
class PersetujuanController <<controller>> {
  +tampilDaftarMenunggu(idPemroses : int, level : int) : List<PengajuanCuti>
  +tampilKetersediaan(idPengajuan : int) : int
  +prosesKeputusan(idPengajuan : int, keputusan : String, catatan : String) : boolean
}
class LaporanController <<controller>> {
  +buatLaporan(awal : Date, akhir : Date, idDivisi : int, status : StatusCuti) : LaporanCuti
  +ekspor(idLaporan : int, format : String) : File
}

User <|-- Karyawan
User <|-- AdminHRD
Karyawan <|-- Atasan

Divisi "1" o-- "1..*" Karyawan : memiliki
Atasan "1" -- "1" Divisi : memimpin
Karyawan "1" *-- "0..*" SaldoCuti : memiliki
JenisCuti "1" -- "0..*" SaldoCuti : dasar kuota
Karyawan "1" -- "0..*" PengajuanCuti : mengajukan
JenisCuti "1" -- "0..*" PengajuanCuti : berjenis
PengajuanCuti "1" *-- "0..1" LampiranDokumen : dilengkapi
PengajuanCuti "1" *-- "1..2" PersetujuanCuti : ditinjau
User "1" -- "0..*" PersetujuanCuti : memutuskan
AdminHRD "1" -- "0..*" LaporanCuti : membuat
LaporanCuti ..> PengajuanCuti : merekap
PengajuanCuti ..> StatusCuti
PengajuanCuti ..> HariLibur : hitung hari kerja

AuthController ..> User
AuthController ..> Karyawan
AuthController ..> SaldoCuti
PengajuanController ..> PengajuanCuti
PengajuanController ..> JenisCuti
PengajuanController ..> SaldoCuti
PengajuanController ..> LampiranDokumen
PengajuanController ..> Divisi
PersetujuanController ..> PengajuanCuti
PersetujuanController ..> PersetujuanCuti
PersetujuanController ..> SaldoCuti
PersetujuanController ..> Divisi
LaporanController ..> LaporanCuti
LaporanController ..> PengajuanCuti
LaporanController ..> Divisi
@enduml
```

*Gambar 3.2 Class Diagram Sistem Informasi Pengajuan Cuti Karyawan*

### 3.2.1 Penjelasan Class

**Tabel 3.1 Penjelasan Class**

| Class | Penjelasan |
|---|---|
| `User` (abstrak) | Akun dasar: kredensial, peran, status aktif, dan penghitung gagal login. Berisi logika verifikasi dan penguncian (FR-01). |
| `Karyawan` | Turunan `User` dengan data kepegawaian. Menyediakan profil, divisi, dan saldo tahun berjalan. |
| `Atasan` | Turunan `Karyawan` (generalisasi) yang memimpin satu divisi dan memberi persetujuan tingkat 1. |
| `AdminHRD` | Turunan `User` untuk persetujuan final, pengelolaan master data, dan laporan. |
| `Divisi` | Unit organisasi. Menghitung personel yang cuti dan memeriksa kecukupan personel minimum. |
| `JenisCuti` | Master jenis cuti (tahunan, sakit, khusus, dll.), lengkap dengan aturan wajib lampiran dan pemotongan saldo. |
| `SaldoCuti` | Saldo per karyawan, per jenis cuti, per tahun. Menyimpan kuota, terpakai, dan dalam proses sehingga mencegah pengajuan ganda. |
| `HariLibur` | Daftar hari libur nasional dan cuti bersama yang menjadi dasar perhitungan hari kerja. |
| `PengajuanCuti` | Entitas inti transaksi dengan status berbasis enumerasi `StatusCuti`. |
| `LampiranDokumen` | Berkas bukti yang menjadi bagian dari pengajuan. |
| `PersetujuanCuti` | Catatan keputusan per tingkat (1 = Atasan, 2 = HRD) beserta catatan. |
| `LaporanCuti` | Parameter dan hasil rekapitulasi, termasuk ekspor PDF/Excel. |
| Controller | `AuthController`, `PengajuanController`, `PersetujuanController`, dan `LaporanController` mengoordinasikan alur dari *boundary* ke entitas (pola MVC). |

### 3.2.2 Penjelasan Relasi

- **Generalization:** `User` ← `Karyawan` ← `Atasan`, dan `User` ← `AdminHRD`.
- **Aggregation:** `Divisi` memiliki `Karyawan` (1..*). Karyawan tetap ada bila divisi dipindah.
- **Composition:** `Karyawan` memiliki `SaldoCuti` (0..*). `PengajuanCuti` memiliki `LampiranDokumen` (0..1) dan `PersetujuanCuti` (1..2); persetujuan hanya satu tingkat bila pengajuan berasal dari Atasan. Objek bagian tidak berdiri sendiri tanpa induknya.
- **Association:** `Atasan` memimpin 1 `Divisi`. `Karyawan` mengajukan 0..* `PengajuanCuti`. `JenisCuti` berelasi dengan 0..* `SaldoCuti` dan 0..* `PengajuanCuti`. `User` memutuskan 0..* `PersetujuanCuti`. `AdminHRD` membuat 0..* `LaporanCuti`.
- **Dependency:** `LaporanCuti` merekap `PengajuanCuti`, `PengajuanCuti` memakai `HariLibur` dan `StatusCuti`, dan *controller* bergantung pada entitas yang dipakainya.

## 3.3 Activity Diagram

Setiap anggota membuat satu Activity Diagram untuk fitur yang menjadi tanggung jawab implementasinya. Semua diagram memakai Swimlane, Initial Node, Activity, Decision & Merge, dan Final Node.

### 3.3.1 Activity Diagram Login & Cek Saldo Cuti — Adrian Rangga Pandita (60225131)

```plantuml
@startuml
skinparam backgroundColor white
skinparam dpi 120
title Activity Diagram - Login dan Cek Saldo Cuti (FR-01)
|Pengguna|
start
:Membuka halaman Login;
repeat
  |Pengguna|
  :Mengisi username dan password;
  :Menekan tombol Login;
  |Sistem|
  :Memeriksa kelengkapan input;
  :Mencari akun berdasarkan username;
  if (Akun ditemukan, aktif,\ndan password benar?) then (ya)
    :Mereset percobaan gagal;
    :Membuat sesi pengguna;
  else (tidak)
    :Menambah hitungan percobaan gagal;
    if (Percobaan gagal >= 5?) then (ya)
      :Mengunci akun;
      :Menampilkan pesan akun terkunci;
    else (tidak)
      :Menampilkan pesan login gagal;
    endif
  endif
repeat while (Login gagal dan akun belum terkunci?) is (ya) not (tidak)
if (Sesi berhasil dibuat?) then (ya)
  |Sistem|
  :Menentukan peran pengguna;
  :Menampilkan dashboard sesuai peran;
  |Pengguna|
  :Memilih menu Profil dan Saldo Cuti;
  |Sistem|
  :Mengambil data profil dan saldo tahun berjalan;
  :Menghitung sisa cuti tiap jenis cuti;
  :Menampilkan profil dan saldo cuti;
  |Pengguna|
  :Melihat sisa saldo cuti;
else (tidak)
  |Pengguna|
  :Menghubungi Admin HRD untuk membuka kunci akun;
endif
stop
@enduml
```

*Gambar 3.3 Activity Diagram Login dan Cek Saldo Cuti (FR-01)*

#### Penjelasan alur

1. Pengguna membuka halaman login, mengisi kredensial, dan menekan *Login*.
2. Sistem memeriksa kelengkapan input dan kredensial. Bila akun ditemukan, aktif, dan password benar, percobaan gagal direset dan sesi dibuat.
3. Bila salah, sistem menambah hitungan gagal. Jika sudah mencapai 5, akun dikunci. Jika belum, pesan gagal ditampilkan dan pengguna mengulang (decision/merge pada *loop*).
4. Setelah sesi dibuat, sistem menentukan peran dan menampilkan dashboard yang sesuai.
5. Pengguna memilih *Profil & Saldo Cuti*. Sistem mengambil saldo tahun berjalan, menghitung sisa (`kuotaAwal − terpakai − dalamProses`), dan menampilkannya.
6. Bila akun terkunci, pengguna diarahkan menghubungi Admin HRD, lalu proses berakhir.

### 3.3.2 Activity Diagram Pengajuan Cuti Karyawan — Ridho Alfathih (60225125)

```plantuml
@startuml
skinparam backgroundColor white
skinparam dpi 120
title Activity Diagram - Pengajuan Cuti Karyawan (FR-02)
|Karyawan|
start
:Membuka menu Ajukan Cuti;
|Sistem|
:Menampilkan form pengajuan,\njenis cuti, dan saldo cuti;
repeat
  |Karyawan|
  :Mengisi jenis cuti, tanggal mulai,\ntanggal selesai, dan alasan;
  :Mengirim pengajuan;
  |Sistem|
  :Memvalidasi tanggal dan\nmenghitung jumlah hari kerja;
  if (Tanggal valid?) then (ya)
    if (Jenis cuti wajib lampiran?) then (ya)
      |Karyawan|
      :Mengunggah surat dokter;
      |Sistem|
      :Memvalidasi format dan ukuran lampiran;
    endif
    :Memeriksa kecukupan saldo cuti;
    if (Lampiran sah dan saldo cukup?) then (ya)
      :Memeriksa ketersediaan personel divisi;
      :Menyimpan pengajuan berstatus Diajukan;
      :Menambah saldo dalam proses;
    else (tidak)
      :Menampilkan pesan lampiran/saldo tidak sesuai;
    endif
  else (tidak)
    :Menampilkan pesan tanggal tidak valid;
  endif
repeat while (Pengajuan belum tersimpan?) is (ya) not (tidak)
|Sistem|
:Mengirim notifikasi ke atasan;
:Menampilkan konfirmasi pengajuan;
|Karyawan|
:Menerima konfirmasi dan nomor pengajuan;
stop
@enduml
```

*Gambar 3.4 Activity Diagram Pengajuan Cuti Karyawan (FR-02)*

#### Penjelasan alur

1. Karyawan membuka menu *Ajukan Cuti*. Sistem menampilkan form beserta daftar jenis cuti dan saldo.
2. Karyawan mengisi data dan mengirim. Sistem memvalidasi tanggal (urutan, tidak lewat, tidak tumpang tindih) dan menghitung hari kerja tanpa akhir pekan dan hari libur.
3. Jika tanggal valid dan jenis cuti wajib lampiran, karyawan mengunggah berkas yang divalidasi format dan ukurannya.
4. Sistem memeriksa saldo (`sisa − dalamProses ≥ jumlahHari`). Jika lampiran sah dan saldo cukup, sistem memeriksa ketersediaan personel divisi sebagai peringatan, menyimpan pengajuan berstatus *Diajukan*, dan menambah saldo dalam proses.
5. Jika ada yang tidak valid, pesan galat ditampilkan dan karyawan memperbaiki isian (*merge* kembali ke pengisian form).
6. Setelah tersimpan, sistem mengirim notifikasi ke atasan dan konfirmasi ke karyawan.

### 3.3.3 Activity Diagram Persetujuan/Penolakan Cuti — Muhammad Riza Raditya (60225132)

```plantuml
@startuml
skinparam backgroundColor white
skinparam dpi 120
title Activity Diagram - Persetujuan/Penolakan Cuti (FR-03)
|Atasan|
start
:Membuka daftar pengajuan menunggu;
|Sistem|
:Menampilkan daftar pengajuan\nyang menunggu tingkat 1;
|Atasan|
:Memilih pengajuan dan meninjau detail;
:Melihat ketersediaan personel divisi;
if (Atasan menyetujui?) then (ya)
  |Sistem|
  :Mencatat persetujuan tingkat 1;
  :Mengubah status menjadi Disetujui Atasan;
  :Mengirim notifikasi ke Admin HRD;
  |Admin HRD|
  :Membuka dan meninjau pengajuan tingkat 2;
  if (HRD menyetujui?) then (ya)
    |Sistem|
    :Mencatat persetujuan tingkat 2;
    :Mengubah status menjadi Disetujui;
    :Mengurangi saldo cuti (terpakai);
  else (tidak)
    |Admin HRD|
    :Mengisi catatan penolakan;
    |Sistem|
    :Mencatat penolakan;
    :Mengubah status menjadi Ditolak;
    :Melepas saldo dalam proses;
  endif
else (tidak)
  |Atasan|
  :Mengisi catatan penolakan;
  |Sistem|
  :Mencatat penolakan;
  :Mengubah status menjadi Ditolak;
  :Melepas saldo dalam proses;
endif
|Sistem|
:Mengirim notifikasi keputusan ke Karyawan;
|Karyawan|
:Menerima notifikasi dan melihat\nstatus serta catatan keputusan;
stop
@enduml
```

*Gambar 3.5 Activity Diagram Persetujuan/Penolakan Cuti (FR-03)*

#### Penjelasan alur

1. Atasan membuka daftar pengajuan yang menunggu. Sistem menampilkan pengajuan anggota divisinya.
2. Atasan memilih pengajuan, meninjau detail, dan melihat ketersediaan personel divisi.
3. Jika Atasan menyetujui, sistem mencatat persetujuan tingkat 1, mengubah status menjadi *Disetujui Atasan*, dan memberi notifikasi ke HRD.
4. HRD meninjau pada tingkat 2. Jika menyetujui, status menjadi *Disetujui* dan saldo dikurangi.
5. Jika HRD menolak, HRD wajib mengisi catatan. Status menjadi *Ditolak* dan saldo dalam proses dilepas.
6. Jika Atasan menolak pada tingkat 1, alurnya sama: catatan wajib, status *Ditolak*, saldo dilepas.
7. Semua cabang bertemu (*merge*) pada notifikasi keputusan ke karyawan.
8. Pengajuan milik Atasan sendiri melewati tingkat 1 dan langsung diproses HRD (BR-05).

### 3.3.4 Activity Diagram Pembuatan Laporan Rekapitulasi Cuti — Mahesa Gilang Purnama (60225151)

```plantuml
@startuml
skinparam backgroundColor white
skinparam dpi 120
title Activity Diagram - Pembuatan Laporan Rekapitulasi Cuti (FR-04)
|Admin HRD|
start
:Membuka menu Laporan Cuti;
repeat
  |Admin HRD|
  :Memilih periode, divisi, dan status;
  :Menekan tombol Buat Laporan;
  |Sistem|
  :Memvalidasi periode laporan;
  if (Periode valid?) then (ya)
    :Mengambil data pengajuan sesuai filter;
    if (Data tersedia?) then (ya)
      :Menghitung total per divisi dan status;
      :Menampilkan laporan rekapitulasi;
    else (tidak)
      :Menampilkan pesan data kosong;
    endif
  else (tidak)
    :Menampilkan pesan periode tidak valid;
  endif
repeat while (Laporan belum tampil?) is (ya) not (tidak)
|Admin HRD|
:Meninjau laporan;
if (Ingin mengekspor laporan?) then (ya)
  :Memilih format PDF atau Excel;
  |Sistem|
  :Membuat berkas laporan;
  :Menyediakan tautan unduhan;
  |Admin HRD|
  :Mengunduh berkas laporan;
else (tidak)
  :Menutup halaman laporan;
endif
stop
@enduml
```

*Gambar 3.6 Activity Diagram Pembuatan Laporan Rekapitulasi Cuti (FR-04)*

#### Penjelasan alur

1. Admin HRD membuka menu *Laporan Cuti*, memilih filter (periode, divisi, status), dan menekan *Buat Laporan*.
2. Sistem memvalidasi periode (tanggal awal ≤ akhir, rentang wajar). Jika tidak valid, pesan ditampilkan dan HRD mengulang pemilihan.
3. Jika valid, sistem mengambil data pengajuan. Jika kosong, sistem menampilkan pesan dan HRD dapat mengganti filter. Jika ada, sistem menghitung total per divisi dan status, lalu menampilkan rekap.
4. HRD meninjau laporan. Jika ingin mengekspor, HRD memilih PDF atau Excel, sistem membuat berkas, dan HRD mengunduhnya.
5. Bila tidak ekspor, HRD menutup halaman dan proses selesai.

## 3.4 Sequence Diagram

Semua diagram memakai pola MVC: **Actor → Boundary (halaman) → Controller → Entity → Database**. Nama pesan ke *controller* dan entitas sama dengan method pada Class Diagram (subbab 3.2). Pesan dari aktor ke *boundary* berupa peristiwa UI. Combined Fragment yang dipakai adalah `alt`, `opt`, dan `loop`.

### 3.4.1 Sequence Diagram Login & Cek Saldo Cuti — Adrian Rangga Pandita (60225131)

```plantuml
@startuml
skinparam backgroundColor white
skinparam dpi 120
title Sequence Diagram - Login dan Cek Saldo Cuti (FR-01)
autonumber
actor "Pengguna" as P
boundary "HalamanLogin" as UI
boundary "HalamanDashboard" as DASH
control "AuthController" as C
entity "User" as U
entity "Karyawan" as K
entity "SaldoCuti" as S
database "Database" as DB

P -> UI : isiKredensial() & klik Login
UI -> C : login(username, password)
activate C
C -> U ++ : cariByUsername(username)
U -> DB ++ : SELECT user WHERE username
DB --> U -- : dataUser
U --> C -- : User / null

alt User ditemukan dan statusAktif = true
  C -> U ++ : verifikasiPassword(password)
  U --> C -- : hasil
  alt password benar
    C -> U ++ : resetPercobaanGagal()
    U -> DB ++ : UPDATE percobaanGagal = 0
    DB --> U -- : ok
    U --> C -- : ok
    C --> UI : Session + role
    UI -> DASH : tampilkanDashboard(role)
  else password salah
    C -> U ++ : tambahPercobaanGagal()
    U -> DB ++ : UPDATE percobaanGagal + 1
    DB --> U -- : ok
    U --> C -- : jumlahGagal
    opt jumlahGagal >= 5
      C -> U ++ : kunciAkun()
      U -> DB ++ : UPDATE statusAktif = false
      DB --> U -- : ok
      U --> C -- : ok
    end
    C --> UI : pesan login gagal / akun terkunci
  end
else User tidak ditemukan atau nonaktif
  C --> UI : pesan login gagal
end
deactivate C

== Cek Saldo Cuti ==
opt Pengguna berperan Karyawan / Atasan
  P -> DASH : pilih menu Profil & Saldo Cuti
  DASH -> C : tampilkanSaldo(idUser, tahun)
  activate C
  C -> K ++ : getSaldoTahunBerjalan(tahun)
  K -> DB ++ : SELECT saldo WHERE idKaryawan, tahun
  DB --> K -- : daftarSaldo
  K --> C -- : List<SaldoCuti>
  loop untuk setiap SaldoCuti
    C -> S ++ : hitungSisa()
    S --> C -- : sisa
  end
  C --> DASH : daftar saldo dan sisa
  deactivate C
  DASH --> P : tampilkan profil dan saldo cuti
end
@enduml
```

*Gambar 3.7 Sequence Diagram Login dan Cek Saldo Cuti (FR-01)*

#### Penjelasan interaksi

1. Pengguna mengisi kredensial pada `HalamanLogin`, yang meneruskan `login(username, password)` ke `AuthController`.
2. *Controller* meminta entitas `User` mencari akun (`cariByUsername`) melalui database.
3. Fragmen **alt** pertama memisahkan akun ditemukan/aktif dari akun tidak ditemukan/nonaktif.
4. Pada akun valid, `verifikasiPassword` dijalankan. Fragmen **alt** kedua memisahkan password benar dari salah.
5. Jika benar, percobaan gagal direset dan sesi dibuat, lalu `HalamanDashboard` tampil sesuai peran.
6. Jika salah, `tambahPercobaanGagal()` dipanggil. Fragmen **opt** mengunci akun bila jumlah gagal ≥ 5.
7. Pada bagian *Cek Saldo*, fragmen **opt** memastikan hanya Karyawan/Atasan yang memiliki menu saldo. *Controller* mengambil saldo melalui `Karyawan.getSaldoTahunBerjalan`, lalu fragmen **loop** memanggil `hitungSisa()` untuk setiap `SaldoCuti`. Hasilnya ditampilkan ke pengguna.

### 3.4.2 Sequence Diagram Pengajuan Cuti Karyawan — Ridho Alfathih (60225125)

```plantuml
@startuml
skinparam backgroundColor white
skinparam dpi 120
title Sequence Diagram - Pengajuan Cuti Karyawan (FR-02)
autonumber
actor "Karyawan" as KRY
boundary "HalamanPengajuanCuti" as UI
control "PengajuanController" as C
entity "JenisCuti" as J
entity "PengajuanCuti" as PC
entity "LampiranDokumen" as L
entity "SaldoCuti" as S
entity "Divisi" as D
database "Database" as DB

KRY -> UI : buka form pengajuan
UI -> C : tampilFormPengajuan(idKaryawan)
activate C
C -> J ++ : getDaftarAktif()
J -> DB ++ : SELECT jenis_cuti aktif
DB --> J -- : daftarJenis
J --> C -- : List<JenisCuti>
C --> UI : form, jenis cuti, dan saldo
deactivate C

KRY -> UI : isi jenis, tanggal, alasan, (lampiran) lalu Kirim
UI -> C : ajukanCuti(idKaryawan, idJenis, tglMulai, tglSelesai, alasan, lampiran)
activate C
C -> PC ++ : validasiTanggal()
PC --> C -- : tanggalValid

alt tanggal tidak valid
  C --> UI : pesan tanggal tidak valid
else tanggal valid
  C -> PC ++ : hitungJumlahHari()
  PC --> C -- : jumlahHari
  C -> J ++ : isWajibLampiran()
  J --> C -- : wajibLampiran
  opt wajibLampiran = true
    C -> L ++ : validasiFormat()
    L --> C -- : lampiranValid
  end
  alt wajib lampiran dan lampiran tidak valid
    C --> UI : pesan lampiran wajib / tidak sesuai
  else lampiran memenuhi syarat
    C -> J ++ : isMemotongSaldo()
    J --> C -- : memotongSaldo
    opt memotongSaldo = true
      C -> S ++ : cekCukup(jumlahHari)
      S --> C -- : saldoCukup
    end
    alt memotong saldo dan saldo tidak cukup
      C --> UI : pesan saldo tidak mencukupi
    else saldo cukup atau tidak dipotong
      C -> D ++ : cekKetersediaanPersonel(tglMulai, tglSelesai)
      D --> C -- : personelCukup
      C -> PC ++ : simpan()
      PC -> DB ++ : INSERT pengajuan (status DIAJUKAN)
      DB --> PC -- : idPengajuan
      PC --> C -- : berhasil
      opt lampiran disertakan
        C -> L ++ : simpan()
        L -> DB ++ : INSERT lampiran
        DB --> L -- : ok
        L --> C -- : ok
      end
      opt memotongSaldo = true
        C -> S ++ : tambahDalamProses(jumlahHari)
        S -> DB ++ : UPDATE saldo dalamProses
        DB --> S -- : ok
        S --> C -- : ok
      end
      C --> UI : konfirmasi sukses (+ peringatan jika personelCukup = false)
    end
  end
end
deactivate C
UI --> KRY : tampilkan hasil
@enduml
```

*Gambar 3.8 Sequence Diagram Pengajuan Cuti Karyawan (FR-02)*

#### Penjelasan interaksi

1. Karyawan membuka form. `PengajuanController.tampilFormPengajuan` mengambil daftar jenis cuti dari `JenisCuti.getDaftarAktif()`.
2. Setelah mengisi data, `ajukanCuti(...)` dipanggil. *Controller* menjalankan `validasiTanggal()` pada `PengajuanCuti`.
3. Fragmen **alt** terluar menolak tanggal tidak valid. Jika valid, jumlah hari kerja dihitung dengan `hitungJumlahHari()`.
4. Fragmen **opt** memeriksa lampiran hanya bila `isWajibLampiran()` bernilai benar. Fragmen **alt** berikutnya menolak bila lampiran wajib namun tidak sah.
5. Fragmen **opt** memeriksa `SaldoCuti.cekCukup(jumlahHari)` hanya untuk jenis cuti yang memotong saldo. Fragmen **alt** berikutnya menolak bila saldo kurang.
6. Jika semua lolos, `Divisi.cekKetersediaanPersonel` dipanggil sebagai peringatan, bukan penghalang. Lalu `PengajuanCuti.simpan()` menyimpan data berstatus *Diajukan*.
7. Fragmen **opt** menyimpan lampiran (`LampiranDokumen.simpan()`) bila ada dan menambah saldo dalam proses (`SaldoCuti.tambahDalamProses`) bila jenis cuti memotong saldo.
8. *Boundary* menampilkan hasil ke karyawan.

### 3.4.3 Sequence Diagram Persetujuan/Penolakan Cuti — Muhammad Riza Raditya (60225132)

```plantuml
@startuml
skinparam backgroundColor white
skinparam dpi 120
title Sequence Diagram - Persetujuan/Penolakan Cuti (FR-03)
autonumber
actor "Pemroses (Atasan / Admin HRD)" as P
boundary "HalamanPersetujuan" as UI
control "PersetujuanController" as C
entity "PengajuanCuti" as PC
entity "PersetujuanCuti" as PS
entity "SaldoCuti" as S
entity "Divisi" as D
database "Database" as DB

P -> UI : buka daftar pengajuan menunggu
UI -> C : tampilDaftarMenunggu(idPemroses, level)
activate C
C -> PC ++ : cariMenungguPersetujuan(level, idDivisi)
PC -> DB ++ : SELECT pengajuan sesuai level & divisi
DB --> PC -- : daftarPengajuan
PC --> C -- : List<PengajuanCuti>
C --> UI : daftar pengajuan
deactivate C

P -> UI : pilih pengajuan
opt Pemroses ingin melihat ketersediaan divisi
  UI -> C : tampilKetersediaan(idPengajuan)
  activate C
  C -> D ++ : hitungPersonelCuti(tglMulai, tglSelesai)
  D --> C -- : jumlahPersonelCuti
  C --> UI : informasi ketersediaan
  deactivate C
end

P -> UI : klik Setujui / Tolak (+ catatan)
UI -> C : prosesKeputusan(idPengajuan, keputusan, catatan)
activate C
C -> PC ++ : cariById(idPengajuan)
PC --> C -- : PengajuanCuti

alt keputusan = Tolak
  alt catatan kosong
    C --> UI : pesan catatan penolakan wajib diisi
  else catatan terisi
    C -> PS ++ : tolak(catatan)
    PS --> C -- : ok
    C -> PS ++ : simpan()
    PS -> DB ++ : INSERT persetujuan (DITOLAK)
    DB --> PS -- : ok
    PS --> C -- : berhasil
    C -> PC ++ : ubahStatus(DITOLAK)
    PC -> DB ++ : UPDATE status
    DB --> PC -- : ok
    PC --> C -- : ok
    C -> S ++ : lepasDalamProses(jumlahHari)
    S -> DB ++ : UPDATE saldo dalamProses
    DB --> S -- : ok
    S --> C -- : ok
    C --> UI : keputusan tersimpan + notifikasi ke karyawan
  end
else keputusan = Setuju
  C -> PS ++ : setujui(catatan)
  PS --> C -- : ok
  C -> PS ++ : simpan()
  PS -> DB ++ : INSERT persetujuan (DISETUJUI)
  DB --> PS -- : ok
  PS --> C -- : berhasil
  alt level = 1 (Atasan)
    C -> PC ++ : ubahStatus(DISETUJUI_ATASAN)
    PC -> DB ++ : UPDATE status
    DB --> PC -- : ok
    PC --> C -- : ok
    C --> UI : diteruskan ke HRD + notifikasi
  else level = 2 (Admin HRD)
    C -> PC ++ : ubahStatus(DISETUJUI)
    PC -> DB ++ : UPDATE status
    DB --> PC -- : ok
    PC --> C -- : ok
    C -> S ++ : kurangiSaldo(jumlahHari)
    S -> DB ++ : UPDATE terpakai, dalamProses
    DB --> S -- : ok
    S --> C -- : ok
    C --> UI : persetujuan final + notifikasi ke karyawan
  end
end
deactivate C
UI --> P : tampilkan hasil keputusan
@enduml
```

*Gambar 3.9 Sequence Diagram Persetujuan/Penolakan Cuti (FR-03)*

#### Penjelasan interaksi

1. Pemroses (Atasan atau HRD) membuka daftar. `tampilDaftarMenunggu(idPemroses, level)` memanggil `PengajuanCuti.cariMenungguPersetujuan` sesuai tingkat dan divisi.
2. Fragmen **opt** menampilkan ketersediaan divisi melalui `Divisi.hitungPersonelCuti` bila pemroses memintanya (UC-08).
3. Saat memutuskan, `prosesKeputusan(...)` mengambil pengajuan dengan `cariById`, lalu fragmen **alt** utama membedakan *Tolak* dan *Setuju*.
4. Pada **Tolak**, fragmen **alt** bersarang memeriksa catatan. Jika terisi, sistem memanggil `PersetujuanCuti.tolak` dan `simpan`, `PengajuanCuti.ubahStatus(DITOLAK)`, dan `SaldoCuti.lepasDalamProses`.
5. Pada **Setuju**, `PersetujuanCuti.setujui` dan `simpan` dipanggil. Fragmen **alt** bersarang memisahkan tingkat 1 dan tingkat 2.
6. Tingkat 1 mengubah status menjadi *Disetujui Atasan* dan meneruskan ke HRD. Tingkat 2 mengubah status menjadi *Disetujui* dan memanggil `SaldoCuti.kurangiSaldo`.
7. Notifikasi dikirim ke pihak berikutnya (HRD) atau karyawan sesuai hasil.

### 3.4.4 Sequence Diagram Pembuatan Laporan Rekapitulasi Cuti — Mahesa Gilang Purnama (60225151)

```plantuml
@startuml
skinparam backgroundColor white
skinparam dpi 120
title Sequence Diagram - Pembuatan Laporan Rekapitulasi Cuti (FR-04)
autonumber
actor "Admin HRD" as HRD
boundary "HalamanLaporanCuti" as UI
control "LaporanController" as C
entity "LaporanCuti" as L
entity "PengajuanCuti" as PC
entity "Divisi" as D
database "Database" as DB

HRD -> UI : buka menu Laporan Cuti
HRD -> UI : pilih periode, divisi, status lalu klik Buat Laporan
UI -> C : buatLaporan(awal, akhir, idDivisi, status)
activate C
C -> L ++ : validasiPeriode()
L --> C -- : periodeValid

alt periode tidak valid
  C --> UI : pesan periode tidak valid
else periode valid
  C -> L ++ : generate()
  L -> PC ++ : cariByPeriode(awal, akhir, idDivisi, status)
  PC -> DB ++ : SELECT pengajuan sesuai filter
  DB --> PC -- : dataPengajuan
  PC --> L -- : List<PengajuanCuti>
  L --> C -- : List<PengajuanCuti>

  alt data kosong
    C --> UI : pesan tidak ada data pada periode ini
  else data tersedia
    loop untuk setiap divisi terpilih
      C -> D ++ : getAnggotaAktif()
      D --> C -- : List<Karyawan>
      C -> L ++ : hitungTotalPerDivisi(idDivisi)
      L --> C -- : totalCuti
    end
    C -> L ++ : simpan()
    L -> DB ++ : INSERT laporan
    DB --> L -- : idLaporan
    L --> C -- : berhasil
    C --> UI : data rekapitulasi
    UI --> HRD : tampilkan laporan

    opt HRD memilih ekspor
      HRD -> UI : pilih format (PDF / Excel) lalu klik Ekspor
      UI -> C : ekspor(idLaporan, format)
      alt format = PDF
        C -> L ++ : eksporPDF()
        L --> C -- : File PDF
      else format = Excel
        C -> L ++ : eksporExcel()
        L --> C -- : File Excel
      end
      C --> UI : tautan unduhan
      UI --> HRD : unduh berkas laporan
    end
  end
end
deactivate C
@enduml
```

*Gambar 3.10 Sequence Diagram Pembuatan Laporan Rekapitulasi Cuti (FR-04)*

#### Penjelasan interaksi

1. Admin HRD memilih filter dan menekan *Buat Laporan*. `HalamanLaporanCuti` memanggil `LaporanController.buatLaporan(...)`.
2. *Controller* memanggil `LaporanCuti.validasiPeriode()`. Fragmen **alt** pertama menolak periode tidak valid.
3. Jika valid, `LaporanCuti.generate()` mengambil data lewat `PengajuanCuti.cariByPeriode(...)` dari database.
4. Fragmen **alt** kedua menangani data kosong (pesan informatif) dan data tersedia.
5. Untuk data tersedia, fragmen **loop** menghitung total tiap divisi terpilih. Entitas `Divisi` menyediakan anggota aktif dan `LaporanCuti.hitungTotalPerDivisi` menghitung total. Laporan disimpan dengan `LaporanCuti.simpan()` dan ditampilkan.
6. Fragmen **opt** menangani ekspor. Fragmen **alt** di dalamnya memilih `eksporPDF()` atau `eksporExcel()`, lalu tautan unduhan diberikan ke HRD.

## 3.5 Ringkasan Konsistensi Antar-Bagian

**Tabel 3.2 Keselarasan FR, Use Case, Activity, dan Sequence Diagram**

| Anggota | FR | Use Case | Activity | Sequence | Controller & entitas utama |
|---|---|---|---|---|---|
| Adrian | FR-01 | UC-01, UC-02 | 3.3.1 | 3.4.1 | `AuthController`, `User`, `Karyawan`, `SaldoCuti` |
| Ridho | FR-02 | UC-03, UC-04, UC-05 | 3.3.2 | 3.4.2 | `PengajuanController`, `PengajuanCuti`, `JenisCuti`, `LampiranDokumen`, `SaldoCuti` |
| Riza | FR-03 | UC-07, UC-08 | 3.3.3 | 3.4.3 | `PersetujuanController`, `PersetujuanCuti`, `PengajuanCuti`, `SaldoCuti`, `Divisi` |
| Mahesa | FR-04 | UC-09, UC-10 | 3.3.4 | 3.4.4 | `LaporanController`, `LaporanCuti`, `PengajuanCuti`, `Divisi` |

# DAFTAR RUJUKAN SEMENTARA

Rujukan regulasi dan notasi UML yang dipakai pada penyusunan Bab I dan Bab III. Lengkapi dengan format sitasi yang ditetapkan program studi dan verifikasi ulang sebelum pengumpulan.

1. Hukumonline. *Aturan Cuti Tahunan* dan *Cuti Besar/Istirahat Panjang* (klinik hukum). https://www.hukumonline.com/klinik/
2. Katadata. *Aturan Cuti Karyawan Terbaru Usai Putusan UU Ciptaker MK, Akomodir Cuti Panjang*. https://katadata.co.id/
3. Katadata. *Aturan Cuti Karyawan Swasta 2023 Berdasarkan Perppu Cipta Kerja*. https://katadata.co.id/
4. WageIndicator Indonesia. *Cuti Tahunan & Akhir Pekan*. https://wageindicator.org/id-id/ai/bekerja-di-indonesia/hukum-tenaga-kerja/cuti/
5. Undang-Undang No. 13 Tahun 2003 tentang Ketenagakerjaan, sebagaimana diubah dengan UU Cipta Kerja (UU No. 6 Tahun 2023); Peraturan Pemerintah No. 35 Tahun 2021; Putusan MK No. 168/PUU-XXI/2023.
6. Microsoft Learn. *Describing Control Flow with Fragments in UML Sequence Diagrams*. https://learn.microsoft.com/
7. Visual Paradigm. *Modeling Scenarios with Sequence Diagram*. https://visual-paradigm.com/guide/sysml/modeling-scenarios-with-sequence-diagram
8. IBM Docs. *Combined fragments in sequence diagrams*. https://www.ibm.com/docs/
