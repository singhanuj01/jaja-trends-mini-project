<?php

namespace App\Console\Commands;

use App\Services\MessageCampaignService;
use Illuminate\Console\Command;

class SendScheduledMessageCampaigns extends Command
{
    protected $signature = 'message-campaigns:send-scheduled';

    protected $description = 'Send pending marketing communication campaigns whose scheduled time has arrived.';

    public function handle(MessageCampaignService $messageCampaignService): int
    {
        $count = $messageCampaignService->sendDueScheduled();
        $this->info($count . ' scheduled campaign(s) processed.');

        return self::SUCCESS;
    }
}
