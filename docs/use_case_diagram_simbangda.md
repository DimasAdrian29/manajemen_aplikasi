# Use Case Diagram — SIMBANGDA Provinsi Riau

**SIMBANGDA (Sistem Manajemen Aplikasi Daerah)** adalah portal terpadu Dinas Komunikasi, Informatika dan Statistik (Diskominfotik) Provinsi Riau untuk mengelola seluruh siklus hidup aplikasi perangkat daerah (OPD), mulai dari pengajuan layanan, telaah kelayakan, pengembangan tim, rapat koordinasi, uji fungsional, audit keamanan siber (CSIRT), *deployment* & *hosting*, penonaktifan (*decommissioning*), hingga pemantauan eksekutif dan tata kelola hak akses RBAC dinamis.

> **File Visual Diagram:**
> - Gambar resolusi tinggi: [use_case_diagram_simbangda.png](use_case_diagram_simbangda.png)
> - Vektor skalabel (SVG): [use_case_diagram_simbangda.svg](use_case_diagram_simbangda.svg)

---

## 1. Identifikasi Aktor Sistem

Berdasarkan implementasi `routes/web.php`, `routes/monitoring.php`, `app/Http/Controllers/Auth/AuthController.php`, dan `database/seeders/PermissionSeeder.php` (serta `MonitoringAplikasiSeeder.php`):

| No | Aktor | Role / Identitas Sistem | Deskripsi & Wewenang Utama |
|:---|:---|:---|:---|
| 1 | **Tamu / Publik (Masyarakat & Calon OPD)** | `guest` / `publik` | Pengunjung tanpa autentikasi yang dapat menjelajahi Katalog Aplikasi Publik (`/katalog-aplikasi`) dengan pencarian & filter, melakukan registrasi mandiri akun perwakilan OPD, serta login ke sistem. |
| 2 | **OPD (Perangkat Daerah)** | `opd` | Instansi pemohon di Pemprov Riau yang mengajukan permohonan layanan aplikasi, mengunggah berkas syarat SPBE, melacak status usulan, melihat katalog aplikasi instansinya, memantau workflow, dan menghadiri rapat proyek. |
| 3 | **Anggota Tim** *(Turunan Tim Pengembang)* | `anggota_tim` | Personil teknis yang mengakses lembar kerja proyek yang ditugaskan, mengunggah dokumen desain (SRS/ERD/Wireframe), memantau alur workflow, dan mengikuti agenda rapat. |
| 4 | **Ketua Tim** *(Turunan Tim Pengembang)* | `ketua_tim` | *Lead developer* yang mewarisi wewenang Anggota Tim ditambah kewenangan menyusun tahapan/*milestone*, memperbarui progres sprint, menyerahkan proyek ke tahap uji fungsional, mengajukan penundaan (*delay*), serta menjadwalkan rapat & notulensi. |
| 5 | **Admin Bidang APTIKA** | `admin_aptika` | Penelaah usulan OPD, inisiator proyek & penyusun tim, penelaah dokumen desain & permohonan penundaan, penguji fungsional (BAUF), penyelenggara rapat & reminder Telegram, serta pengelola konfigurasi Layanan, Master Workflow, Field Dinamis, dan Master Dokumen inline. |
| 6 | **Admin Bidang Persandian (CSIRT)** | `admin_persandian` | Auditor keamanan informasi yang memantau antrean & riwayat audit, melakukan VAPT / Pentest / Code Review, menetapkan tingkat risiko, memberikan saran mitigasi, dan menerbitkan rekomendasi SKLO. |
| 7 | **Admin Bidang Infrastruktur (TIK)** | `admin_infrastruktur` | Pengelola infrastruktur produksi yang mengeksekusi *deployment* & *go-live* (domain `riau.go.id`, IP server, spesifikasi VM, SSL), mengelola inventaris hosting beserta riwayat perubahannya, dan mengeksekusi *decommissioning* server. |
| 8 | **Kepala Dinas** *(Turunan Pimpinan Eksekutif)* | `kepala_dinas` | Pimpinan tertinggi dinas yang memantau *Executive Dashboard*, portofolio proyek daerah + ekspor Excel (`.xls`), daftar kendala/penundaan (*read-only*), pemantauan alur workflow, serta mencetak laporan eksekutif daerah. |
| 9 | **Kepala Bidang** *(Turunan Pimpinan Eksekutif)* | `kepala_bidang` | Pimpinan bidang teknis yang memiliki akses dasbor/portofolio/laporan eksekutif serta hak akses penuh (`inventaris.*`) mengelola Daftar Monitoring Inventaris Aplikasi Pemerintah Provinsi Riau. |
| 10 | **Superadmin** | `superadmin` | Administrator penuh sistem yang mengelola user internal & OPD, data anggota tim, role kustom & matriks permission RBAC dinamis, master instansi, master aplikasi, master dokumen SPBE, serta akses pengawasan lintas panel. |
| 11 | **Telegram Bot API** *(«system»)* | Layanan Eksternal | Sistem eksternal penerima dan pengirim pesan pengingat rapat koordinasi otomatis (`KirimReminderRapat`) maupun pengingat manual dari Admin APTIKA. |

---

## 2. Daftar Use Case (32 Use Case dalam 5 Paket)

### Paket 1: Akses Publik, Autentikasi, Profil & Alur Kerja Umum
| Kode | Nama Use Case | Aktor Terkait |
|:---|:---|:---|
| `UC-32` | Jelajahi Katalog Aplikasi Publik (Cari, Filter & Tautan Domain) | Tamu / Publik, Seluruh Pengguna Terdaftar (9 Role) |
| `UC-01` | Registrasi Akun OPD | Tamu / Publik (Calon OPD) |
| `UC-02` | Login & Logout Sistem | Tamu / Publik, Seluruh Pengguna Terdaftar (9 Role) |
| `UC-03` | Kelola Profil & Kata Sandi | Seluruh Pengguna Terdaftar (9 Role) |
| `UC-04` | Eksekusi Tugas & Pantau Alur Workflow Proyek | Seluruh Pengguna Terdaftar (sesuai peran/tahapan aktif) |

> **Catatan `UC-32` (`/katalog-aplikasi`):** Rute publik berada di luar middleware `auth` maupun `guest` (dapat dibuka langsung dari tautan di halaman Login/Register maupun oleh pengguna yang sudah masuk). Menampilkan deskripsi aplikasi, instansi/OPD, jenis layanan (`publik`/`pemerintahan`), platform (`web`/`mobile`/`desktop`), status, tautan domain tersanitasi (`http`/`https`), dan paginasi, tanpa mengekspos data internal (IP/nama server atau kontak programmer). Data katalog disinkronkan dari Master Aplikasi (`UC-28`) dan Monitoring Inventaris (`UC-31`).

### Paket 2: Layanan & Pengajuan OPD
| Kode | Nama Use Case | Aktor Terkait | Relasi UML |
|:---|:---|:---|:---|
| `UC-05` | Ajukan Permohonan Layanan Aplikasi | OPD | `«include»` `UC-06` |
| `UC-06` | Unggah Dokumen & Checklist Syarat SPBE | OPD | Di-*include* `UC-05` |
| `UC-07` | Lacak Status & Batalkan Usulan Pengajuan | OPD | — |
| `UC-08` | Lihat Katalog Aplikasi Milik Instansi OPD | OPD | — |
| `UC-09` | Konfigurasi Layanan, Master Workflow & Field | Admin APTIKA, Superadmin | — |

### Paket 3: Telaah, Pengembangan Proyek & Rapat Koordinasi
| Kode | Nama Use Case | Aktor Terkait | Relasi UML |
|:---|:---|:---|:---|
| `UC-10` | Akses Lembar Kerja Proyek Ditugaskan | Tim Pengembang (Ketua & Anggota Tim) | — |
| `UC-11` | Unggah Dokumen Desain (SRS / ERD / Wireframe) | Tim Pengembang (Ketua & Anggota Tim) | — |
| `UC-12` | Kelola Milestone & Update Progres Proyek | Ketua Tim | Di-*extend* `UC-17` |
| `UC-13` | Ajukan Penundaan Timeline Proyek | Ketua Tim | — |
| `UC-14` | Telaah & Verifikasi Usulan Pengajuan OPD | Admin APTIKA | Di-*extend* `UC-15` |
| `UC-15` | Inisiasi Proyek Baru & Susun Tim Pengembang | Admin APTIKA | `«extend»` `UC-14` (bila disetujui) |
| `UC-16` | Telaah Dokumen Desain & Evaluasi Penundaan | Admin APTIKA | — |
| `UC-17` | Serahkan Proyek ke Tahap Uji Fungsional | Ketua Tim | `«extend»` `UC-12` |
| `UC-18` | Kelola & Ikuti Rapat Koordinasi Proyek | Admin APTIKA, Tim Pengembang, OPD | `«include»` `UC-19` |
| `UC-19` | Kirim Undangan, Notulensi & Reminder Telegram | Admin APTIKA, Telegram Bot API | Di-*include* `UC-18` |

### Paket 4: Pengujian Bertingkat & Infrastruktur
| Kode | Nama Use Case | Aktor Terkait | Relasi UML |
|:---|:---|:---|:---|
| `UC-20` | Lakukan Uji Fungsional & Unggah BAUF | Admin APTIKA | — |
| `UC-21` | Pantau Antrean & Riwayat Audit CSIRT | Admin Persandian (CSIRT) | — |
| `UC-22` | Uji Keamanan (VAPT) & Terbitkan Rekomendasi SKLO | Admin Persandian (CSIRT) | `«include»` `UC-21` |
| `UC-23` | Alokasi Server, Domain, SSL & Eksekusi Go-Live | Admin Infrastruktur (TIK) | — |
| `UC-24` | Kelola Inventaris Hosting & Riwayat Perubahan Server | Admin Infrastruktur (TIK) | — |
| `UC-25` | Eksekusi Penonaktifan (Decommissioning Server) | Admin Infrastruktur (TIK) | — |

### Paket 5: Tata Kelola RBAC, Master Data & Pemantauan Eksekutif
| Kode | Nama Use Case | Aktor Terkait |
|:---|:---|:---|
| `UC-26` | Kelola User, Anggota Tim & Data Instansi OPD | Superadmin |
| `UC-27` | Kelola Role Kustom & Matriks Permission RBAC | Superadmin |
| `UC-28` | Kelola Master Aplikasi & Syarat Dokumen SPBE | Superadmin |
| `UC-29` | Lihat Dashboard Makro & Cetak Laporan Eksekutif | Pimpinan Eksekutif (Kadis & Kabid) |
| `UC-30` | Pantau Portofolio, Kendala & Ekspor Excel (`.xls`) | Pimpinan Eksekutif (Kadis & Kabid) |
| `UC-31` | Kelola Daftar Monitoring Inventaris Aplikasi Pemprov | Kepala Bidang |

---

## 3. Representasi Alur Keterhubungan Antar-Aktor (Mermaid)

```mermaid
flowchart LR
    Tamu(["Tamu / Publik"])
    OPD(["OPD Pemohon"])
    AT(["Anggota Tim"])
    KT(["Ketua Tim"])
    APT(["Admin APTIKA"])
    CSIRT(["Admin Persandian / CSIRT"])
    INF(["Admin Infrastruktur / TIK"])
    KADIS(["Kepala Dinas"])
    KABID(["Kepala Bidang"])
    SA(["Superadmin"])
    TG[["Telegram Bot API"]]

    subgraph SIMBANGDA ["«system» SIMBANGDA Provinsi Riau"]
        UC32(("UC-32 Katalog Aplikasi Publik"))
        UC01(("UC-01 Registrasi OPD"))
        UC02(("UC-02..04 Login, Profil & Workflow"))
        UC05(("UC-05..08 Pengajuan & Katalog OPD"))
        UC09(("UC-09 Konfigurasi Layanan & Workflow"))
        UC10(("UC-10..17 Proyek, Desain, Progres & Telaah"))
        UC18(("UC-18..19 Rapat, Notulensi & Reminder"))
        UC20(("UC-20 Uji Fungsional & BAUF"))
        UC21(("UC-21..22 Audit Keamanan & SKLO"))
        UC23(("UC-23..25 Server, Hosting & Decom"))
        UC26(("UC-26..28 RBAC & Master Data"))
        UC29(("UC-29..31 Eksekutif & Inventaris"))
    end

    Tamu --> UC32
    Tamu --> UC01
    Tamu --> UC02
    OPD --> UC32
    OPD --> UC02
    OPD --> UC05
    OPD --> UC18
    AT --> UC10
    KT --> UC10
    KT --> UC18
    APT --> UC09
    APT --> UC10
    APT --> UC18
    APT --> UC20
    UC18 --> TG
    CSIRT --> UC21
    INF --> UC23
    KADIS --> UC29
    KABID --> UC29
    SA --> UC26
    SA --> UC02
```
