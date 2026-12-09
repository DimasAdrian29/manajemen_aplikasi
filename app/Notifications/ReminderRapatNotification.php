<?php

namespace App\Notifications;

use App\Models\RapatProject;
use App\Notifications\Channels\TelegramChannel;
use App\Services\TelegramService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

class ReminderRapatNotification extends Notification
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
     * Susun pesan reminder yang dikirim melalui Telegram.
     */
    public function toTelegram(object $notifiable): string
    {
        $namaProject = $this->rapat->project?->nama_project ?? 'Proyek Aplikasi';
        $tempat = filled($this->rapat->tempat_rapat)
            ? $this->rapat->tempat_rapat
            : 'Ruang Rapat Bidang APTIKA Lt. 2 Diskominfo Riau';
        $waktu = $this->rapat->waktu_rapat->format('l, d F Y - H:i');

        $pesan = "🔔 <b>Pemberitahuan / Pengingat Rapat</b>\n\n";
        $pesan .= 'Halo <b>'.e($notifiable->name)."</b>, Anda dijadwalkan untuk menghadiri rapat berikut:\n\n";
        $pesan .= '📌 <b>'.e($this->rapat->nama_rapat)."</b>\n";
        $pesan .= '🗂️ Proyek: '.e($namaProject)."\n";
        $pesan .= '🗓️ '.e($waktu)." WIB\n";
        $pesan .= '📍 '.e($tempat)."\n";

        if (filled($this->rapat->deskripsi)) {
            $pesan .= "\n📝 ".(string) str($this->rapat->deskripsi)->limit(300)."\n";
        }

        if (filled($this->rapat->file_surat_rapat)) {
            $urlSurat = url('storage/'.$this->rapat->file_surat_rapat);
            $namaFile = basename($this->rapat->file_surat_rapat);
            $pesan .= "\n📄 <b>Surat Undangan Resmi:</b>\n";
            $pesan .= '<a href="'.e($urlSurat).'">Unduh Berkas Surat Undangan ('.e($namaFile).')</a>'."\n";
        }

        $pesan .= "\nMohon hadir tepat waktu. Terima kasih.";

        return $pesan;
    }

    /**
     * Lampirkan file surat undangan resmi rapat jika tersedia.
     *
     * @return array{path: string, caption: ?string}|null
     */
    public function toTelegramDocument(object $notifiable): ?array
    {
        if (blank($this->rapat->file_surat_rapat)) {
            return null;
        }

        $fullPath = Storage::disk('public')->path($this->rapat->file_surat_rapat);

        if (! file_exists($fullPath)) {
            return null;
        }

        // Batasi ukuran file hingga 15MB agar transmisi aman
        if (filesize($fullPath) > 15 * 1024 * 1024) {
            return null;
        }

        return [
            'path' => $fullPath,
            'caption' => '📄 Surat Undangan Resmi: '.e($this->rapat->nama_rapat),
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
            'tipe' => 'reminder_rapat',
            'rapat_id' => $this->rapat->id,
            'project_id' => $this->rapat->project_id,
            'nama_project' => $this->rapat->project->nama_project ?? 'Proyek Aplikasi',
            'nama_rapat' => $this->rapat->nama_rapat,
            'waktu_rapat' => $this->rapat->waktu_rapat->format('d M Y, H:i'),
            'tempat_rapat' => $this->rapat->tempat_rapat,
            'file_surat_rapat' => $this->rapat->file_surat_rapat ? url('storage/'.$this->rapat->file_surat_rapat) : null,
            'pesan' => "Reminder: rapat '{$this->rapat->nama_rapat}' akan dimulai pada {$this->rapat->waktu_rapat->format('d M Y, H:i')} WIB.",
        ];
    }
}
