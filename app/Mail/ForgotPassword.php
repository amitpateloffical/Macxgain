<?php

namespace App\Mail;

use App\Support\Branding;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ForgotPassword extends Mailable
{
    use Queueable, SerializesModels;

    public $name;
    public $resetLink;

    public function __construct($name, $resetLink)
    {
        $this->name = $name;
        $this->resetLink = $resetLink;
    }

    public function build()
    {
        $siteName = Branding::name();

        return $this
            ->from(config('mail.from.address'), $siteName)
            ->view('mail.ForgotPassword')
            ->subject($siteName . ' - Reset Password Link')
            ->with([
                'name' => $this->name,
                'resetLink' => $this->resetLink,
            ]);
    }
}
