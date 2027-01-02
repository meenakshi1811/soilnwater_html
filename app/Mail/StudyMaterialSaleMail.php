<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Emails about paid study material: to the buyer (proof received, verified, declined) and to the
 * teacher (sale, payout, bank details).
 */
class StudyMaterialSaleMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    /**
     * @param  array<string, string>  $rows  label => value
     */
    public function __construct(
        public string $subjectLine,
        public ?string $recipientName,
        public string $messageText,
        public array $rows = [],
        public ?string $buttonLabel = null,
        public ?string $buttonUrl = null,
    ) {
    }

    public function build(): self
    {
        return $this->subject($this->subjectLine)->view('emails.study-material-sale');
    }
}
