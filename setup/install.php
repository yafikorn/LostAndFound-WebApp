<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/auth.php';

function ask($question, $default = '')
{
    fwrite(STDOUT, $question . ($default !== '' ? ' [' . $default . ']' : '') . ': ');
    $answer = fgets(STDIN);
    $answer = $answer === false ? '' : trim($answer);

    return $answer === '' ? $default : $answer;
}

function stop($message)
{
    fwrite(STDERR, "\nERROR: " . $message . "\n");
    exit(1);
}

function generatePassword()
{
    return 'LF-' . bin2hex(random_bytes(6)) . '-Kampus';
}

function createAccount($pdo, $username, $email, $displayName, $password, $role)
{
    $statement = $pdo->prepare('INSERT INTO users (username, email, password_hash, display_name, role) VALUES (:username, :email, :password_hash, :display_name, :role)');
    $statement->execute([
        'username' => $username,
        'email' => $email,
        'password_hash' => hashPassword($password),
        'display_name' => $displayName,
        'role' => $role,
    ]);

    return (int) $pdo->lastInsertId();
}

function createPost($pdo, $userId, $type, $title, $category, $location, $daysAgo, $description, $secretDetail)
{
    $statement = $pdo->prepare(
        'INSERT INTO posts (user_id, type, title, description, category, location, event_date, secret_detail)
         VALUES (:user_id, :type, :title, :description, :category, :location, :event_date, :secret_detail)'
    );
    $statement->execute([
        'user_id' => $userId,
        'type' => $type,
        'title' => $title,
        'description' => $description,
        'category' => $category,
        'location' => $location,
        'event_date' => date('Y-m-d', strtotime('-' . $daysAgo . ' days')),
        'secret_detail' => $secretDetail,
    ]);

    return (int) $pdo->lastInsertId();
}

echo "=== Lost & Found Kampus installer ===\n\n";

$missingExtensions = [];

foreach (['pdo_mysql', 'mbstring', 'fileinfo'] as $extension) {
    if (!extension_loaded($extension)) {
        $missingExtensions[] = $extension;
    }
}

if (count($missingExtensions) > 0) {
    stop('PHP extension not active: ' . implode(', ', $missingExtensions) . '. Open C:\\xampp\\php\\php.ini, remove the ";" in front of extension=<name>, restart Apache, then run this again.');
}

if (!extension_loaded('gd')) {
    echo "WARNING: the gd extension is not active, so photo upload will not work.\n";
    echo "         Open C:\\xampp\\php\\php.ini, change ;extension=gd to extension=gd, then restart Apache.\n\n";
}

if (file_exists($projectRoot . '/.env')) {
    stop('.env already exists, so the app is already installed. Delete .env first if you really want to install again.');
}

$appUrl = rtrim(ask('App URL', 'https://localhost/' . basename($projectRoot)), '/');
$urlParts = parse_url($appUrl);

if (!is_array($urlParts) || !in_array($urlParts['scheme'] ?? '', ['http', 'https'], true) || empty($urlParts['host']) || isset($urlParts['query']) || isset($urlParts['fragment'])) {
    stop('App URL must look like https://localhost/lost-found');
}

$dbHost = ask('MySQL host', '127.0.0.1');
$dbPort = (int) ask('MySQL port', '3306');
$rootUser = ask('MySQL admin user', 'root');
$rootPassword = ask('MySQL admin password (XAMPP default is empty, just press Enter)', '');
$dbName = ask('New database name', 'lostfound');

if (preg_match('/^[A-Za-z0-9_]{1,27}$/', $dbName) !== 1) {
    stop('Database name may only contain letters, numbers, and underscore (max 27 characters).');
}

if (preg_match('/^[A-Za-z0-9.\-]+$/', $dbHost) !== 1) {
    stop('MySQL host is not valid.');
}

$adminUsername = ask('Admin username', 'admin');
$adminEmail = strtolower(ask('Admin email', 'admin@kampus.test'));
$adminPassword = ask('Admin password (press Enter to generate one)', '');
$createDemoData = strtolower(ask('Create demo accounts and sample posts for testing? (y/n)', 'y')) === 'y';

if (preg_match('/^[A-Za-z0-9_]{3,30}$/', $adminUsername) !== 1) {
    stop('Admin username must be 3-30 characters: letters, numbers, or underscore.');
}

if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
    stop('Admin email is not valid.');
}

if ($adminPassword === '') {
    $adminPassword = generatePassword();
}

$passwordError = checkPasswordPolicy($adminPassword, $adminUsername);

if ($passwordError !== null) {
    stop('Admin password rejected: ' . $passwordError);
}

try {
    $rootPdo = new PDO('mysql:host=' . $dbHost . ';port=' . $dbPort . ';charset=utf8mb4', $rootUser, $rootPassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (PDOException $e) {
    stop('Cannot connect to MySQL as "' . $rootUser . '". Is MySQL started in the XAMPP Control Panel? (' . $e->getMessage() . ')');
}

$statement = $rootPdo->prepare('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = :name');
$statement->execute(['name' => $dbName]);

if ($statement->fetch()) {
    stop('Database "' . $dbName . '" already exists. Choose another name, or drop it in phpMyAdmin first.');
}

$dbUser = $dbName . '_app';
$dbPassword = bin2hex(random_bytes(24));

try {
    $rootPdo->exec('CREATE DATABASE `' . $dbName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $rootPdo->exec('USE `' . $dbName . '`');

    $schemaSql = file_get_contents($projectRoot . '/database/schema.sql');
    $schemaSql = preg_replace('/^\s*(--.*|CREATE DATABASE.*|USE .*)$/m', '', $schemaSql);

    foreach (preg_split('/;\s*$/m', $schemaSql) as $sqlStatement) {
        if (trim($sqlStatement) !== '') {
            $rootPdo->exec($sqlStatement);
        }
    }

    foreach (['localhost', '127.0.0.1'] as $userHost) {
        $rootPdo->exec("CREATE USER IF NOT EXISTS '{$dbUser}'@'{$userHost}' IDENTIFIED BY '{$dbPassword}'");
        $rootPdo->exec("ALTER USER '{$dbUser}'@'{$userHost}' IDENTIFIED BY '{$dbPassword}'");
        $rootPdo->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON `{$dbName}`.* TO '{$dbUser}'@'{$userHost}'");
    }
    $rootPdo->exec('FLUSH PRIVILEGES');
} catch (PDOException $e) {
    stop('Database setup failed: ' . $e->getMessage() . "\nDrop database \"{$dbName}\" in phpMyAdmin, then run this again.");
}

$envContent = "# Created by setup/install.php. Never commit or share this file.\n"
    . "APP_NAME=\"Lost & Found Kampus\"\n"
    . "APP_URL={$appUrl}\n"
    . "APP_TIMEZONE=Asia/Jakarta\n\n"
    . "DB_HOST={$dbHost}\n"
    . "DB_PORT={$dbPort}\n"
    . "DB_NAME={$dbName}\n"
    . "DB_USER={$dbUser}\n"
    . "DB_PASS={$dbPassword}\n";
file_put_contents($projectRoot . '/.env', $envContent);

foreach (['uploads', 'logs', 'sessions'] as $storageFolder) {
    if (!is_dir($projectRoot . '/storage/' . $storageFolder)) {
        mkdir($projectRoot . '/storage/' . $storageFolder, 0755, true);
    }
}

require_once $projectRoot . '/includes/config.php';
require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/conversation.php';

createAccount($pdo, $adminUsername, $adminEmail, 'Admin Kampus', $adminPassword, 'admin');
$createdAccounts = [[$adminUsername, $adminPassword, 'admin']];

if ($createDemoData) {
    $finderPassword = generatePassword();
    $ownerPassword = generatePassword();
    $finderId = createAccount($pdo, 'andi', 'andi@kampus.test', 'Andi Pratama', $finderPassword, 'user');
    $ownerId = createAccount($pdo, 'sinta', 'sinta@kampus.test', 'Sinta Maharani', $ownerPassword, 'user');
    $createdAccounts[] = ['andi', $finderPassword, 'user demo: penemu dompet'];
    $createdAccounts[] = ['sinta', $ownerPassword, 'user demo: sudah mengajukan klaim dompet'];

    $walletPostId = createPost($pdo, $finderId, 'found', 'Dompet kulit cokelat', 'dompet_tas', 'Kantin Gedung A lantai 1', 1,
        "Ditemukan di meja kantin sekitar jam 12 siang.\nSekarang saya simpan, bisa diambil setelah klaim diverifikasi.",
        'Ada kartu perpustakaan atas nama S. Maharani dan stiker kucing di dalam');
    createPost($pdo, $ownerId, 'lost', 'Kunci motor Honda dengan gantungan beruang', 'kunci', 'Parkiran motor Gedung B', 2,
        'Hilang antara jam 8 sampai 10 pagi. Gantungannya boneka beruang kecil warna cokelat.',
        'Ada 3 kunci: motor, rumah, dan loker kampus');
    createPost($pdo, $finderId, 'found', 'Botol minum biru', 'botol', 'Perpustakaan lantai 3', 3,
        'Tertinggal di meja baca dekat jendela. Saya titipkan di meja petugas perpustakaan.', '');
    createPost($pdo, $ownerId, 'lost', 'Kalkulator Casio fx-991', 'buku', 'Ruang kelas 402', 4,
        'Kalkulator ilmiah warna abu-abu, ada nama di bagian belakang.', 'Nama yang ditulis di belakang: SINTA M.');

    $statement = $pdo->prepare('INSERT INTO comments (post_id, user_id, body) VALUES (:post_id, :user_id, :body)');
    $statement->execute(['post_id' => $walletPostId, 'user_id' => $ownerId, 'body' => 'Sepertinya itu dompet saya, saya ajukan klaim lewat pesan ya.']);

    $statement = $pdo->prepare("INSERT INTO conversations (post_id, starter_id, owner_id, is_claim, claim_status) VALUES (:post_id, :starter_id, :owner_id, 1, 'pending')");
    $statement->execute(['post_id' => $walletPostId, 'starter_id' => $ownerId, 'owner_id' => $finderId]);
    $conversation = ['id' => (int) $pdo->lastInsertId(), 'starter_id' => $ownerId];
    addMessage($conversation, $ownerId, 'Itu dompet saya. Di dalamnya ada kartu perpustakaan atas nama Sinta Maharani dan stiker kucing.');
}

echo "\n=== Installation finished ===\n\n";
echo "Open: {$appUrl}\n";

if ($urlParts['scheme'] === 'https') {
    echo "The browser warns about the XAMPP self-signed certificate once; choose Advanced > Continue.\n";
    echo "If the https address does not open at all, change APP_URL in .env to http://" . $urlParts['host'] . ($urlParts['path'] ?? '') . "\n";
}

echo "\nAccounts (save these passwords now, they are only stored as hashes):\n";

foreach ($createdAccounts as $account) {
    echo '  ' . str_pad($account[0], 8) . ' ' . str_pad($account[1], 26) . ' (' . $account[2] . ")\n";
}

echo "\n";
