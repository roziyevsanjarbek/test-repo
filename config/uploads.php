<?php

/*
|--------------------------------------------------------------------------
| Service document uploads
|--------------------------------------------------------------------------
|
| Limits of POST driver/services/uploads — one file per request. Sizes are
| in kilobytes, as Laravel's `max:` rule expects. The server must accept at
| least one such file: nginx `client_max_body_size` and PHP
| `upload_max_filesize` / `post_max_size` ≥ max_file_kb (with some margin).
|
*/

return [

    // An attached upload keeps its path as the service document's file, and
    // ServiceDocumentResource serves driver documents from the 'local' disk —
    // so this stays 'local' unless both change together.
    'disk' => 'local',

    'directory' => 'services/uploads',

    // One file — a photo or a scanned PDF of a single document.
    'max_file_kb' => (int) env('UPLOAD_MAX_FILE_KB', 10240),

    'allowed_mimes' => ['jpg', 'jpeg', 'png', 'heic', 'pdf', 'doc', 'docx'],

    // Uploads one driver may hold before attaching them to a request.
    'max_pending_per_driver' => (int) env('UPLOAD_MAX_PENDING_PER_DRIVER', 30),

    // Unattached uploads older than this are deleted by service:prune-uploads.
    'pending_ttl_hours' => (int) env('UPLOAD_PENDING_TTL_HOURS', 24),

];
