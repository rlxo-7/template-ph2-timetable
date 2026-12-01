<?php

namespace App\Mail;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// 授業のお知らせを、学生1人に1通送るメール
class AnnouncementMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Announcement $announcement,
        public User $student,
    ) {
    }

    // 件名：【授業名】タイトル
    public function envelope(): Envelope
    {
        $a = $this->announcement;
        $name = $a->course->name;

        return new Envelope(
            subject: "【{$name}】{$a->title}",
        );
    }

    // 本文はビューで作る
    public function content(): Content
    {
        return new Content(
            view: 'mail.announcement',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
