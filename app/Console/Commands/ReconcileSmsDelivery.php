<?php

namespace App\Console\Commands;

use App\Sms\SmsDeliveryReconciler;
use Illuminate\Console\Command;

final class ReconcileSmsDelivery extends Command
{
    protected $signature = 'sms:reconcile-delivery';

    protected $description = 'Poll accepted SMS messages for delivery status.';

    public function handle(SmsDeliveryReconciler $reconciler): int
    {
        $count = $reconciler->reconcile();

        $this->info("Checked {$count} accepted SMS message(s).");

        return self::SUCCESS;
    }
}
