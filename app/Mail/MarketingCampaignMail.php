<?php

namespace App\Mail;

use App\Models\MessageCampaign;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class MarketingCampaignMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public MessageCampaign $campaign)
    {
    }

    public function build()
    {
        $mail = $this->from(config('mail.from.address'), config('mail.from.name'))
            ->replyTo(config('mail.from.address'), config('mail.from.name'))
            ->subject($this->campaign->subject ?: $this->campaign->title)
            ->markdown('emails.marketing_campaign');

        if ($this->campaign->image && Storage::disk('public')->exists($this->campaign->image)) {
            $mail->attachFromStorageDisk('public', $this->campaign->image);
        }

        return $mail;
    }
}
