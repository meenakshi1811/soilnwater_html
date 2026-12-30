<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Welcome to a new student, teacher / tutor, school, college or institute, once they have verified
 * their email and phone (their account is active right away): what to do next, and a link to
 * complete their profile.
 */
class EducationWelcomeMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public string $name,
        public string $roleLabel,
        public string $role,
        public string $dashboardUrl,
        public string $profileUrl,
        public ?string $publicUrl = null,
    ) {
    }

    public function build(): self
    {
        return $this->subject('Welcome to SoilnWater, '.$this->name.'!')
            ->view('emails.education.welcome');
    }
}
