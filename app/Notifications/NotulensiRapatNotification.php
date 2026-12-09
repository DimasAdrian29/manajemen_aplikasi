<?php

namespace App\Notifications;

use App\Models\RapatProject;
use App\Notifications\Channels\TelegramChannel;
use App\Services\TelegramService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

class NotulensiRapatNotification extends Notification
{
    use Queueable;

    public function __construct(public RapatProject $rapat) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if (filled($notifiable->telegram_id ?? null) && app(TelegramService::class)->isConfigured()) {
            $channels[] = TelegramChannel::class;
        }

        return $channels;
    }

    /**
     * Susun pesan notulensi dan status rapat yang dikirim via Telegram.
     */
    public function toTelegram(object $notifiable): string
    {
        $namaProject = $this->rapat->project?->nama_project ?? 'Proyek Aplikasi';
        $waktu = $this->rapat->waktu_rapat ? $this->rapat->waktu_rapat->format('l, d F Y - H:i') : '-';
        $tempat = filled($this->rapat->tempat_rapat)
            ? $this->rapat->tempat_rapat
            : 'Ruang Rapat Bidang APTIKA Lt. 2 Diskominfo Riau';

        $pesan = "📋 <b>Hasil Notulensi & Dokumentasi Rapat Selesai</b>\n\n";
        $pesan .= 'Halo <b>'.e($notifiable->name)."</b>, rapat koordinasi telah selesai diselenggarakan dengan rincian sebagai berikut:\n\n";
        $pesan .= '📌 <b>'.e($this->rapat->nama_rapat)."</b>\n";
        $pesan .= '🗂️ Proyek: '.e($namaProject)."\n";
        $pesan .= '🗓️ Waktu: '.e($waktu)." WIB\n";
        $pesan .= '📍 Tempat: '.e($tempat)."\n";
        $pesan .= "📊 Status Rapat: <b>SELESAI</b>\n\n";

        $pesan .= "📝 <b>Hasil Notulensi / Kesepakatan:</b>\n";
        $rawNotulensi = (string) ($this->rapat->notulensi ?? '-');
        $notulensi = strip_tags($rawNotulensi);
        if (mb_strlen($notulensi) > 2500) {
            $pesan .= e(mb_substr($notulensi, 0, 2500))."...\n<i>(Notulensi selengkapnya dapat diakses pada portal)</i>\n";
        } else {
            $pesan .= e($notulensi)."\n";
        }

        if (filled($this->rapat->file_dokumentasi)) {
            $urlDokumentasi = url('storage/'.$this->rapat->file_dokumentasi);
            $namaFile = basename($this->rapat->file_dokumentasi);
            $pesan .= "\n📎 <b>Dokumentasi Rapat:</b>\n";
            $pesan .= '<a href="'.e($urlDokumentasi).'">Unduh Berkas Dokumentasi ('.e($namaFile).')</a>'."\n";
        }

        $pesan .= "\nTerima kasih atas partisipasi dan kerja samanya.";

        return $pesan;
    }

    /**
     * Lampirkan file dokumentasi asli jika tersedia dan valid.
     *
     * @return array{path: string, caption: ?string}|null
     */
    public function toTelegramDocument(object $notifiable): ?array
    {
        if (blank($this->rapat->file_dokumentasi)) {
            return null;
        }

        $fullPath = Storage::disk('public')->path($this->rapat->file_dokumentasi);

        if (! file_exists($fullPath)) {
            return null;
        }

        // Batasi ukuran file hingga 15MB agar transmisi aman
        if (filesize($fullPath) > 15 * 1024 * 1024) {
            return null;
        }

        return [
            'path' => $fullPath,
            'caption' => '📎 Dokumentasi Rapat: '.e($this->rapat->nama_rapat),
        ];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'tipe' => 'notulensi_rapat',
            'rapat_id' => $this->rapat->id,
            'project_id' => $this->rapat->project_id,
            'nama_project' => $this->rapat->project?->nama_project ?? 'Proyek Aplikasi',
            'nama_rapat' => $this->rapat->nama_rapat,
            'waktu_rapat' => $this->rapat->waktu_rapat?->format('d M Y, H:i'),
            'tempat_rapat' => $this->rapat->tempat_rapat,
            'status' => 'selesai',
            'notulensi' => $this->rapat->notulensi,
            'file_dokumentasi' => $this->rapat->file_dokumentasi ? url('storage/'.$this->rapat->file_dokumentasi) : null,
            'pesan' => "Notulensi & dokumentasi rapat '{$this->rapat->nama_rapat}' telah disimpan. Status rapat otomatis selesai.",
        ];
    }
}
