<?php
// Échappe une valeur avant son insertion dans le HTML.
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Construit une URL interne en conservant uniquement les paramètres fournis.
function url(string $page, array $parameters = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $parameters);
}

// Interrompt une requête POST qui ne porte pas de jeton CSRF valide.
function verify_csrf(): void
{
    $submittedToken = (string) ($_POST['_csrf'] ?? '');
    $sessionToken = (string) ($_SESSION['_csrf'] ?? '');
    if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
        http_response_code(419);
        exit('La session du formulaire a expiré. Rechargez la page puis réessayez.');
    }
}

// Crée un champ de formulaire contenant le jeton CSRF de la session.
function csrf_field(): string
{
    $_SESSION['_csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="_csrf" value="' . e($_SESSION['_csrf']) . '">';
}

// Enregistre un message à afficher après une redirection.
function flash(string $type, string $message): void
{
    $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
}

// Renvoie le message flash puis le retire de la session.
function consume_flash(): ?array
{
    $message = $_SESSION['_flash'] ?? null;
    unset($_SESSION['_flash']);
    return is_array($message) ? $message : null;
}

// Redirige vers une page interne et termine immédiatement la requête.
function redirect(string $page, array $parameters = []): never
{
    header('Location: ' . url($page, $parameters), true, 303);
    exit;
}

// Vérifie la présence d'un compte connecté avant d'autoriser une page privée.
function require_auth(): void
{
    if (empty($_SESSION['user'])) {
        flash('warning', 'Connectez-vous pour accéder à votre espace.');
        redirect('login');
    }
}

// Détermine si le rôle courant peut modifier les données partagées.
function can_edit(): bool
{
    return in_array($_SESSION['user']['role'] ?? '', ['owner', 'admin', 'member'], true);
}

// Détermine si le compte courant peut gérer l'équipe ou supprimer des données.
function is_manager(): bool
{
    return in_array($_SESSION['user']['role'] ?? '', ['owner', 'admin'], true);
}

// Affiche une vue autorisée avec ses données et la mise en page commune.
function render(string $viewName, array $data = []): void
{
    $viewPath = __DIR__ . '/Views/' . $viewName . '.php';
    if (!is_file($viewPath)) {
        http_response_code(404);
        $viewPath = __DIR__ . '/Views/errors/404.php';
    }
    extract($data, EXTR_SKIP);
    $flashMessage = consume_flash();
    require __DIR__ . '/Views/layout.php';
}

// Vérifie une chaîne requise et renvoie sa version nettoyée.
function required_string(string $key, int $maximumLength = 180): string
{
    $value = trim((string) ($_POST[$key] ?? ''));
    if ($value === '' || mb_strlen($value) > $maximumLength) {
        throw new InvalidArgumentException('Vérifiez les champs obligatoires du formulaire.');
    }
    return $value;
}

// Renvoie une valeur facultative bornée à une longueur raisonnable.
function optional_string(string $key, int $maximumLength = 5000): ?string
{
    $value = trim((string) ($_POST[$key] ?? ''));
    if ($value === '') {
        return null;
    }
    if (mb_strlen($value) > $maximumLength) {
        throw new InvalidArgumentException('Un champ dépasse la longueur autorisée.');
    }
    return $value;
}
