<?php

namespace App\Notifications;

use App\Models\Item;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowStockNotification extends Notification
{
    use Queueable;

    public function __construct(public Item $item)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $kategori = $this->item->category?->nama_kategori ?? $this->item->kategori ?? '-';

        return (new MailMessage)
            ->subject('Peringatan Stok Menipis: ' . $this->item->nama_barang)
            ->greeting('Halo, ' . $notifiable->name . '!')
            ->line('Terdapat barang di gudang dengan kondisi stok menipis (<= 5):')
            ->line('Kode Barang: ' . $this->item->kode_barang)
            ->line('Nama Barang: ' . $this->item->nama_barang)
            ->line('Kategori: ' . $kategori)
            ->line('Sisa Stok: ' . $this->item->stok . ' ' . $this->item->satuan)
            ->line('Lokasi: ' . ($this->item->lokasi ?? '-'))
            ->action('Lihat Data Barang', route('items.index'))
            ->salutation('Salam, Sistem SiGudang');
    }
}
