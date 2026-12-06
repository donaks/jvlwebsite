<?php

namespace App\Mail;

use App\Models\Inquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewInquiry extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Inquiry $inquiry)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New website inquiry: '.$this->inquiry->name.($this->inquiry->branch ? ' ('.$this->inquiry->branch->name.')' : ''),
            replyTo: $this->inquiry->email
                ? [new Address($this->inquiry->email, $this->inquiry->name)]
                : [],
        );
    }

    public function content(): Content
    {
        $plan = $this->inquiry->plan()->with('service')->first();

        return new Content(
            view: 'mail.new-inquiry',
            with: [
                'inquiry' => $this->inquiry,
                'planLabel' => $plan
                    ? trim(($plan->service?->short_label ?: $plan->service?->name).' · '.$plan->name.' '.$plan->speed.' — ₱'.number_format((float) $plan->price, 2).'/mo')
                    : 'Not sure yet',
                'branchName' => $this->inquiry->branch?->name,
                'adminUrl' => url('/admin/inquiries'),
            ],
        );
    }
}
