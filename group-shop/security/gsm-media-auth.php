<?php
/** Nginx internal auth_request entry; a missing/deactivated adapter always denies. */
if (($_SERVER['GSM_MEDIA_AUTH']??'')!=='1') { http_response_code(403);exit; }
require '/var/www/html/wp-load.php';
http_response_code(403);exit;
