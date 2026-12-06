<?php

namespace App\Mail;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Struk PDF via email (PRD 3.1.5). Isi PDF = template struk yang sama
 * dengan cetak thermal agar konsisten.
 */
class OrderReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public array $orderData,
        public string $storeName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Struk '.$this->order->order_number.' — '.$this->storeName,
        );
    }

    public function content(): Content
    {
        $n = $this->order->order_number;
        $total = number_format((float) $this->order->total_amount, 0, ',', '.');

        return new Content(
            text: 'email.receipt-text',
            with: [
                'orderNumber' => $n,
                'storeName' => $this->storeName,
                'total' => $total,
                'itemCount' => count($this->orderData['items'] ?? []),
            ],
        );
    }

    public function attachments(): array
    {
        $pdf = Pdf::loadView('prints.receipt', [
            'order' => $this->orderData,
            'cashier' => $this->order->user?->name ?? '-',
            'outlet' => $this->order->outlet?->name ?? 'Outlet',
            'size' => '80',
        ])->output();

        return [
            Attachment::fromData(fn () => $pdf, 'struk-'.$this->order->order_number.'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
