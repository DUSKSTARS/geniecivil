<?php
// Place les règles de périmètre d'organisation dans l'espace natif.
namespace Native\Core;

// Vérifie que les ressources consultées appartiennent à l'organisation connectée.
final class Organization
{
    // Recherche un chantier uniquement dans l'organisation active.
    public static function project(int $projectId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM projects WHERE id = :id AND organization_id = :organization_id LIMIT 1'
        );
        $statement->execute([
            'id' => $projectId,
            'organization_id' => (int) $_SESSION['user']['organization_id'],
        ]);
        $project = $statement->fetch();
        return is_array($project) ? $project : null;
    }
}
