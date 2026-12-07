<?php
// Définit les données de page communes avant de produire le document HTML.
$pageTitle = $pageTitle ?? 'GénieCivil Assistant';
$user = $_SESSION['user'] ?? null;
$flashMessage = $flashMessage ?? null;
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#123c35">
    <title><?= e($pageTitle) ?> | GénieCivil Assistant</title>
    <link href="assets/vendor/bootstrap.min.css" rel="stylesheet">
    <link href="assets/app.css" rel="stylesheet">
    <link rel="manifest" href="manifest.webmanifest">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark app-navbar">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= e(url('dashboard')) ?>">GénieCivil</a>
        <?php if ($user): ?>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavigation" aria-label="Ouvrir le menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNavigation">
                <div class="navbar-nav me-auto">
                    <a class="nav-link" href="<?= e(url('dashboard')) ?>">Accueil</a>
                    <a class="nav-link" href="<?= e(url('projects')) ?>">Chantiers</a>
                    <a class="nav-link" href="<?= e(url('tasks')) ?>">Tâches</a>
                    <a class="nav-link" href="<?= e(url('team')) ?>">Équipe</a>
                    <a class="nav-link" href="<?= e(url('chat')) ?>">Discussions</a>
                    <a class="nav-link" href="<?= e(url('account')) ?>">Mon compte</a>
                    <a class="nav-link" href="<?= e(url('specialties')) ?>">Spécialités</a>
                    <a class="nav-link" href="<?= e(url('documents')) ?>">Documents</a>
                    <a class="nav-link" href="<?= e(url('calculations')) ?>">Calculs de construction</a>
                    <?php if (in_array('building', $user['specialty_keys'] ?? [], true)): ?>
                        <a class="nav-link" href="<?= e(url('beam')) ?>">Aide poutre</a>
                    <?php endif; ?>
                </div>
                <span class="navbar-text me-lg-3"><?= e($user['name']) ?> · <?= e($user['role']) ?></span>
                <form method="post" action="<?= e(url('logout')) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-outline-light btn-sm" type="submit">Déconnexion</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</nav>
<main class="container py-4 py-lg-5">
    <?php if ($flashMessage): ?>
        <div class="alert alert-<?= e($flashMessage['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flashMessage['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    <?php endif; ?>
    <?php require $viewPath; ?>
</main>
<footer class="container pb-4 text-secondary small">
    Outil de suivi de chantier · Les calculs illustratifs ne remplacent pas une validation professionnelle.
</footer>
<script src="assets/vendor/bootstrap.bundle.min.js"></script>
<script src="assets/vendor/chart.umd.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>
