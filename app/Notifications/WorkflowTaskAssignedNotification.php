<?php

namespace App\Notifications;

use App\Notifications\Channels\TelegramChannel;
use App\Services\TelegramService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class WorkflowTaskAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $judulTugas,
        public string $namaProyek,
        public string $instansi,
        public string $tahapan,
        public ?string $catatan = null,
        public string $urlTugas = '',
        public ?int $projectId = null
    ) {}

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
     * Susun pesan penugasan alur kerja baru yang dikirim via Telegram.
     */
    public function toTelegram(object $notifiable): string
    {
        $pesan = '📋 <b>'.e($this->judulTugas)."</b>\n\n";
        $pesan .= 'Halo <b>'.e($notifiable->name)."</b>, terdapat tugas alur kerja yang membutuhkan tindakan dan penanganan Anda:\n\n";
        $pesan .= '📌 Proyek: <b>'.e($this->namaProyek)."</b>\n";
        $pesan .= '🏢 Instansi: '.e($this->instansi)."\n";
        $pesan .= '⚙️ Tahapan Alur: <b>'.e($this->tahapan)."</b>\n";

        if (filled($this->catatan)) {
            $catatanText = (string) str(strip_tags($this->catatan))->limit(500);
            $pesan .= "\n📝 <b>Catatan / Arahan:</b>\n<i>".e($catatanText)."</i>\n";
        }

        $url = filled($this->urlTugas) ? $this->urlTugas : route('workflow.task.index');
        $pesan .= "\n🔗 <a href=\"".e($url)."\">Buka &amp; Kerjakan Tugas di Portal</a>\n\n";
        $pesan .= 'Mohon segera ditindaklanjuti sesuai standar operasional. Terima kasih.';

        return $pesan;
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'tipe' => 'workflow_task_assigned',
            'judul' => $this->judulTugas,
            'project_id' => $this->projectId,
            'nama_project' => $this->namaProyek,
            'instansi' => $this->instansi,
            'tahapan' => $this->tahapan,
            'catatan' => $this->catatan,
            'url' => $this->urlTugas,
            'pesan' => "Tugas alur baru: '{$this->tahapan}' pada proyek '{$this->namaProyek}'.",
        ];
    }
}
