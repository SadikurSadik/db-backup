<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Dump binaries
    |--------------------------------------------------------------------------
    |
    | Folder that holds mysqldump (with a trailing slash). Leave empty to use
    | the system PATH. MariaDB servers ship mysqldump as a link to mariadb-dump.
    |
    */

    'dump_binary_path' => env('BACKUP_DUMP_BINARY_PATH', ''),

    /*
    |--------------------------------------------------------------------------
    | Limits
    |--------------------------------------------------------------------------
    |
    | The longest a single backup may run, in seconds. The queue connection's
    | retry_after must be longer than this, or a slow backup is started twice.
    |
    */

    'timeout' => (int) env('BACKUP_TIMEOUT', 3600),

    'queue' => env('BACKUP_QUEUE', 'backups'),

    /*
    |--------------------------------------------------------------------------
    | Working files
    |--------------------------------------------------------------------------
    |
    | Dumps are written here first, checked, uploaded and then deleted. The
    | disk needs room for the largest backup plus the safety margin below.
    |
    */

    'temporary_directory' => env('BACKUP_TEMPORARY_DIRECTORY', storage_path('app/private/backup-tmp')),

    'free_space_margin' => 1.5,

    /*
    |--------------------------------------------------------------------------
    | Downloads
    |--------------------------------------------------------------------------
    |
    | Minutes a signed download link stays valid.
    |
    */

    'download_link_minutes' => (int) env('BACKUP_DOWNLOAD_LINK_MINUTES', 15),

];
