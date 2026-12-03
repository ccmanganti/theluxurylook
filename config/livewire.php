<?php
// Private temporary uploads, aligned with the CMS's 30 MB per-image limit.
// Keep all package defaults outside this configuration section.
return [
    'temporary_file_upload'=>[
        'disk'=>'local',
        'rules'=>['required','file','max:30720'],
        'directory'=>'livewire-tmp',
        'middleware'=>'throttle:120,1',
        'preview_mimes'=>['png','gif','bmp','jpg','jpeg','webp'],
        'max_upload_time'=>20,
        'cleanup'=>true,
    ],
];
