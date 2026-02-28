<?php

return [
    'upload_paths' => [
        'profile_images' => 'uploads/users', // Define the profile images folder
        'admin_upload' => 'uploads/admin', // Define the profile images folder
        'family_images' => 'uploads/family', // Define the profile images folder
        'info_settings' => 'uploads/info', // Define the profile images folder
    ],
    'default' => [
        'default/no_user_image.png',
        'default/no_image.png',
    ],
    'upload_type' => 'local', // Store files in the public disk

    'firebase_credentials' => public_path('default/lekhen-cc1e2-1b49412c153c.json'),
    'push_log' => true,
];
