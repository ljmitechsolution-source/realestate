<?php
declare(strict_types=1);

$companyName = $_SESSION['company_name'] ?? 'TRICORE CEBU IT SYSTEMS';
$logo = $_SESSION['company_logo'] ?? BASE_PATH . '/assets/img/logo.svg';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#002147">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="app-base" content="<?= e(BASE_PATH) ?>">
    <title><?= e($pageTitle ?? APP_NAME) ?> | <?= e($companyName) ?></title>
    <link rel="icon" href="<?= e($logo) ?>">
    <link rel="stylesheet" href="<?= e(BASE_PATH) ?>/assets/css/app.css">
    <link rel="manifest" href="<?= e(BASE_PATH) ?>/manifest.json">
</head>
<body>
<div class="app-shell">
