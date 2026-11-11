<?php

namespace App\Sms;

enum SmsProviderStatus: string
{
    case Accepted = 'accepted';
    case Delivered = 'delivered';
    case Failed = 'failed';
    case Unknown = 'unknown';
}
