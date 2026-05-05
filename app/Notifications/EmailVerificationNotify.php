<?php

namespace App\Notifications;

use Ichtrojan\Otp\Otp;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailVerificationNotify extends Notification
{
    use Queueable;

    public $message;
    public $subject;
    public $fromEmail;
    public $mailer;
    private $otp;

    public function __construct()
    {
        $this->message = "Use the OTP code below to verify your email address.";
        $this->subject = "Email Verification";
        $this->fromEmail = config('mail.from.address');
        $this->mailer = "smtp";
        $this->otp = new Otp;
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Generate OTP
        $otpCode = $this->otp->generate(
            $notifiable->email,
            'numeric',
            6,
            120
        );

        return (new MailMessage)
            ->mailer($this->mailer)
            ->from($this->fromEmail)
            ->subject($this->subject)
            ->greeting("Hello {$notifiable->name} 👋")
            ->line("Thanks for registering with us 🎉")
            ->line("Please use the verification code below to activate your account:")
            ->line("")
            ->line("### 🔐 Your OTP Code")
            ->line("## **{$otpCode->token}**")
            ->line("")
            ->line("⏳ This code will expire in **120 seconds**.")
            ->line("⚠️ Do NOT share this code with anyone.")
            ->line("")
            ->line("If you didn't create this account, you can ignore this email.")
            ->salutation("Best Regards ❤️");
    }

    public function toArray(object $notifiable): array
    {
        return [];
    }
}