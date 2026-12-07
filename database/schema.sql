-- Sélectionne le schéma MySQL de l'application native.
CREATE DATABASE IF NOT EXISTS geniecivil CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE geniecivil;

-- Stocke les espaces indépendants et les organisations d'entreprise.
CREATE TABLE IF NOT EXISTS organizations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(160) NOT NULL,
    type ENUM('independent', 'company') NOT NULL DEFAULT 'independent',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Définit les domaines de travail activés dans chaque espace.
CREATE TABLE IF NOT EXISTS organization_specialties (
    organization_id BIGINT UNSIGNED NOT NULL,
    specialty_key VARCHAR(40) NOT NULL,
    PRIMARY KEY (organization_id, specialty_key),
    CONSTRAINT fk_organization_specialties_organization FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Contient les identifiants hachés et les rôles des collaborateurs.
CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NULL,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('owner', 'admin', 'member', 'viewer') NOT NULL DEFAULT 'member',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_organization FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Stocke les échanges privés texte et médias entre collaborateurs d'un même espace.
CREATE TABLE IF NOT EXISTS messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    sender_id BIGINT UNSIGNED NOT NULL,
    receiver_id BIGINT UNSIGNED NOT NULL,
    message_type ENUM('text', 'audio', 'image', 'pdf') NOT NULL,
    message_content TEXT NULL,
    audio_path VARCHAR(255) NULL,
    audio_mime VARCHAR(100) NULL,
    audio_duration DECIMAL(7, 2) NULL,
    attachment_path VARCHAR(255) NULL,
    attachment_mime VARCHAR(100) NULL,
    attachment_name VARCHAR(255) NULL,
    attachment_size BIGINT UNSIGNED NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    read_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_messages_organization FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_messages_receiver FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_messages_sender_thread (organization_id, sender_id, receiver_id, created_at, id),
    INDEX idx_messages_receiver_thread (organization_id, receiver_id, sender_id, created_at, id),
    INDEX idx_messages_unread (organization_id, receiver_id, is_read, sender_id)
) ENGINE=InnoDB;

-- Conserve les informations de base et l'organisation propriétaire de chaque chantier.
CREATE TABLE IF NOT EXISTS projects (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    owner_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(180) NOT NULL,
    reference VARCHAR(80) NULL,
    location VARCHAR(180) NOT NULL,
    client_name VARCHAR(180) NULL,
    description TEXT NULL,
    status ENUM('preparation', 'active', 'paused', 'completed') NOT NULL DEFAULT 'preparation',
    starts_at DATE NULL,
    ends_at DATE NULL,
    budget DECIMAL(14, 2) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_projects_organization FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    CONSTRAINT fk_projects_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_projects_organization_status (organization_id, status)
) ENGINE=InnoDB;

-- Associe un ou plusieurs domaines à chaque chantier.
CREATE TABLE IF NOT EXISTS project_specialties (
    project_id BIGINT UNSIGNED NOT NULL,
    specialty_key VARCHAR(40) NOT NULL,
    PRIMARY KEY (project_id, specialty_key),
    CONSTRAINT fk_project_specialties_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Relie les utilisateurs aux chantiers et décrit leur rôle local.
CREATE TABLE IF NOT EXISTS project_user (
    project_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    project_role VARCHAR(40) NOT NULL DEFAULT 'member',
    PRIMARY KEY (project_id, user_id),
    CONSTRAINT fk_project_user_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    CONSTRAINT fk_project_user_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Enregistre les observations quotidiennes et les photos de terrain.
CREATE TABLE IF NOT EXISTS site_entries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    entry_date DATE NOT NULL,
    weather VARCHAR(100) NULL,
    title VARCHAR(180) NOT NULL,
    content TEXT NOT NULL,
    photo_path VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_entries_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    CONSTRAINT fk_entries_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_entries_project_date (project_id, entry_date)
) ENGINE=InnoDB;

-- Stocke les tâches et leur échéance, statut et responsable éventuel.
CREATE TABLE IF NOT EXISTS tasks (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id BIGINT UNSIGNED NOT NULL,
    assignee_id BIGINT UNSIGNED NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    description TEXT NULL,
    status ENUM('todo', 'in_progress', 'done') NOT NULL DEFAULT 'todo',
    priority ENUM('low', 'normal', 'high') NOT NULL DEFAULT 'normal',
    due_at DATE NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_tasks_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    CONSTRAINT fk_tasks_assignee FOREIGN KEY (assignee_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_tasks_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_tasks_project_status (project_id, status)
) ENGINE=InnoDB;

-- Garde les fichiers en stockage privé et leurs métadonnées en base.
CREATE TABLE IF NOT EXISTS documents (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    project_id BIGINT UNSIGNED NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(100) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    size BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_documents_organization FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    CONSTRAINT fk_documents_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
    CONSTRAINT fk_documents_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Trace les créations et modifications visibles par l'équipe.
CREATE TABLE IF NOT EXISTS activities (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    project_id BIGINT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    description VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_activities_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_activities_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    INDEX idx_activities_project_date (project_id, created_at)
) ENGINE=InnoDB;

-- Enregistre les estimations de quantités partagées au sein d'un espace.
CREATE TABLE IF NOT EXISTS construction_calculations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    project_id BIGINT UNSIGNED NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    work_type VARCHAR(80) NOT NULL,
    inputs_json JSON NOT NULL,
    result_json JSON NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_construction_calculations_organization FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    CONSTRAINT fk_construction_calculations_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
    CONSTRAINT fk_construction_calculations_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_construction_calculations_org_date (organization_id, created_at),
    INDEX idx_construction_calculations_project (project_id)
) ENGINE=InnoDB;
