<?php

namespace App\Notifications;

use App\Notifications\Channels\TelegramChannel;
use App\Services\TelegramService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class WorkflowTaskCompletedNotification extends Notification
{
    use Queueable;

    /**
     * @param  array{total?: int, items?: array<int, array{judul: string, tahapan: string, url: string}>}  $summaryTugasBelumSelesai
     */
    public function __construct(
        public string $namaTahapanSelesai,
        public string $namaProyek,
        public array $summaryTugasBelumSelesai = [],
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
     * Susun pesan terima kasih dan rekapitulasi sisa tugas yang dikirim via Telegram.
     */
    public function toTelegram(object $notifiable): string
    {
        $pesan = "🙏 <b>Terima Kasih! Tugas Berhasil Diselesaikan</b>\n\n";
        $pesan .= 'Halo <b>'.e($notifiable->name)."</b>, terima kasih telah menyelesaikan tugas alur kerja terkait:\n";
        $pesan .= '📌 Tahapan: <b>'.e($this->namaTahapanSelesai)."</b>\n";
        $pesan .= '🗂️ Proyek: <b>'.e($this->namaProyek)."</b>\n\n";

        $totalSisa = (int) ($this->summaryTugasBelumSelesai['total'] ?? 0);
        $items = $this->summaryTugasBelumSelesai['items'] ?? [];

        if ($totalSisa > 0) {
            $pesan .= "📋 <b>Daftar Tugas Alur yang Belum Diselesaikan ({$totalSisa}):</b>\n";
            $no = 1;
            foreach ($items as $item) {
                $pesan .= "{$no}. <b>".e($item['judul']).'</b> — '.e($item['tahapan'])."\n";
                $no++;
            }

            if ($totalSisa > count($items)) {
                $selisih = $totalSisa - count($items);
                $pesan .= "<i>... dan {$selisih} tugas lainnya.</i>\n";
            }

            $portalUrl = route('workflow.task.index');
            $pesan .= "\n🔗 <a href=\"".e($portalUrl)."\">Lihat Seluruh Antrean Tugas di Portal</a>\n";
        } else {
            $pesan .= "🎉 <b>Luar Biasa!</b> Seluruh tugas alur kerja Anda saat ini telah selesai dikerjakan. Tidak ada antrean tugas yang tertunda.\n";
        }

        $pesan .= "\nTetap semangat dan terima kasih atas dedikasi Anda.";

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
            'tipe' => 'workflow_task_completed',
            'project_id' => $this->projectId,
            'nama_project' => $this->namaProyek,
            'tahapan_selesai' => $this->namaTahapanSelesai,
            'sisa_tugas_count' => (int) ($this->summaryTugasBelumSelesai['total'] ?? 0),
            'pesan' => "Terima kasih telah menyelesaikan tahapan '{$this->namaTahapanSelesai}' pada proyek '{$this->namaProyek}'.",
        ];
    }
}
