<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** To the admin: a new student, teacher / tutor or institution signed up (approved automatically) */
class NewEducationRegistrationMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    /**
     * @param  array<string, string>  $details  (label => value)
     */
    public function __construct(
        public string $name,
        public string $roleLabel,
        public array $details,
        public ?string $adminUrl = null,
    ) {
    }

    public function build(): self
    {
        return $this->subject('New '.$this->roleLabel.' registered: '.$this->name)
            ->view('emails.education.new-registration');
    }
}
