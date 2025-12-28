<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactMail extends Mailable
{
    use Queueable, SerializesModels;

    public $contactData;

    /**
     * Create a new message instance.
     */
    public function __construct($contactData)
    {
        $this->contactData = $contactData;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Liên hệ từ khách hàng - ' . $this->contactData['name'],
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        // Tạo nội dung email trực tiếp thay vì dùng Blade template
        $emailContent = "Liên hệ từ khách hàng\n\n";
        $emailContent .= "Họ tên: " . $this->contactData['name'] . "\n";
        $emailContent .= "Email: " . $this->contactData['email'] . "\n";
        $emailContent .= "Số điện thoại: " . ($this->contactData['phone'] ?? 'Không có') . "\n";
        $emailContent .= "Chủ đề: " . $this->contactData['subject'] . "\n";
        $emailContent .= "Thời gian: " . now()->format('d/m/Y H:i:s') . "\n\n";
        $emailContent .= "Nội dung:\n" . $this->contactData['message'] . "\n\n";
        $emailContent .= "---\nTourBook System";

        return new Content(
            htmlString: $emailContent
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
