<?php
// Place les actions de connexion et d'inscription dans l'espace natif.
namespace Native\Controllers;

// Importe PDO partagé par les opérations d'authentification.
use Native\Core\Database;
use Native\Core\Specialty;

// Gère l'accès aux comptes et la création d'un espace d'organisation.
final class AuthController
{
    // Affiche une page publique ou traite l'action de compte correspondante.
    public function handle(string $page): void
    {
        if ($page === 'logout') {
            $this->logout();
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            if ($page === 'login') {
                $this->login();
                return;
            }
            $this->register();
            return;
        }

        if (!empty($_SESSION['user'])) {
            redirect('dashboard');
        }
        render('auth/' . $page, [
            'pageTitle' => $page === 'login' ? 'Connexion' : 'Créer un compte',
            'specialties' => $page === 'register' ? Specialty::labels() : [],
        ]);
    }

    // Vérifie l'adresse et le mot de passe avant de créer la session.
    private function login(): void
    {
        $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
        $password = (string) ($_POST['password'] ?? '');
        if (!$email || $password === '') {
            flash('danger', 'Adresse courriel ou mot de passe incorrect.');
            redirect('login');
        }

        $query = Database::connection()->prepare(
            'SELECT id, organization_id, name, email, password, role FROM users WHERE email = :email LIMIT 1'
        );
        $query->execute(['email' => $email]);
        $user = $query->fetch();
        if (!is_array($user) || !password_verify($password, $user['password'])) {
            flash('danger', 'Adresse courriel ou mot de passe incorrect.');
            redirect('login');
        }

        session_regenerate_id(true);
        unset($user['password']);
        $_SESSION['user'] = $user;
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        redirect('dashboard');
    }

    // Crée atomiquement l'organisation et son compte propriétaire.
    private function register(): void
    {
        $name = required_string('name', 120);
        $organizationName = required_string('organization_name', 160);
        $organizationType = (string) ($_POST['organization_type'] ?? '');
        $specialties = Specialty::validateSelection($_POST['specialties'] ?? null);
        $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');

        if (!in_array($organizationType, ['independent', 'company'], true) || !$email) {
            flash('danger', 'Vérifiez les informations du formulaire.');
            redirect('register');
        }
        if (strlen($password) < 10 || $password !== $passwordConfirmation) {
            flash('danger', 'Le mot de passe doit comporter 10 caractères et les deux saisies doivent correspondre.');
            redirect('register');
        }

        $database = Database::connection();
        $database->beginTransaction();
        try {
            $organizationInsert = $database->prepare('INSERT INTO organizations (name, type) VALUES (:name, :type)');
            $organizationInsert->execute(['name' => $organizationName, 'type' => $organizationType]);
            $organizationId = (int) $database->lastInsertId();

            $specialtyInsert = $database->prepare(
                'INSERT INTO organization_specialties (organization_id, specialty_key)
                 VALUES (:organization_id, :specialty_key)'
            );
            foreach ($specialties as $specialty) {
                $specialtyInsert->execute([
                    'organization_id' => $organizationId,
                    'specialty_key' => $specialty,
                ]);
            }

            $userInsert = $database->prepare(
                'INSERT INTO users (organization_id, name, email, password, role) VALUES (:organization_id, :name, :email, :password, "owner")'
            );
            $userInsert->execute([
                'organization_id' => $organizationId,
                'name' => $name,
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            $userId = (int) $database->lastInsertId();
            $database->commit();
        } catch (\PDOException $exception) {
            $database->rollBack();
            if ($exception->getCode() === '23000') {
                flash('danger', 'Cette adresse courriel est déjà utilisée.');
                redirect('register');
            }
            throw $exception;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => $userId,
            'organization_id' => $organizationId,
            'name' => $name,
            'email' => $email,
            'role' => 'owner',
            'specialty_keys' => $specialties,
        ];
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        flash('success', 'Votre espace a été créé.');
        redirect('dashboard');
    }

    // Termine la session uniquement après validation du jeton CSRF.
    private function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }
        verify_csrf();
        $_SESSION = [];
        session_regenerate_id(true);
        flash('success', 'Vous êtes déconnecté.');
        redirect('login');
    }
}
