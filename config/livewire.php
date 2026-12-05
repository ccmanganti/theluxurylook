<?php
// Private temporary uploads; PHP and the hosting server enforce request limits.
// Keep all package defaults outside this configuration section.
return [
    'temporary_file_upload'=>[
        'disk'=>'local',
        'rules'=>['required','file'],
        'directory'=>'livewire-tmp',
        'middleware'=>'throttle:120,1',
        'preview_mimes'=>['png','gif','bmp','jpg','jpeg','webp'],
        'max_upload_time'=>20,
        'cleanup'=>true,
    ],
];
