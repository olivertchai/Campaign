<?php

/** @var array<string, mixed> $errors */
http_response_code(422);
$json = [
    'errors' => $errors,
];
