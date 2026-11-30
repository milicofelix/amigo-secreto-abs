<?php

namespace App\Services;

use GuzzleHttp\Client;
use Minishlink\WebPush\WebPush;

class ParticipantWebPush
{
    public function client(int $ttl): WebPush
    {
        return new WebPush(['VAPID' => [
            'subject' => config('services.web_push.subject'),
            'publicKey' => config('services.web_push.public_key'),
            'privateKey' => config('services.web_push.private_key'),
        ]], ['TTL' => $ttl], client: new Client(['timeout' => 5, 'connect_timeout' => 3, 'allow_redirects' => false]));
    }
}
