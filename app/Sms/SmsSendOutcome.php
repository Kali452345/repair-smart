<?php

namespace App\Sms;

enum SmsSendOutcome: string
{
    case Accepted = 'accepted';
    case Failed = 'failed';
    case Ambiguous = 'ambiguous';
}
