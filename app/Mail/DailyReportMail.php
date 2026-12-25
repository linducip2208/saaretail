<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email laporan harian berformat HTML (brand-aware) + lampiran XLSX.
 */
class DailyReportMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string,mixed>  $summary
     * @param  array<int,string>  $lines
     */
    public function __construct(
        public array $summary,
        public string $outletName,
        public string $brand,
        public array $lines,
        public string $file,
    ) {}

    public function envelope(): Envelope
    {
        $date = (string) ($this->summary['date'] ?? now()->toDateString());

        return new Envelope(
            subject: 'Laporan Harian '.$date.' — '.$this->brand,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'email.daily-report',
            with: [
                'summary' => $this->summary,
                'outletName' => $this->outletName,
                'brand' => $this->brand,
                'lines' => $this->lines,
            ],
        );
    }

    public function attachments(): array
    {
        if ($this->file === '' || ! is_file($this->file)) {
            return [];
        }

        return [
            Attachment::fromPath($this->file)->as(basename($this->file)),
        ];
    }
}
