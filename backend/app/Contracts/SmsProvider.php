<?php

namespace App\Contracts;

use App\Services\Sms\ConfiguredSmsProvider;
use App\Services\Sms\SmsSendResult;

/**
 * The boundary SmsService calls through (M18 follow-up §4) -- never a
 * concrete provider directly. Today's only implementation,
 * {@see ConfiguredSmsProvider}, is a generic
 * HTTP-driven provider built from SmsSetting; this interface exists so
 * a future dedicated SDK-based provider (if ever needed) could be
 * swapped in without touching any call site.
 */
interface SmsProvider
{
    public function send(string $to, string $message): SmsSendResult;
}
