<?php

// Adds the local package repository to composer.json in the current folder.
// A PHP file, because Windows shells strip the quotes from a JSON argument to composer.bat.
$json = json_decode(file_get_contents('composer.json'), false, 512, JSON_THROW_ON_ERROR);
$repository = (object) ['type' => 'path', 'url' => 'packages/monitor', 'options' => (object) ['symlink' => false]];

$current = (array) ($json->repositories ?? []);
$current = array_filter($current, fn ($r) => ($r->url ?? null) !== 'packages/monitor');
if ($current === [] || array_is_list($current)) {
    $json->repositories = array_values([...array_values($current), $repository]);
} else {
    $json->repositories = (object) ($current + ['monitorhub' => $repository]);
}

file_put_contents('composer.json', json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
