<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Models\EmailTemplate;
use App\Models\EmailType;

class ContactUs extends Mailable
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
        $template = EmailTemplate::where('email_type', 'contact_us')->first();

        if (!$template) {
            \Log::warning('EmailTemplate not found for type: contact_us');
            return $this->view('email.template')->with(['body' => '']);
        }

        $constants = EmailType::where('type', 'contact_us')->value('constant');
        $constantsArray = $constants ? explode(',', $constants) : [];

        $replaceWith = [
            $this->data['first_name'] ?? '',
            $this->data['last_name'] ?? '',
            $this->data['mobile'] ?? '',
            $this->data['email'] ?? '',
            $this->data['description'] ?? ''
        ];

        $body = str_replace($constantsArray, $replaceWith, $template->email_body);

        return $this->view('email.template')
                    ->with(['body' => $body])
                    ->subject($template->subject ?? 'Contact Us');
    }
}
