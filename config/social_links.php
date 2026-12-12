<?php
return [
    'Facebook' => env_value('LUDENO_FACEBOOK_URL'),
    'TikTok' => env_value('LUDENO_TIKTOK_URL'),
    'Instagram' => env_value('LUDENO_INSTAGRAM_URL'),
    'YouTube' => env_value('LUDENO_YOUTUBE_URL'),
    'Web' => env_value('LUDENO_WEBSITE_URL', APP_URL !== '' ? APP_URL : public_url('index.php')),
];
