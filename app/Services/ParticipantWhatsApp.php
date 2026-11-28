<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class ParticipantWhatsApp
{
    public static function enabled(): bool
    {
        return config('services.whatsapp.auth_enabled')
            && filled(config('services.whatsapp.token'))
            && filled(config('services.whatsapp.phone_id'))
            && filled(config('services.whatsapp.auth_template'));
    }

    public function sendCode(string $phone, string $code): void
    {
        $parameter = ['type' => 'text', 'text' => $code];
        $base = rtrim(config('services.whatsapp.auth_api_url'), '/');
        $id = config('services.whatsapp.phone_id');

        try {
            $response = Http::withToken(config('services.whatsapp.token'))->acceptJson()->timeout(10)
                ->withOptions(['allow_redirects' => false])
                ->post("$base/$id/messages", [
                    'messaging_product' => 'whatsapp',
                    'recipient_type' => 'individual',
                    'to' => $phone,
                    'type' => 'template',
                    'template' => [
                        'name' => config('services.whatsapp.auth_template'),
                        'language' => ['code' => config('services.whatsapp.auth_language')],
                        'components' => [
                            ['type' => 'body', 'parameters' => [$parameter]],
                            ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [$parameter]],
                        ],
                    ],
                ]);
            if ($response->successful() && $response->json('messages.0.id')) {
                return;
            }
        } catch (\Throwable) {
            // A exceção original pode conter dados da requisição.
        }

        throw new RuntimeException('Falha ao enviar o código de confirmação pelo WhatsApp.');
    }
}
