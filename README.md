# GénieCivil Assistant — PHP natif et MySQL

Application web en PHP natif, avec PHPMailer pour l'envoi des courriels, conçue pour les ingénieurs indépendants, les entreprises et les bureaux d'études.

## Fonctions du MVP

- Comptes et espaces d'organisation avec rôles `owner`, `admin`, `member` et `viewer`.
- Modification autonome par chaque utilisateur de son adresse de connexion et de son mot de passe.
- Activation des spécialités génie civil par espace et sélection de plusieurs domaines par chantier.
- Tableau de bord, suivi des chantiers et journal d'observations.
- Tâches, échéances et attribution aux collaborateurs.
- Discussions privées entre collaborateurs avec messages texte, notes vocales, photos et PDF.
- Dépôt et téléchargement de documents dans un stockage privé.
- Historique des opérations importantes.
- Aide pédagogique de calcul de poutre, explicitement non destinée au dimensionnement.
- Calculs indicatifs de maçonnerie, fondations, poteaux, dalles, poutres et autres ouvrages en béton, avec historique partagé et impression PDF.
- Interface responsive Bootstrap et coque PWA; aucune page métier privée n'est mise en cache.

## Structure du projet

- `index.php` : point d'entrée HTTP de l'application.
- `assets/` : ressources CSS/JavaScript, dépendances d'interface locales et fichiers PWA à la racine du site.
- `native/Core/` : connexion PDO MySQL et services métier transversaux.
- `native/Controllers/` : traitement des formulaires et orchestration des pages.
- `native/Views/` : vues PHP échappant les données avec `htmlspecialchars`.
- `database/schema.sql` : schéma relationnel MySQL installable.
- `storage/uploads/` : stockage privé des fichiers téléversés, bloqué par `.htaccess`.

Les contrôles d'accès, requêtes préparées PDO, jetons CSRF, hachage des mots de passe et vérifications MIME sont traités côté serveur. Les commentaires expliquent les responsabilités et les décisions importantes; ils ne répètent pas les opérations évidentes.

Le calculateur de construction enregistre les estimations dans l'espace de l'organisation, avec association facultative à un chantier. Les fiches enregistrées peuvent être consultées par les collaborateurs, partagées par lien interne et imprimées ou exportées en PDF depuis le navigateur. Les quantités de béton utilisent par défaut un dosage de 350 kg de ciment/m³, 0,4 m³ de sable et 0,8 m³ de gravier par m³; elles sont indicatives et ne remplacent ni un métré détaillé ni un dimensionnement.

Les discussions enregistrent les messages et métadonnées dans MySQL. Les notes vocales sont limitées à 5 minutes et 10 Mo; les photos JPEG/PNG/WebP et les PDF sont limités à 10 Mo par fichier. Les médias sont déposés sous `storage/messages/`, protégé contre l'accès HTTP direct, puis diffusés par une route qui vérifie l'organisation et la participation à la conversation. L'accès au microphone nécessite l'autorisation du navigateur et HTTPS en production (localhost est accepté en développement). La base complète, y compris les discussions et pièces jointes, est définie dans le seul fichier `database/schema.sql`, à importer pour installer la base. Configurez PHP avec `upload_max_filesize = 10M` et `post_max_size = 12M` pour autoriser les fichiers jusqu'à 10 Mo.

Le schéma utilise `CREATE TABLE IF NOT EXISTS` : réimporter ce fichier ne modifie pas les tables déjà créées. Pour appliquer la structure complète sans migration, utilisez une base neuve; sauvegardez les données à conserver avant de remplacer une ancienne base.

## Prérequis

- PHP 8.1 ou supérieur avec `pdo_mysql`, `fileinfo` et `mbstring`.
- MySQL 8.0 ou MariaDB compatible.
- XAMPP ou un serveur Apache/PHP.

## Installation sous Windows / XAMPP

1. Démarrez Apache et MySQL dans le panneau XAMPP.
2. Depuis le dossier du projet, installez PHPMailer avec `composer install`.
3. Pour une installation neuve, créez la base et ses tables dans phpMyAdmin en important `database/schema.sql`, ou dans PowerShell :

   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root -p < database\schema.sql
   ```

4. Complétez le `.env` local existant avec le bloc SMTP de `.env.example`, sans écraser vos paramètres MySQL. Gardez-y le mot de passe SMTP et ne le copiez jamais dans `.env.example`.
5. Placez le dossier du projet dans le DocumentRoot de XAMPP (ou configurez un VirtualHost vers ce dossier).
6. Ouvrez `http://localhost/geniecivil/` ou utilisez le serveur PHP pour le développement :

   ```powershell
   php -S 127.0.0.1:8000 -t .
   ```

L’application envoie les invitations via PHPMailer en utilisant le compte SMTP défini dans `.env`; il n’est pas nécessaire de configurer un SMTP pour chaque utilisateur ni le relais `mail()` de PHP. Les variables `MAIL_*` sont prioritaires, et les anciennes variables `SMTP_*` restent acceptées en compatibilité. Si l’envoi échoue, la création du compte est annulée.

### Configurer Gmail

1. Activez la validation en deux étapes du compte Google central, puis créez un mot de passe d’application. N’utilisez pas le mot de passe habituel du compte.
2. Dans le `.env` local, remplacez les valeurs d’exemple. Utilisez la même adresse Gmail pour l’identifiant SMTP et l’adresse d’envoi; saisissez le mot de passe d’application sans espaces :

   ```dotenv
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_ENCRYPTION=tls
   MAIL_USERNAME=votre-adresse@gmail.com
   MAIL_PASSWORD=mot_de_passe_application
   MAIL_FROM_ADDRESS=votre-adresse@gmail.com
   MAIL_FROM_NAME=GénieCivil Assistant
   ```

Le serveur utilise TLS sur le port 587 et authentifie l’envoi avec ce compte central. Le lien « Répondre à l’ingénieur » ouvre un courriel vers l’adresse de l’utilisateur qui a invité le collaborateur.

Les dépendances PHP sont installées avec Composer. Toutes les tables sont définies dans l'unique fichier SQL.

## Utilisation sans Internet

Bootstrap et Chart.js sont fournis dans `assets/vendor/` avec leurs licences; l'interface ne dépend donc pas d'un CDN. Pour tester l'application sans Internet, laissez Apache/PHP et MySQL démarrés en local, puis ouvrez l'adresse locale habituelle. Le service worker met aussi en cache ces ressources d'interface. La base MySQL et le serveur PHP restent nécessaires pour les pages et les données de l'application.

## Données de démonstration facultatives

Après l'installation de la base, lancez :

```powershell
php native\seed-demo.php
```

Le compte de démonstration est `demo@geniecivil.local` avec le mot de passe `password`. Changez ou supprimez ces identifiants avant toute exposition réseau. Le script ne recrée pas ce compte s'il existe déjà.

## Limites fonctionnelles et sécurité

- L'aide de poutre applique uniquement `M = qL²/8` à un cas pédagogique très simplifié. Elle ne constitue pas un calcul structurel, une vérification de conformité ou une validation de sécurité.
- Les fichiers sont stockés sous `storage/uploads/`, hors du DocumentRoot. En production, utiliser HTTPS, sauvegardes, antivirus, limites de conservation et un compte MySQL dédié.
- Les mots de passe initiaux des collaborateurs sont générés aléatoirement et envoyés à leur adresse avec leur rôle. Chaque utilisateur peut ensuite modifier son adresse de connexion et son mot de passe depuis « Mon compte »; la réinitialisation par courriel n'est pas incluse.
- La PWA affiche une page hors ligne statique lorsque le serveur PHP local n'est pas accessible; elle ne synchronise pas les formulaires et ne met pas en cache les données privées.
