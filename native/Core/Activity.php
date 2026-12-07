<?php
// Place l'enregistrement d'audit dans l'espace de noms natif.
namespace Native\Core;

// Centralise les écritures d'historique pour les opérations importantes.
final class Activity
{
    // Ajoute une action à l'historique de l'organisation.
    public static function record(int $userId, ?int $projectId, string $action, string $description): void
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO activities (user_id, project_id, action, description) VALUES (:user_id, :project_id, :action, :description)'
        );
        $statement->execute([
            'user_id' => $userId,
            'project_id' => $projectId,
            'action' => $action,
            'description' => $description,
        ]);
    }
}
