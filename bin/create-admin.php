<?php
declare(strict_types=1);

/**
 * Securely creates the initial ICT administrator account.
 * Usage: php bin/create-admin.php
 * Prompts for username, name and password (input hidden where supported).
 * The password is hashed with password_hash(); nothing is echoed or logged.
 */

if (PHP_SAPI !== 'cli') {
    exit("CLI only.\n");
}
$config = require dirname(__DIR__) . '/app/bootstrap.php';
$db = new App\Core\Database($config['db']);

function ask(string $q): string
{
    echo $q;
    return trim((string) fgets(STDIN));
}

function ask_hidden(string $q): string
{
    echo $q;
    $tty = stream_isatty(STDIN);
    if ($tty && DIRECTORY_SEPARATOR === '/') {
        shell_exec('stty -echo');
    }
    $v = trim((string) fgets(STDIN));
    if ($tty && DIRECTORY_SEPARATOR === '/') {
        shell_exec('stty echo');
    }
    echo "\n";
    return $v;
}

$username = strtolower(ask('Admin username: '));
if (!preg_match('/^[a-z][a-z0-9._-]{2,63}$/', $username)) {
    fwrite(STDERR, "Username must be 3-64 chars: letters, digits, dot, dash, underscore; start with a letter.\n");
    exit(1);
}
if ($db->value('SELECT 1 FROM users WHERE username = ?', [$username])) {
    fwrite(STDERR, "That username already exists.\n");
    exit(1);
}
$first = ask('First name: ') ?: 'ICT';
$last  = ask('Last name: ') ?: 'Administrator';
$pass  = ask_hidden('Password (min 10 chars, letters and digits): ');
$pass2 = ask_hidden('Confirm password: ');

$err = App\Services\AuthService::passwordProblem($pass);
if ($err) {
    fwrite(STDERR, $err . "\n");
    exit(1);
}
if (!hash_equals($pass, $pass2)) {
    fwrite(STDERR, "Passwords do not match.\n");
    exit(1);
}

$id = $db->insert(
    'INSERT INTO users (username, password_hash, role, first_name, last_name, is_active, must_change_password)
     VALUES (?, ?, "admin", ?, ?, 1, 0)',
    [$username, App\Services\AuthService::hash($pass), $first, $last]
);
$db->exec(
    'INSERT INTO audit_logs (actor_id, action, entity_type, entity_id, after_json) VALUES (NULL, "user.create_admin_cli", "user", ?, ?)',
    [$id, json_encode(['username' => $username, 'role' => 'admin'])]
);
echo "Administrator '$username' created (user_id $id).\n";
