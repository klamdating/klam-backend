<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Models\EmailTemplate;
use App\Models\EmailType;
use App\Models\User;

class TicketReply extends Mailable
{
    use Queueable, SerializesModels;
    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($data)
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
        $template 		=	 EmailTemplate::where('email_type','ticket_reply')->first();
        $constants 		= 	 EmailType::where('type','ticket_reply')->value('constant');
        $constants 		= 	 explode(',', $constants);

        $body = str_replace($constants, [$this->data['full_name'],$this->data['ticket_id'],$this->data['message']], $template->email_body);     
        //echo $body;die;
        return $this->view('email.template')->with(['body' => $body])->subject('Ticket Reply Ticket#'.$this->data['ticket_id']);;
    }
}

