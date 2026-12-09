<?php

namespace App\Services;

use App\Models\InventarisAplikasi;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EksporAplikasiService
{
    /**
     * Ekspor seluruh katalog & portofolio aplikasi ke file Excel (.xls) berformat rapi,
     * lengkap dengan styling border, warna header Kominfo, dan tata letak siap laporan pimpinan.
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportXls(array $filters = []): StreamedResponse
    {
        $filename = 'Daftar_Aplikasi_Pemprov_Riau_'.now()->format('Y-m-d').'.xls';

        $query = InventarisAplikasi::with(['instansi', 'aplikasiPengganti'])
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama_aplikasi', 'like', "%{$search}%")
                        ->orWhere('pengembang', 'like', "%{$search}%")
                        ->orWhere('url', 'like', "%{$search}%")
                        ->orWhere('programmer', 'like', "%{$search}%")
                        ->orWhere('pengelola_adm', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['instansi_id'] ?? null, fn ($q, $id) => $q->where('instansi_id', $id))
            ->orderByRaw("CASE status WHEN 'aktif' THEN 1 WHEN 'tidak_aktif' THEN 2 WHEN 'diganti' THEN 3 ELSE 4 END")
            ->orderBy('nama_aplikasi');

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');

            // Metadata dan styling MSO Excel agar rapi tanpa format berantakan
            $tanggalCetak = now()->translatedFormat('d F Y');
            $headerHtml = <<<HTML
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<!--[if gte mso 9]>
<xml>
 <x:ExcelWorkbook>
  <x:ExcelWorksheets>
   <x:ExcelWorksheet>
    <x:Name>Daftar Aplikasi Riau</x:Name>
    <x:WorksheetOptions>
     <x:DisplayGridlines/>
     <x:Print>
      <x:Orientation>Landscape</x:Orientation>
     </x:Print>
    </x:WorksheetOptions>
   </x:ExcelWorksheet>
  </x:ExcelWorksheets>
 </x:ExcelWorkbook>
</xml>
<![endif]-->
<style>
  body { font-family: 'Calibri', 'Arial', sans-serif; font-size: 10pt; color: #1e293b; }
  table { border-collapse: collapse; width: 100%; mso-displayed-decimal-separator:"\."; mso-displayed-thousand-separator:"\,"; }
  .title-provinsi { font-size: 13pt; font-weight: bold; color: #0D47A1; text-align: center; }
  .title-dinas { font-size: 11pt; font-weight: bold; color: #0f172a; text-align: center; }
  .title-doc { font-size: 11pt; font-weight: bold; color: #334155; text-align: center; text-decoration: underline; }
  .title-meta { font-size: 9pt; font-style: italic; color: #64748b; text-align: center; }
  th { background-color: #0D47A1; color: #ffffff; font-weight: bold; text-align: center; vertical-align: middle; border: 0.5pt solid #000000; padding: 8px 6px; font-size: 9.5pt; }
  td { border: 0.5pt solid #cbd5e1; padding: 6px 8px; vertical-align: top; font-size: 9pt; }
  .center { text-align: center; }
  .bold { font-weight: bold; }
  .bg-zebra { background-color: #f8fafc; }
  .badge-aktif { background-color: #dcfce7; color: #166534; font-weight: bold; text-align: center; }
  .badge-nonaktif { background-color: #fee2e2; color: #991b1b; font-weight: bold; text-align: center; }
  .badge-dev { background-color: #fef3c7; color: #92400e; font-weight: bold; text-align: center; }
  .badge-testing { background-color: #e0e7ff; color: #3730a3; font-weight: bold; text-align: center; }
  .badge-ada { background-color: #dcfce7; color: #166534; font-weight: bold; text-align: center; }
  .badge-belum { background-color: #f1f5f9; color: #64748b; text-align: center; }
</style>
</head>
<body>
<table>
  <tr><td colspan="28" class="title-provinsi">PEMERINTAH PROVINSI RIAU</td></tr>
  <tr><td colspan="28" class="title-dinas">DINAS KOMUNIKASI, INFORMATIKA DAN STATISTIK</td></tr>
  <tr><td colspan="28" class="title-doc">DAFTAR INVENTARISASI &amp; PORTOFOLIO SISTEM INFORMASI DAERAH</td></tr>
  <tr><td colspan="28" class="title-meta">Periode Pelaporan: {$tanggalCetak} &bull; Sumber Data: Sistem Manajemen Aplikasi Daerah (SIMBANGDA)</td></tr>
  <tr><td colspan="28" style="border:none; height:12px;"></td></tr>
  <thead>
    <tr>
      <th style="width: 45px;">No</th>
      <th style="width: 240px;">Nama Aplikasi</th>
      <th style="width: 220px;">Perangkat Daerah (Pengelola)</th>
      <th style="width: 220px;">Pengembang</th>
      <th style="width: 90px;">Status</th>
      <th style="width: 170px;">Aplikasi Pengganti</th>
      <th style="width: 90px;">Aplikasi Pemprov</th>
      <th style="width: 90px;">Website Resmi</th>
      <th style="width: 150px;">PIC Aplikasi</th>
      <th style="width: 300px;">Deskripsi Singkat</th>
      <th style="width: 280px;">Fungsi / Menu Utama</th>
      <th style="width: 80px;">Platform</th>
      <th style="width: 95px;">Jenis Layanan</th>
      <th style="width: 90px;">Konektivitas</th>
      <th style="width: 180px;">URL / Domain</th>
      <th style="width: 100px;">Tanggal Berlaku</th>
      <th style="width: 120px;">Penempatan Server</th>
      <th style="width: 220px;">Programmer / Analis / PJ</th>
      <th style="width: 180px;">Pengelola ADM</th>
      <th style="width: 190px;">Tim Pengujian Aplikasi</th>
      <th style="width: 190px;">Tim Pengujian Infrastruktur</th>
      <th style="width: 190px;">Tim Pengujian Keamanan</th>
      <th style="width: 125px;">Status Pengembangan</th>
      <th style="width: 90px;">Self Assessment</th>
      <th style="width: 90px;">Surat Keputusan</th>
      <th style="width: 90px;">Manual Book</th>
      <th style="width: 80px;">BAST</th>
      <th style="width: 320px;">Catatan Tambahan</th>
    </tr>
  </thead>
  <tbody>
HTML;
            fwrite($handle, $headerHtml);

            $nomorUrut = 1;
            $query->chunk(100, function ($chunk) use ($handle, &$nomorUrut) {
                foreach ($chunk as $app) {
                    $isZebra = $nomorUrut % 2 === 0 ? ' class="bg-zebra"' : '';

                    // Status Class & Label
                    $statusClass = match ($app->status) {
                        'aktif' => 'badge-aktif',
                        'tidak_aktif', 'diganti' => 'badge-nonaktif',
                        default => 'center',
                    };
                    $statusLabel = match ($app->status) {
                        'aktif' => 'Aktif',
                        'tidak_aktif' => 'Tidak Aktif',
                        'diganti' => 'Diganti',
                        default => ucfirst((string) $app->status),
                    };

                    // Status Pengembangan Class & Label
                    $devClass = match ($app->status_pengembangan) {
                        'sudah_selesai' => 'badge-aktif',
                        'on_progress' => 'badge-dev',
                        'menunggu_konfirmasi' => 'badge-testing',
                        'dibatalkan' => 'badge-nonaktif',
                        default => 'center',
                    };
                    $devLabel = match ($app->status_pengembangan) {
                        'sudah_selesai' => 'SUDAH SELESAI',
                        'on_progress' => 'ON PROGRESS',
                        'menunggu_konfirmasi' => 'MENUNGGU KONFIRMASI',
                        'dibatalkan' => 'DIBATALKAN',
                        default => strtoupper(str_replace('_', ' ', (string) $app->status_pengembangan)),
                    };

                    $nomorTampil = $app->nomor_registrasi ? htmlspecialchars((string) $app->nomor_registrasi) : $nomorUrut;
                    $namaAplikasi = htmlspecialchars($app->nama_aplikasi);
                    $opd = htmlspecialchars($app->instansi?->nama_instansi ?? '-');
                    $pengembang = htmlspecialchars($app->pengembang ?? '-');
                    $pengganti = $app->aplikasiPengganti ? htmlspecialchars($app->aplikasiPengganti->nomor_registrasi.' – '.$app->aplikasiPengganti->nama_aplikasi) : '-';
                    $isPemprov = $app->is_aplikasi_pemprov ? 'Ya' : 'Tidak';
                    $isWebResmi = $app->is_website_resmi ? 'Ya' : 'Tidak';
                    $pic = htmlspecialchars($app->pic_aplikasi ?? '-');
                    $deskripsi = nl2br(htmlspecialchars($app->deskripsi ?? '-'));
                    $fungsiMenu = nl2br(htmlspecialchars($app->fungsi_menu ?? '-'));
                    $platform = InventarisAplikasi::PLATFORM[$app->platform] ?? ucfirst((string) ($app->platform ?? 'Web'));
                    $jenisLayanan = ucfirst($app->jenis_layanan ?? '-');
                    $konektivitas = ucfirst($app->konektivitas ?? 'Online');
                    $url = $app->url ? '<a href="https://'.htmlspecialchars(str_replace(['http://', 'https://'], '', $app->url)).'" target="_blank">'.htmlspecialchars($app->url).'</a>' : '-';
                    $tglBerlaku = $app->tanggal_pemberlakuan ? $app->tanggal_pemberlakuan->format('Y-m-d') : '-';
                    $server = htmlspecialchars($app->penempatan_server ?? '-');

                    // Tim Teknis dengan Line Break rapi
                    $programmer = $app->programmer ? nl2br(htmlspecialchars($app->programmer)) : '-';
                    $pengelolaAdm = $app->pengelola_adm ? nl2br(htmlspecialchars($app->pengelola_adm)) : '-';
                    $ujiAplikasi = $app->tim_pengujian_aplikasi ? nl2br(htmlspecialchars($app->tim_pengujian_aplikasi)) : '-';
                    $ujiInfra = $app->tim_pengujian_infrastruktur ? nl2br(htmlspecialchars($app->tim_pengujian_infrastruktur)) : '-';
                    $ujiKeamanan = $app->tim_pengujian_keamanan ? nl2br(htmlspecialchars($app->tim_pengujian_keamanan)) : '-';

                    // Dokumen Administrasi
                    $docSelf = $app->ada_self_assessment ? '<span class="badge-ada">ADA</span>' : '<span class="badge-belum">BELUM ADA</span>';
                    $docSk = $app->ada_surat_keputusan ? '<span class="badge-ada">ADA</span>' : '<span class="badge-belum">BELUM ADA</span>';
                    $docManual = $app->ada_manual_book ? '<span class="badge-ada">ADA</span>' : '<span class="badge-belum">BELUM ADA</span>';
                    $docBast = $app->ada_bast ? '<span class="badge-ada">ADA</span>' : '<span class="badge-belum">BELUM ADA</span>';

                    $catatan = $app->catatan ? nl2br(htmlspecialchars($app->catatan)) : '-';

                    $rowHtml = <<<HTML
    <tr{$isZebra}>
      <td class="center bold">{$nomorTampil}</td>
      <td class="bold">{$namaAplikasi}</td>
      <td>{$opd}</td>
      <td>{$pengembang}</td>
      <td class="{$statusClass}">{$statusLabel}</td>
      <td>{$pengganti}</td>
      <td class="center">{$isPemprov}</td>
      <td class="center">{$isWebResmi}</td>
      <td>{$pic}</td>
      <td>{$deskripsi}</td>
      <td>{$fungsiMenu}</td>
      <td class="center">{$platform}</td>
      <td class="center">{$jenisLayanan}</td>
      <td class="center">{$konektivitas}</td>
      <td>{$url}</td>
      <td class="center">{$tglBerlaku}</td>
      <td class="center">{$server}</td>
      <td>{$programmer}</td>
      <td>{$pengelolaAdm}</td>
      <td>{$ujiAplikasi}</td>
      <td>{$ujiInfra}</td>
      <td>{$ujiKeamanan}</td>
      <td class="{$devClass}">{$devLabel}</td>
      <td class="center">{$docSelf}</td>
      <td class="center">{$docSk}</td>
      <td class="center">{$docManual}</td>
      <td class="center">{$docBast}</td>
      <td>{$catatan}</td>
    </tr>
HTML;
                    fwrite($handle, $rowHtml);
                    $nomorUrut++;
                }
            });

            $totalAplikasi = $nomorUrut - 1;
            $footerHtml = <<<HTML
  </tbody>
  <tfoot>
    <tr>
      <td colspan="3" class="bold" style="background-color: #f1f5f9; padding: 10px;">TOTAL DATA TERDATA: {$totalAplikasi} APLIKASI</td>
      <td colspan="25" style="background-color: #f1f5f9; font-style: italic; color: #64748b; text-align: right; padding: 10px;">Laporan Resmi SIMBANGDA &bull; Dinas Komunikasi, Informatika dan Statistik Provinsi Riau</td>
    </tr>
  </tfoot>
</table>
</body>
</html>
HTML;
            fwrite($handle, $footerHtml);
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * Kompatibilitas mundur: mengalihkan pemanggilan lama exportCsv ke exportXls.
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportCsv(array $filters = []): StreamedResponse
    {
        return $this->exportXls($filters);
    }
}
