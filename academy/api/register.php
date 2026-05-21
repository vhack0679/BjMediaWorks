<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
$debugMode = (getenv('ACADEMY_DEBUG') ?: '0') === '1';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

if (isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 10_240) {
    http_response_code(413);
    echo json_encode(['error' => 'Request payload too large']);
    exit;
}

try {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $allowedOrigin = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? '');
        if (!hash_equals($allowedOrigin, $origin)) {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden origin']);
            exit;
        }
    }

    $rawBody = file_get_contents('php://input');
    if ($rawBody === false || $rawBody === '') {
        throw new RuntimeException('Empty request body');
    }

    $payload = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($payload)) {
        throw new RuntimeException('Invalid request data');
    }

    $firstName = trim((string)($payload['firstName'] ?? ''));
    $lastName = trim((string)($payload['lastName'] ?? ''));
    $gender = trim((string)($payload['gender'] ?? ''));
    $mobile = preg_replace('/\D+/', '', (string)($payload['mobile'] ?? '')) ?? '';
    $email = strtolower(trim((string)($payload['email'] ?? '')));
    $city = trim((string)($payload['city'] ?? ''));
    $educationQualification = trim((string)($payload['educationQualification'] ?? ''));

    if ($firstName === '' || mb_strlen($firstName) > 80) {
        throw new InvalidArgumentException('Invalid first name');
    }
    if ($lastName === '' || mb_strlen($lastName) > 80) {
        throw new InvalidArgumentException('Invalid last name');
    }
    if (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
        throw new InvalidArgumentException('Invalid gender');
    }
    if (!preg_match('/^\d{10}$/', $mobile)) {
        throw new InvalidArgumentException('Mobile must contain exactly 10 digits');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Invalid email format');
    }
    if (!preg_match('/@(gmail\.com|outlook\.com)$/i', $email)) {
        throw new InvalidArgumentException('Email must end with @gmail.com or @outlook.com');
    }
    if ($city === '' || mb_strlen($city) > 120) {
        throw new InvalidArgumentException('Invalid city');
    }
    if ($educationQualification === '' || mb_strlen($educationQualification) > 180) {
        throw new InvalidArgumentException('Invalid education qualification');
    }

    $config = require __DIR__ . '/config.php';
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $config['db_host'],
        $config['db_port'],
        $config['db_name']
    );

    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $ipRaw = $_SERVER['REMOTE_ADDR'] ?? '';
    $ipBinary = @inet_pton($ipRaw);
    if ($ipBinary === false) {
        $ipBinary = null;
    }
    $userAgent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

    // Basic abuse protection: max 5 submissions in 10 minutes by same IP or email.
    $rateStmt = $pdo->prepare(
        'SELECT COUNT(*) AS attempt_count
         FROM academy_registrations
         WHERE created_at >= (UTC_TIMESTAMP() - INTERVAL 10 MINUTE)
           AND (email = :email OR ip_address = :ip)'
    );
    $rateStmt->bindValue(':email', $email, PDO::PARAM_STR);
    $rateStmt->bindValue(':ip', $ipBinary, $ipBinary === null ? PDO::PARAM_NULL : PDO::PARAM_LOB);
    $rateStmt->execute();
    $attemptCount = (int)$rateStmt->fetchColumn();
    if ($attemptCount >= 5) {
        http_response_code(429);
        echo json_encode(['error' => 'Too many attempts. Please try again later.']);
        exit;
    }

    // Duplicate protection: block re-submission of the same exact details.
    $duplicateStmt = $pdo->prepare(
        'SELECT id
         FROM academy_registrations
         WHERE first_name = :first_name
           AND last_name = :last_name
           AND gender = :gender
           AND mobile = :mobile
           AND email = :email
           AND city = :city
           AND education_qualification = :education_qualification
         LIMIT 1'
    );
    $duplicateStmt->bindValue(':first_name', $firstName, PDO::PARAM_STR);
    $duplicateStmt->bindValue(':last_name', $lastName, PDO::PARAM_STR);
    $duplicateStmt->bindValue(':gender', $gender, PDO::PARAM_STR);
    $duplicateStmt->bindValue(':mobile', $mobile, PDO::PARAM_STR);
    $duplicateStmt->bindValue(':email', $email, PDO::PARAM_STR);
    $duplicateStmt->bindValue(':city', $city, PDO::PARAM_STR);
    $duplicateStmt->bindValue(':education_qualification', $educationQualification, PDO::PARAM_STR);
    $duplicateStmt->execute();
    if ($duplicateStmt->fetchColumn() !== false) {
        http_response_code(409);
        echo json_encode(['error' => 'This registration already exists. Duplicate submission is not allowed.']);
        exit;
    }

    $insertStmt = $pdo->prepare(
        'INSERT INTO academy_registrations
        (first_name, last_name, gender, mobile, email, city, education_qualification, ip_address, user_agent)
        VALUES
        (:first_name, :last_name, :gender, :mobile, :email, :city, :education_qualification, :ip_address, :user_agent)'
    );

    $insertStmt->bindValue(':first_name', $firstName, PDO::PARAM_STR);
    $insertStmt->bindValue(':last_name', $lastName, PDO::PARAM_STR);
    $insertStmt->bindValue(':gender', $gender, PDO::PARAM_STR);
    $insertStmt->bindValue(':mobile', $mobile, PDO::PARAM_STR);
    $insertStmt->bindValue(':email', $email, PDO::PARAM_STR);
    $insertStmt->bindValue(':city', $city, PDO::PARAM_STR);
    $insertStmt->bindValue(':education_qualification', $educationQualification, PDO::PARAM_STR);
    $insertStmt->bindValue(':ip_address', $ipBinary, $ipBinary === null ? PDO::PARAM_NULL : PDO::PARAM_LOB);
    $insertStmt->bindValue(':user_agent', $userAgent, PDO::PARAM_STR);
    $insertStmt->execute();

    echo json_encode([
        'success' => true,
        'message' => 'Registration submitted successfully.',
    ]);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['error' => $e->getMessage()]);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON payload']);
} catch (PDOException $e) {
    // Keep response generic; write exact DB failure to server logs for debugging.
    error_log('academy register PDO error: ' . $e->getMessage());
    http_response_code(500);
    $message = 'Database error. Verify DB credentials and table import.';
    if ($debugMode) {
        $message .= ' ' . $e->getMessage();
    }
    echo json_encode(['error' => $message]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request']);
}
