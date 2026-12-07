<?php
// Empêche l'exécution du script de démonstration depuis une requête web.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Ce script doit être lancé depuis la ligne de commande.\n");
}

// Charge la configuration MySQL et les services de l'application native.
require __DIR__ . '/bootstrap.php';

// Importe PDO pour créer des données d'exemple dans une transaction.
use Native\Core\Database;

// Prépare la connexion active et vérifie que le compte de démonstration n'existe pas.
$database = Database::connection();
$existing = $database->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
$existing->execute(['email' => 'demo@geniecivil.local']);
if ($existing->fetch()) {
    fwrite(STDOUT, "Le compte démo existe déjà; aucune donnée n'a été modifiée.\n");
    exit(0);
}

// Ajoute les entités de démonstration de manière atomique.
$database->beginTransaction();
try {
    $organizationInsert = $database->prepare('INSERT INTO organizations (name, type) VALUES (:name, :type)');
    $organizationInsert->execute(['name' => 'Atelier Bâtir', 'type' => 'company']);
    $organizationId = (int) $database->lastInsertId();

    $specialtyInsert = $database->prepare(
        'INSERT INTO organization_specialties (organization_id, specialty_key) VALUES (:organization_id, :specialty_key)'
    );
    foreach (['building', 'roads', 'topography', 'project_management'] as $specialty) {
        $specialtyInsert->execute(['organization_id' => $organizationId, 'specialty_key' => $specialty]);
    }

    $userInsert = $database->prepare(
        'INSERT INTO users (organization_id, name, email, password, role)
         VALUES (:organization_id, :name, :email, :password, :role)'
    );
    $userInsert->execute([
        'organization_id' => $organizationId,
        'name' => 'Camille Martin',
        'email' => 'demo@geniecivil.local',
        'password' => password_hash('password', PASSWORD_DEFAULT),
        'role' => 'owner',
    ]);
    $ownerId = (int) $database->lastInsertId();

    $userInsert->execute([
        'organization_id' => $organizationId,
        'name' => 'Alex Dubois',
        'email' => 'alex@geniecivil.local',
        'password' => password_hash('password', PASSWORD_DEFAULT),
        'role' => 'member',
    ]);
    $memberId = (int) $database->lastInsertId();

    $projectInsert = $database->prepare(
        'INSERT INTO projects (organization_id, owner_id, name, reference, location, client_name, description, status, starts_at, ends_at, budget)
         VALUES (:organization_id, :owner_id, :name, :reference, :location, :client_name, :description, :status, :starts_at, :ends_at, :budget)'
    );
    $projectInsert->execute([
        'organization_id' => $organizationId,
        'owner_id' => $ownerId,
        'name' => 'Réhabilitation du quai Nord',
        'reference' => 'GC-2026-014',
        'location' => 'Lyon, France',
        'client_name' => 'Métropole de Lyon',
        'description' => 'Réfection des ouvrages et mise en sécurité des circulations.',
        'status' => 'active',
        'starts_at' => date('Y-m-d', strtotime('-12 days')),
        'ends_at' => date('Y-m-d', strtotime('+4 months')),
        'budget' => '485000.00',
    ]);
    $projectId = (int) $database->lastInsertId();

    $projectSpecialtyInsert = $database->prepare(
        'INSERT INTO project_specialties (project_id, specialty_key) VALUES (:project_id, :specialty_key)'
    );
    foreach (['roads', 'topography', 'project_management'] as $specialty) {
        $projectSpecialtyInsert->execute(['project_id' => $projectId, 'specialty_key' => $specialty]);
    }

    $membershipInsert = $database->prepare(
        'INSERT INTO project_user (project_id, user_id, project_role) VALUES (:project_id, :user_id, :project_role)'
    );
    $membershipInsert->execute(['project_id' => $projectId, 'user_id' => $ownerId, 'project_role' => 'owner']);
    $membershipInsert->execute(['project_id' => $projectId, 'user_id' => $memberId, 'project_role' => 'member']);

    $entryInsert = $database->prepare(
        'INSERT INTO site_entries (project_id, user_id, entry_date, weather, title, content)
         VALUES (:project_id, :user_id, :entry_date, :weather, :title, :content)'
    );
    $entryInsert->execute([
        'project_id' => $projectId,
        'user_id' => $memberId,
        'entry_date' => date('Y-m-d'),
        'weather' => 'Éclaircies',
        'title' => 'Installation de chantier',
        'content' => 'Balisage vérifié, zone de stockage réceptionnée. Contrôle visuel des accès réalisé.',
    ]);

    $taskInsert = $database->prepare(
        'INSERT INTO tasks (project_id, assignee_id, created_by, title, description, status, priority, due_at)
         VALUES (:project_id, :assignee_id, :created_by, :title, :description, :status, :priority, :due_at)'
    );
    $taskInsert->execute([
        'project_id' => $projectId,
        'assignee_id' => $memberId,
        'created_by' => $ownerId,
        'title' => 'Valider le plan de circulation',
        'description' => 'Revue avec le coordonnateur SPS.',
        'status' => 'in_progress',
        'priority' => 'high',
        'due_at' => date('Y-m-d', strtotime('+3 days')),
    ]);

    $activityInsert = $database->prepare(
        'INSERT INTO activities (user_id, project_id, action, description)
         VALUES (:user_id, :project_id, :action, :description)'
    );
    $activityInsert->execute([
        'user_id' => $ownerId,
        'project_id' => $projectId,
        'action' => 'project.created',
        'description' => 'Chantier de démonstration créé.',
    ]);
    $database->commit();
} catch (Throwable $exception) {
    $database->rollBack();
    throw $exception;
}

// Confirme à l'administrateur que le jeu de démonstration est prêt.
fwrite(STDOUT, "Données de démonstration créées.\nCompte: demo@geniecivil.local\nMot de passe: password\n");
