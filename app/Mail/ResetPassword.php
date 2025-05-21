<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\EmailTemplate;
use App\Models\EmailType;

class ResetPassword extends Mailable
{
    use Queueable, SerializesModels;

    protected $data;

    /**
     * Create a new message instance.
     *
     * @param array $data
     * @return void
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $template = EmailTemplate::where('email_type', 'forgot_password')->first();

        if (!$template) {
            \Log::warning('EmailTemplate not found for type: forgot_password');
            return $this->view('email.template')->with(['body' => '']);
        }

        $constants = EmailType::where('type', 'forgot_password')->value('constant');
        $constantsArray = $constants ? explode(',', $constants) : [];

        $replaceWith = [
            $this->data['username'] ?? '',
            $this->data['link'] ?? '',
        ];

        $body = str_replace($constantsArray, $replaceWith, $template->email_body);

        return $this->view('email.template')
                    ->with(['body' => $body])
                    ->subject($template->subject ?? 'Reset Password');
    }
}
