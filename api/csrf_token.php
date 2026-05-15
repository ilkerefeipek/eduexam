<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

if (!is_logged_in()) {
    json_error('unauthorized', 401);
}
json_response(['token' => csrf_token()]);
