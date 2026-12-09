<?php

namespace App\Notifications\Channels;

use App\Services\TelegramService;
use Illuminate\Notifications\Notification;

class TelegramChannel
{
    public function __construct(private readonly TelegramService $telegramService) {}

    /**
     * Kirim notifikasi melalui bot Telegram.
     */
    public function send(object $notifiable, Notification $notification): void
    {
        $chatId = $notifiable->routeNotificationFor('telegram', $notification)
            ?? ($notifiable->telegram_id ?? null);

        if (blank($chatId)) {
            return;
        }

        if (method_exists($notification, 'toTelegram')) {
            $this->telegramService->sendMessage(
                (string) $chatId,
                (string) $notification->toTelegram($notifiable),
            );
        }

        if (method_exists($notification, 'toTelegramDocument')) {
            $document = $notification->toTelegramDocument($notifiable);
            if (! empty($document['path']) && file_exists($document['path'])) {
                $this->telegramService->sendDocument(
                    (string) $chatId,
                    (string) $document['path'],
                    $document['caption'] ?? null,
                );
            }
        }
    }
}
