<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * An Edu Exchange notice by email, the same as its portal notification (EduExchangeNotifier): a
 * listing approved, declined, about to expire or expired, a payment or seller membership verified,
 * and the admin's "waiting for review" notices.
 */
class EduExchangeNoticeMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    /**
     * @param  array<string, string>  $details  (label => value, shown in a box)
     */
    public function __construct(
        public string $heading,
        public string $body,
        public ?string $actionUrl = null,
        public ?string $actionText = null,
        public array $details = [],
        public ?string $greetingName = null,
    ) {
    }

    public function build(): self
    {
        return $this->subject($this->heading.' | Edu Exchange')
            ->view('emails.edu-exchange.notice');
    }
}
