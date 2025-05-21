<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\EmailTemplate;
use App\Models\EmailType;

class TicketReply extends Mailable
{
    use Queueable, SerializesModels;

    protected $data;

    /**
     * Create a new message instance.
     *
     * @param array $data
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
        $template = EmailTemplate::where('email_type', 'ticket_reply')->first();

        if (!$template) {
            \Log::warning('EmailTemplate not found for type: ticket_reply');
            return $this->view('email.template')->with(['body' => '']);
        }

        $constants = EmailType::where('type', 'ticket_reply')->value('constant');
        $constantsArray = $constants ? explode(',', $constants) : [];

        $replaceWith = [
            $this->data['full_name'] ?? '',
            $this->data['ticket_id'] ?? '',
            $this->data['message'] ?? '',
        ];

        $body = str_replace($constantsArray, $replaceWith, $template->email_body);

        return $this->view('email.template')
                    ->with(['body' => $body])
                    ->subject('Ticket Reply Ticket#' . ($this->data['ticket_id'] ?? ''));
    }
}
