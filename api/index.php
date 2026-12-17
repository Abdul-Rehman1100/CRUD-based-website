<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once dirname(__DIR__) . '/lib/auth.php';

function respond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function requestBody(): array
{
    try {
        $body = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        respond(400, ['message' => 'The request body must be valid JSON.']);
    }

    if (!is_array($body)) {
        respond(400, ['message' => 'The request body must be a JSON object.']);
    }

    return $body;
}

function studentFields(array $input): array
{
    $limits = [
        'student_id' => 20,
        'full_name' => 100,
        'email' => 100,
        'phone' => 20,
        'dob' => 10,
        'gender' => 15,
        'department' => 50,
        'semester' => 20,
        'gpa' => 5,
        'status' => 20,
    ];
    $fields = [];

    foreach ($limits as $field => $limit) {
        if (!isset($input[$field]) || !is_scalar($input[$field])) {
            respond(422, ['message' => 'All student fields are required.']);
        }

        $value = trim((string) $input[$field]);
        $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
        if ($value === '' || $length > $limit) {
            respond(422, ['message' => ucfirst(str_replace('_', ' ', $field)) . ' is required and must be no more than ' . $limit . ' characters.']);
        }
        $fields[$field] = $value;
    }

    if (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
        respond(422, ['message' => 'Enter a valid email address.']);
    }

    $date = DateTime::createFromFormat('!Y-m-d', $fields['dob']);
    if (!$date || $date->format('Y-m-d') !== $fields['dob']) {
        respond(422, ['message' => 'Enter a valid date of birth.']);
    }

    $allowed = [
        'gender' => ['Female', 'Male', 'Non-binary'],
        'department' => ['Computer Science', 'Business', 'Engineering', 'Mathematics', 'Biology'],
        'semester' => ['1st', '2nd', '3rd', '4th', '5th', '6th', '7th', '8th'],
        'status' => ['Active', 'On Leave', 'Graduated'],
    ];
    foreach ($allowed as $field => $values) {
        if (!in_array($fields[$field], $values, true)) {
            respond(422, ['message' => 'Choose a valid ' . str_replace('_', ' ', $field) . '.']);
        }
    }

    if (!is_numeric($fields['gpa']) || !is_finite((float) $fields['gpa']) || (float) $fields['gpa'] < 0 || (float) $fields['gpa'] > 4) {
        respond(422, ['message' => 'GPA must be a number from 0.00 to 4.00.']);
    }
    $fields['gpa'] = number_format((float) $fields['gpa'], 2, '.', '');

    return $fields;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true)) {
    header('Allow: GET, POST, PUT, DELETE');
    respond(405, ['message' => 'This request method is not supported.']);
}

if ($method !== 'GET') {
    $authConfig = authConfiguration();
    $authSession = authCurrentSession($authConfig);
    if ($authSession === null) {
        authRespond(401, ['message' => 'Please sign in to access student records.']);
    }
    authRequireCsrf($authSession);
}

$isVercel = getenv('VERCEL') === '1';
try {
    $pdoOptions = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $databaseUrl = getenv('DATABASE_URL');
    $usesPostgres = $databaseUrl !== false && $databaseUrl !== '';

    if ($usesPostgres) {
        $parts = parse_url($databaseUrl);
        $scheme = is_array($parts) ? strtolower($parts['scheme'] ?? '') : '';
        $host = is_array($parts) ? ($parts['host'] ?? '') : '';
        $database = is_array($parts) ? rawurldecode(ltrim($parts['path'] ?? '', '/')) : '';
        $username = is_array($parts) ? rawurldecode($parts['user'] ?? '') : '';
        $password = is_array($parts) ? rawurldecode($parts['pass'] ?? '') : '';
        $port = is_array($parts) ? ($parts['port'] ?? 5432) : 5432;

        if (
            !in_array($scheme, ['postgres', 'postgresql'], true)
            || $host === ''
            || $database === ''
            || $username === ''
            || $password === ''
            || !is_int($port)
            || $port < 1
            || $port > 65535
            || strpbrk($host . $database, ";\r\n") !== false
        ) {
            error_log('Student CRUD received an invalid PostgreSQL DATABASE_URL.');
            respond(500, ['message' => 'The DATABASE_URL setting is not a valid PostgreSQL connection URL.']);
        }

        if (!in_array('pgsql', PDO::getAvailableDrivers(), true)) {
            error_log('Student CRUD requires the PDO PostgreSQL driver (pdo_pgsql).');
            respond(500, ['message' => 'The server is missing the PDO PostgreSQL driver required to connect to Neon.']);
        }

        $dsn = 'pgsql:host=' . $host . ';port=' . $port . ';dbname=' . $database . ';sslmode=require';
        $pdo = new PDO($dsn, $username, $password, $pdoOptions);
    } else {
        if ($isVercel) {
            error_log('Student CRUD is missing the Neon DATABASE_URL environment variable.');
            respond(500, ['message' => 'Database is not configured. Add the Neon DATABASE_URL variable to the Vercel project.']);
        }

        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '3307';
        $database = getenv('DB_NAME') ?: 'crud-based-website';
        $username = getenv('DB_USER') ?: 'root';
        $password = getenv('DB_PASS');
        $password = $password === false ? '' : $password;

        if (!in_array('mysql', PDO::getAvailableDrivers(), true)) {
            error_log('Student CRUD requires the PDO MySQL driver (pdo_mysql) for local development.');
            respond(500, ['message' => 'The server is missing the PDO MySQL driver required for the local database.']);
        }

        $sslCa = getenv('DB_SSL_CA');
        if ($sslCa && defined('PDO::MYSQL_ATTR_SSL_CA')) {
            $pdoOptions[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
        }

        $dsn = 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $database . ';charset=utf8mb4';
        $pdo = new PDO($dsn, $username, $password, $pdoOptions);
    }
} catch (PDOException $exception) {
    error_log('Student CRUD database connection failed: ' . $exception->getMessage());
    respond(500, ['message' => 'Could not connect to the student database. Check the database settings and make sure the database is available.']);
}

$columns = 'id, student_id, full_name, email, phone, dob, gender, department, semester, gpa, status';

if ($method === 'GET') {
    try {
        $statement = $pdo->query('SELECT ' . $columns . ' FROM students ORDER BY id DESC');
        respond(200, ['data' => $statement->fetchAll()]);
    } catch (PDOException $exception) {
        error_log('Student CRUD list query failed: ' . $exception->getMessage());
        respond(500, ['message' => 'Could not load student records. Check that the students table exists.']);
    }
}

if ($method === 'POST' || $method === 'PUT') {
    $input = requestBody();
    $fields = studentFields($input);

    try {
        $studentIdQuery = 'SELECT id FROM students WHERE student_id = :student_id';
        $studentIdParams = [':student_id' => $fields['student_id']];

        if ($method === 'PUT') {
            $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false || $id === null || $id < 1) {
                respond(422, ['message' => 'A valid student record ID is required for updates.']);
            }
            $studentIdQuery .= ' AND id <> :id';
            $studentIdParams[':id'] = $id;
        }

        $duplicateCheck = $pdo->prepare($studentIdQuery);
        $duplicateCheck->execute($studentIdParams);
        if ($duplicateCheck->fetch()) {
            respond(409, ['message' => 'That Student ID is already in use.']);
        }

        if ($method === 'POST') {
            $insertSql = 'INSERT INTO students (student_id, full_name, email, phone, dob, gender, department, semester, gpa, status)
                 VALUES (:student_id, :full_name, :email, :phone, :dob, :gender, :department, :semester, :gpa, :status)';
            if ($usesPostgres) {
                $insertSql .= ' RETURNING id';
            }
            $statement = $pdo->prepare($insertSql);
            $statement->execute($fields);
            $id = $usesPostgres ? (int) $statement->fetchColumn() : (int) $pdo->lastInsertId();
        } else {
            $statement = $pdo->prepare(
                'UPDATE students
                 SET student_id = :student_id, full_name = :full_name, email = :email, phone = :phone,
                     dob = :dob, gender = :gender, department = :department, semester = :semester,
                     gpa = :gpa, status = :status
                 WHERE id = :id'
            );
            $fields['id'] = $id;
            $statement->execute($fields);
            if ($statement->rowCount() === 0) {
                $exists = $pdo->prepare('SELECT id FROM students WHERE id = :id');
                $exists->execute([':id' => $id]);
                if (!$exists->fetch()) {
                    respond(404, ['message' => 'Student record not found.']);
                }
            }
        }

        $select = $pdo->prepare('SELECT ' . $columns . ' FROM students WHERE id = :id');
        $select->execute([':id' => $id]);
        $student = $select->fetch();
        if (!$student) {
            respond(500, ['message' => 'The student was saved but could not be loaded again.']);
        }
        respond($method === 'POST' ? 201 : 200, ['data' => $student]);
    } catch (PDOException $exception) {
        error_log('Student CRUD save failed: ' . $exception->getMessage());
        respond(500, ['message' => 'Could not save the student record.']);
    }
}

if ($method === 'DELETE') {
    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id < 1) {
        respond(422, ['message' => 'A valid student record ID is required for deletion.']);
    }

    try {
        $statement = $pdo->prepare('DELETE FROM students WHERE id = :id');
        $statement->execute([':id' => $id]);
        if ($statement->rowCount() === 0) {
            respond(404, ['message' => 'Student record not found.']);
        }
        respond(200, ['message' => 'Student record deleted.']);
    } catch (PDOException $exception) {
        error_log('Student CRUD delete failed: ' . $exception->getMessage());
        respond(500, ['message' => 'Could not delete the student record.']);
    }
}
