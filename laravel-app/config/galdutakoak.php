<?php

return [
    'shared_data_path' => env('SHARED_DATA_PATH', '/var/www/shared/partekatutako_datuak'),
    'item_images_path' => env('ITEM_IMAGES_PATH', '/var/www/shared/artikulu_irudiak'),
    'shared_logs_path' => env('SHARED_LOGS_PATH', '/var/www/shared/logs'),
    'xsd_schema_path' => env('XSD_SCHEMA_PATH', '/var/www/shared/xsd/artikuluak.xsd'),

    'xml_filename' => 'artikuluak.xml',
    'last_backup_filename' => 'azken_kopia.txt',
    'signatures_dir' => 'sinadurak',
];
