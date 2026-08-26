<?php
declare(strict_types=1);

/*
  Nyarach FC backend bootstrap (PHP + MySQLi)
  - Creates the database if it does not exist
  - Creates all required project tables
  - Seeds default squad players if table is empty
  - Accepts form submissions for registration and contact forms
*/

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'nyarach_fc';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function send_json(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
}

function clean_text(?string $value): string
{
    return trim((string) $value);
}

function clean_bool(mixed $value): int
{
    if (is_bool($value)) {
        return $value ? 1 : 0;
    }

    $normalized = strtolower(trim((string) $value));
    return in_array($normalized, ['1', 'true', 'yes', 'on'], true) ? 1 : 0;
}

try {
    $conn = new mysqli($dbHost, $dbUser, $dbPass);
    $conn->set_charset('utf8mb4');

    $conn->query("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->select_db($dbName);

    $schemaQueries = [
        "CREATE TABLE IF NOT EXISTS registrations (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(120) NOT NULL,
            date_of_birth DATE NOT NULL,
            email VARCHAR(150) NOT NULL,
            phone VARCHAR(30) NOT NULL,
            registrant_type ENUM('player', 'fan', 'volunteer') NOT NULL DEFAULT 'player',
            preferred_position ENUM('Goalkeeper', 'Defender', 'Midfielder', 'Forward', '') NOT NULL DEFAULT '',
            team_level ENUM('Senior Team', 'Reserve Team', 'Youth (Under-18)', 'Youth (Under-15)') NOT NULL DEFAULT 'Senior Team',
            notes TEXT NULL,
            agreed_to_code TINYINT(1) NOT NULL DEFAULT 0,
            receive_updates TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_registration_email_phone (email, phone),
            INDEX idx_registration_type (registrant_type),
            INDEX idx_registration_created (created_at)
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS contact_messages (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(120) NOT NULL,
            email VARCHAR(150) NOT NULL,
            subject ENUM('General Enquiry', 'Sponsorship', 'Media & Press', 'Youth Programme') NOT NULL DEFAULT 'General Enquiry',
            message TEXT NOT NULL,
            status ENUM('new', 'read', 'replied') NOT NULL DEFAULT 'new',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_contact_status (status),
            INDEX idx_contact_created (created_at)
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS players (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            player_number TINYINT UNSIGNED NOT NULL,
            full_name VARCHAR(120) NOT NULL,
            role_name VARCHAR(60) NOT NULL,
            short_bio VARCHAR(255) NOT NULL,
            image_url VARCHAR(255) NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_player_number (player_number)
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS player_stats (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            player_id INT UNSIGNED NOT NULL,
            season_label VARCHAR(20) NOT NULL DEFAULT '2025/26',
            appearances SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            goals SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            assists SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            tackles SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            interceptions SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            clean_sheets SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            save_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            key_passes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            passes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_player_stats_player FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
            UNIQUE KEY uq_player_season (player_id, season_label)
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS achievements (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(150) NOT NULL,
            season_year VARCHAR(30) NOT NULL,
            category ENUM('League', 'Cup', 'Shield', 'Award', 'Other') NOT NULL DEFAULT 'Other',
            display_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS gallery_items (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(150) NOT NULL,
            image_url VARCHAR(255) NOT NULL,
            category VARCHAR(60) NOT NULL,
            caption TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_gallery_category (category)
        ) ENGINE=InnoDB"
    ];

    foreach ($schemaQueries as $sql) {
        $conn->query($sql);
    }

    $seedPlayerCount = 0;
    $seedCountResult = $conn->query('SELECT COUNT(*) AS total FROM players');
    if ($seedCountResult) {
        $seedPlayerCount = (int) $seedCountResult->fetch_assoc()['total'];
    }

    if ($seedPlayerCount === 0) {
        $conn->query(
            "INSERT INTO players (player_number, full_name, role_name, short_bio, image_url) VALUES
            (1, 'J. Wanyama', 'Goalkeeper', 'Commands the box and rarely puts a foot wrong on crosses.', 'https://loremflickr.com/500/400/soccer,goalkeeper?lock=23'),
            (4, 'P. Omondi', 'Centre-Back', 'Reads the game a step ahead - the calmest head at the back.', 'https://loremflickr.com/500/400/soccer,defender?lock=24'),
            (3, 'M. Njoroge', 'Left-Back', 'Relentless up and down the flank for the full ninety.', 'https://loremflickr.com/500/400/soccer,fullback?lock=25'),
            (6, 'B. Kiptoo', 'Midfielder', 'The engine room - box to box, every single match.', 'https://loremflickr.com/500/400/soccer,midfielder?lock=22'),
            (8, 'A. Chebet', 'Attacking Midfielder', 'The creative spark - assists are her specialty.', 'https://loremflickr.com/500/400/soccer,playmaker?lock=26'),
            (9, 'D. Otieno', 'Striker', 'Leads the line with pace and an eye for goal.', 'https://loremflickr.com/500/400/soccer,player?lock=21'),
            (11, 'K. Barasa', 'Winger', 'Beats a full-back one-on-one nearly every time.', 'https://loremflickr.com/500/400/soccer,winger?lock=27'),
            (14, 'R. Simiyu', 'Midfielder', 'Youngest player in the squad, already a fan favourite.', 'https://loremflickr.com/500/400/soccer,youngplayer?lock=28')"
        );

        $conn->query(
            "INSERT INTO player_stats
            (player_id, season_label, appearances, goals, assists, tackles, interceptions, clean_sheets, save_rate, key_passes, passes)
            SELECT id,
                   '2025/26',
                   CASE player_number
                       WHEN 1 THEN 26
                       WHEN 4 THEN 28
                       WHEN 3 THEN 30
                       WHEN 6 THEN 32
                       WHEN 8 THEN 29
                       WHEN 9 THEN 27
                       WHEN 11 THEN 25
                       WHEN 14 THEN 20
                       ELSE 0
                   END,
                   CASE player_number
                       WHEN 9 THEN 15
                       WHEN 11 THEN 8
                       ELSE 0
                   END,
                   CASE player_number
                       WHEN 9 THEN 5
                       WHEN 11 THEN 10
                       ELSE 0
                   END,
                   CASE player_number
                       WHEN 4 THEN 42
                       WHEN 3 THEN 35
                       WHEN 6 THEN 22
                       ELSE 0
                   END,
                   CASE player_number
                       WHEN 4 THEN 15
                       WHEN 3 THEN 20
                       ELSE 0
                   END,
                   CASE player_number
                       WHEN 1 THEN 14
                       ELSE 0
                   END,
                   CASE player_number
                       WHEN 1 THEN 78.00
                       ELSE 0.00
                   END,
                   CASE player_number
                       WHEN 8 THEN 18
                       WHEN 14 THEN 10
                       ELSE 0
                   END,
                   CASE player_number
                       WHEN 6 THEN 48
                       WHEN 8 THEN 50
                       WHEN 14 THEN 35
                       ELSE 0
                   END
            FROM players"
        );

        $conn->query(
            "INSERT INTO achievements (title, season_year, category, display_order) VALUES
            ('Regional League Champions', '2024', 'League', 1),
            ('County Cup Winners', '2022, 2023', 'Cup', 2),
            ('Community Shield', '2021', 'Shield', 3),
            ('Fair Play Award', '2020, 2024', 'Award', 4)"
        );
    }

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $action = clean_text($_POST['action'] ?? $_GET['action'] ?? '');

    if ($method === 'POST' && $action === 'register') {
        $fullName = clean_text($_POST['fullname'] ?? '');
        $dob = clean_text($_POST['dob'] ?? '');
        $email = clean_text($_POST['email'] ?? '');
        $phone = clean_text($_POST['phone'] ?? '');
        $type = clean_text($_POST['type'] ?? 'player');
        $position = clean_text($_POST['position'] ?? '');
        $team = clean_text($_POST['team'] ?? 'Senior Team');
        $message = clean_text($_POST['message'] ?? '');
        $agreedToCode = clean_bool($_POST['agree'] ?? 0);
        $receiveUpdates = clean_bool($_POST['receive_updates'] ?? 0);

        if ($fullName === '' || $dob === '' || $email === '' || $phone === '') {
            send_json(422, ['ok' => false, 'message' => 'Missing required registration fields.']);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            send_json(422, ['ok' => false, 'message' => 'Invalid email address.']);
        }

        if (!in_array($type, ['player', 'fan', 'volunteer'], true)) {
            $type = 'player';
        }

        $allowedPositions = ['Goalkeeper', 'Defender', 'Midfielder', 'Forward', ''];
        if (!in_array($position, $allowedPositions, true)) {
            $position = '';
        }

        $allowedTeams = ['Senior Team', 'Reserve Team', 'Youth (Under-18)', 'Youth (Under-15)'];
        if (!in_array($team, $allowedTeams, true)) {
            $team = 'Senior Team';
        }

        $stmt = $conn->prepare("INSERT INTO registrations (full_name, date_of_birth, email, phone, registrant_type, preferred_position, team_level, notes, agreed_to_code, receive_updates)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                id = LAST_INSERT_ID(id),
                full_name = VALUES(full_name),
                date_of_birth = VALUES(date_of_birth),
                registrant_type = VALUES(registrant_type),
                preferred_position = VALUES(preferred_position),
                team_level = VALUES(team_level),
                notes = VALUES(notes),
                agreed_to_code = VALUES(agreed_to_code),
                receive_updates = VALUES(receive_updates)");
        $stmt->bind_param('ssssssssii', $fullName, $dob, $email, $phone, $type, $position, $team, $message, $agreedToCode, $receiveUpdates);
        $stmt->execute();

        $wasInsert = $stmt->affected_rows === 1;
        $registrationId = (int) $conn->insert_id;

        send_json($wasInsert ? 201 : 200, [
            'ok' => true,
            'message' => $wasInsert
                ? 'Registration saved successfully.'
                : 'Registration already existed and was updated successfully.',
            'registration_id' => $registrationId
        ]);
    }

    if ($method === 'POST' && $action === 'contact') {
        $fullName = clean_text($_POST['full_name'] ?? $_POST['name'] ?? '');
        $email = clean_text($_POST['email'] ?? '');
        $subject = clean_text($_POST['subject'] ?? 'General Enquiry');
        $message = clean_text($_POST['message'] ?? '');

        if ($fullName === '' || $email === '' || $message === '') {
            send_json(422, ['ok' => false, 'message' => 'Missing required contact fields.']);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            send_json(422, ['ok' => false, 'message' => 'Invalid email address.']);
        }

        $allowedSubjects = ['General Enquiry', 'Sponsorship', 'Media & Press', 'Youth Programme'];
        if (!in_array($subject, $allowedSubjects, true)) {
            $subject = 'General Enquiry';
        }

        $stmt = $conn->prepare('INSERT INTO contact_messages (full_name, email, subject, message) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssss', $fullName, $email, $subject, $message);
        $stmt->execute();

        send_json(201, [
            'ok' => true,
            'message' => 'Contact message saved successfully.',
            'message_id' => $conn->insert_id
        ]);
    }

    if ($action === 'health') {
        send_json(200, [
            'ok' => true,
            'message' => 'Database connected and schema ready.',
            'database' => $dbName
        ]);
    }

    send_json(200, [
        'ok' => true,
        'message' => 'Backend ready. Use POST action=register or action=contact.',
        'database' => $dbName
    ]);
} catch (mysqli_sql_exception $e) {
    send_json(500, [
        'ok' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
