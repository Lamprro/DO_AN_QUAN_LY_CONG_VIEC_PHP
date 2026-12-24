<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;

/** One layout for every mail that is a heading, a few lines and a link (notifications, invitations). */
class LinkMail extends Mailable
{
    use Queueable;

    public int $tries = 3;

    /** @param array<int, string> $lines */
    public function __construct(public string $heading, public array $lines, public string $url, public string $action) {}

    public function build(): self
    {
        return $this->subject($this->heading.' · '.config('app.name'))->view('mail.link');
    }
}
