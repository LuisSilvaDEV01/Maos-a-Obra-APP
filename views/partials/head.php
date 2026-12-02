<?php
/** @var string $titulo */
/** @var string $descricao */
?>
<!DOCTYPE html>
<html lang="pt-BR" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($titulo) ?></title>
    <meta name="description" content="<?= htmlspecialchars($descricao) ?>">
    <meta name="theme-color" content="#0F4C81">
    <?php if (isset($papel)): ?>
        <meta name="csrf-token" content="<?= htmlspecialchars(\App\Core\Csrf::token()) ?>">
        <meta name="robots" content="noindex">
    <?php endif; ?>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">

    <script>
        // Aplica o tema salvo antes de pintar a página (evita piscar claro→escuro).
        (function () {
            // Claro é o padrão; escuro só se a pessoa escolheu no botão.
            var t = localStorage.getItem('mo-tema') === 'dark' ? 'dark' : 'light';
            document.documentElement.setAttribute('data-bs-theme', t);
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body<?= isset($papel) ? ' data-papel="' . htmlspecialchars($papel) . '"' : '' ?>>
