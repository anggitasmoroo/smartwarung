<?php
require_once __DIR__ . '/../config/config.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'Smart Warung'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-900 min-h-screen flex flex-col">

<?php if (isset($_SESSION['user_id'])): ?>
<nav class="bg-white border-b border-slate-200 px-4 sm:px-6 lg:px-8 py-3.5 shadow-sm sticky top-0 z-10">
    <div class="max-w-7xl mx-auto flex justify-between items-center">
        <a href="<?= BASE_URL; ?>/index.php" class="flex items-center gap-2.5">
            <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-blue-600 text-white font-bold text-sm shadow-sm">
                SW
            </span>
            <span class="font-extrabold text-slate-900 text-lg tracking-tight">
                Smart <span class="text-blue-600">Warung</span>
            </span>
            <span class="text-xs px-2.5 py-0.5 bg-blue-50 text-blue-700 border border-blue-100 rounded-full uppercase font-bold tracking-wide">
                <?= htmlspecialchars($_SESSION['role']); ?>
            </span>
        </a>
        <div class="flex items-center gap-4 text-sm">
            <span class="text-slate-600 hidden sm:inline">Halo, <strong class="text-slate-900"><?= htmlspecialchars($_SESSION['name']); ?></strong></span>
            <a href="<?= BASE_URL; ?>/auth/logout.php" class="px-3 py-1.5 rounded-lg text-red-600 hover:bg-red-50 font-semibold transition">
                Keluar
            </a>
        </div>
    </div>
</nav>
<?php endif; ?>

<main class="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">