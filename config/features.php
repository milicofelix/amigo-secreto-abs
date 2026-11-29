<?php

return [
    'verified_participants' => env('AMIGO_SECRETO_VERIFIED_PARTICIPANTS', true),
    'raffles' => env('AMIGO_SECRETO_RIFAS_ENABLED', false),
    'chat_enabled' => env('AMIGO_SECRETO_CHAT_ENABLED', true),
    'chat_group_id' => env('AMIGO_SECRETO_CHAT_GROUP_ID'),
    'chat_push' => env('AMIGO_SECRETO_CHAT_PUSH_ENABLED', false),
    'chat_retention_days' => (int) env('AMIGO_SECRETO_CHAT_RETENTION_DAYS', 30),
];
