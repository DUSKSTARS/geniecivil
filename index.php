<?php
// Active le typage strict sur le point d'entrée de l'application.
declare(strict_types=1);

// Charge la session, les fonctions partagées et l'autoload PHP natif.
require __DIR__ . '/native/bootstrap.php';

// Lit l'identifiant de page et garde une route d'accueil par défaut.
$page = (string) ($_GET['page'] ?? 'dashboard');

// Convertit les erreurs serveur en réponse claire sans divulguer les détails internes.
try {
    // Traite les pages publiques de compte avant d'exiger une connexion.
    if (in_array($page, ['login', 'register', 'logout'], true)) {
        (new Native\Controllers\AuthController())->handle($page);
        exit;
    }

    // Protège toutes les autres pages par une session authentifiée.
    require_auth();
    $_SESSION['user']['specialty_keys'] = Native\Core\Specialty::keysForOrganization(
        (int) $_SESSION['user']['organization_id']
    );

    // Envoie chaque route vers son contrôleur PHP natif.
    switch ($page) {
        case 'projects':
        case 'project':
            (new Native\Controllers\ProjectController())->handle($page);
            break;
        case 'tasks':
        case 'team':
        case 'chat':
        case 'account':
        case 'specialties':
        case 'beam':
        case 'documents':
        case 'dashboard':
            (new Native\Controllers\WorkspaceController())->handle($page);
            break;
        case 'calculations':
            (new Native\Controllers\ConstructionController())->handle();
            break;
        default:
            http_response_code(404);
            render('errors/404', ['pageTitle' => 'Page introuvable']);
    }
} catch (InvalidArgumentException | RuntimeException $exception) {
    // Conserve un message de validation compréhensible après la redirection.
    flash('danger', $exception->getMessage());

    // Ne redirige que vers une page interne connue.
    $targetPage = in_array($page, ['project', 'projects', 'tasks', 'team', 'chat', 'account', 'specialties', 'documents', 'beam', 'calculations'], true) ? $page : 'dashboard';

    // Conserve l'identifiant du chantier sur lequel l'utilisateur travaillait.
    $chatPeerId = filter_var($_GET['with'] ?? null, FILTER_VALIDATE_INT);
    $parameters = $page === 'project' && isset($_GET['id'])
        ? ['id' => (int) $_GET['id']]
        : ($page === 'chat' && $chatPeerId !== false && $chatPeerId > 0 ? ['with' => $chatPeerId] : []);

    // Termine la requête en renvoyant l'utilisateur vers le formulaire concerné.
    redirect($targetPage, $parameters);
} catch (PDOException $exception) {
    // Enregistre le détail technique dans le journal du serveur.
    error_log((string) $exception);

    // Présente une erreur neutre à l'utilisateur final.
    http_response_code(500);
    render('errors/500', ['pageTitle' => 'Erreur de service']);
}
