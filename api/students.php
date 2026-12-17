<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/helpers.php';
require_once dirname(__DIR__) . '/lib/auth.php';
require_once dirname(__DIR__) . '/lib/db.php';

/*
 * Students REST API
 *   GET    api/students.php          -> list all rows (public, used by index.html)
 *   POST   api/students.php          -> create row   (admin)
 *   PUT    api/students.php          -> update row   (admin, body includes "id")
 *   DELETE api/students.php?id=123   -> delete row   (admin)
 */

const STUDENT_COLUMNS = "id, student_id, full_name, email, phone, to_char(dob, 'YYYY-MM-DD') AS dob,
    gender, department, semester, gpa::text AS gpa, status, photo";

function validateStudent(array $input): array
{
    $limits = [
        'student_id' => 20, 'full_name' => 100, 'email' => 100, 'phone' => 20, 'dob' => 10,
        'gender' => 15, 'department' => 50, 'semester' => 20, 'gpa' => 5, 'status' => 20,
    ];
    $fields = [];
    foreach ($limits as $field => $limit) {
        if (!isset($input[$field]) || !is_scalar($input[$field])) {
            respond(422, ['message' => 'All 10 student fields are required.']);
        }
        $value = trim((string) $input[$field]);
        if ($value === '' || mb_strlen($value, 'UTF-8') > $limit) {
            respond(422, ['message' => ucfirst(str_replace('_', ' ', $field)) . " is required and must be at most {$limit} characters."]);
        }
        $fields[$field] = $value;
    }

    if (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
        respond(422, ['message' => 'Enter a valid email address.']);
    }
    if (!preg_match('/^[0-9+\-()\s]{7,20}$/', $fields['phone'])) {
        respond(422, ['message' => 'Enter a valid phone number.']);
    }
    $date = DateTime::createFromFormat('!Y-m-d', $fields['dob']);
    if (!$date || $date->format('Y-m-d') !== $fields['dob'] || $date > new DateTime('today')) {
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
            respond(422, ['message' => "Choose a valid {$field}."]);
        }
    }

    if (!is_numeric($fields['gpa']) || (float) $fields['gpa'] < 0 || (float) $fields['gpa'] > 4) {
        respond(422, ['message' => 'GPA must be a number from 0.00 to 4.00.']);
    }
    $fields['gpa'] = number_format((float) $fields['gpa'], 2, '.', '');

    // Optional student photo stored as a compressed base64 data URL.
    $photo = $input['photo'] ?? '';
    if (!is_string($photo)) {
        respond(422, ['message' => 'Invalid student photo.']);
    }
    $photo = trim($photo);
    if ($photo !== '') {
        if (strlen($photo) > 524288) {
            respond(422, ['message' => 'Student photo is too large. Please choose a smaller image.']);
        }
        if (!preg_match('/^data:image\/(jpeg|jpg|png|webp|gif);base64,[A-Za-z0-9+\/=]+$/', $photo)) {
            respond(422, ['message' => 'Student photo must be a valid JPG, PNG, WebP, or GIF image.']);
        }
    }
    $fields['photo'] = $photo;

    return $fields;
}

function validId($value): int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        respond(422, ['message' => 'A valid record ID is required.']);
    }
    return $id;
}

function studentIdTaken(PDO $pdo, string $studentId, int $exceptId = 0): bool
{
    $statement = $pdo->prepare('SELECT 1 FROM students WHERE student_id = :student_id AND id <> :id');
    $statement->execute([':student_id' => $studentId, ':id' => $exceptId]);
    return (bool) $statement->fetchColumn();
}

$method = allowMethods(['GET', 'POST', 'PUT', 'DELETE']);

// Reading is public. Every change requires the admin session + CSRF token.
if ($method !== 'GET') {
    requireAdmin();
}

// Validate input before opening a database connection.
$input = [];
$fields = [];
if ($method === 'POST' || $method === 'PUT') {
    $input = requestBody();
    $fields = validateStudent($input);
}

$pdo = db();

try {
    if ($method === 'GET') {
        $rows = $pdo->query('SELECT ' . STUDENT_COLUMNS . ' FROM students ORDER BY id DESC')->fetchAll();
        respond(200, ['data' => $rows]);
    }

    if ($method === 'DELETE') {
        $statement = $pdo->prepare('DELETE FROM students WHERE id = :id');
        $statement->execute([':id' => validId($_GET['id'] ?? null)]);
        if ($statement->rowCount() === 0) {
            respond(404, ['message' => 'Student record not found.']);
        }
        respond(200, ['message' => 'Student record deleted.']);
    }

    if ($method === 'POST') {
        if (studentIdTaken($pdo, $fields['student_id'])) {
            respond(409, ['message' => 'That Student ID is already in use.']);
        }
        $statement = $pdo->prepare(
            'INSERT INTO students (student_id, full_name, email, phone, dob, gender, department, semester, gpa, status, photo)
             VALUES (:student_id, :full_name, :email, :phone, :dob, :gender, :department, :semester, :gpa, :status, :photo)
             RETURNING ' . STUDENT_COLUMNS
        );
        $statement->execute($fields);
        respond(201, ['data' => $statement->fetch()]);
    }

    // PUT
    $id = validId($input['id'] ?? null);
    if (studentIdTaken($pdo, $fields['student_id'], $id)) {
        respond(409, ['message' => 'That Student ID is already in use.']);
    }
    $fields['id'] = $id;
    $statement = $pdo->prepare(
        'UPDATE students
            SET student_id = :student_id, full_name = :full_name, email = :email, phone = :phone, dob = :dob,
                gender = :gender, department = :department, semester = :semester, gpa = :gpa, status = :status,
                photo = :photo
          WHERE id = :id
          RETURNING ' . STUDENT_COLUMNS
    );
    $statement->execute($fields);
    $row = $statement->fetch();
    if (!$row) {
        respond(404, ['message' => 'Student record not found.']);
    }
    respond(200, ['data' => $row]);
} catch (PDOException $exception) {
    if ($exception->getCode() === '23505') {
        respond(409, ['message' => 'That Student ID is already in use.']);
    }
    error_log('Students API error: ' . $exception->getMessage());
    respond(500, ['message' => 'A database error occurred. Please try again.']);
}
