<?php
/**
 * Online Student Registration Portal - API Key Protected JSON Endpoint
 * Accepts POST requests (multipart/form-data or application/json) authenticated
 * via the X-API-Key header (or Authorization: Bearer <key>) and returns JSON.
 */

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Method Not Allowed. Send a POST request with an X-API-Key header.'
    ]);
    exit;
}

// 1. Check server API key configuration (loaded from local .env or environment)
$configuredApiKey = getConfiguredApiKey();
if ($configuredApiKey === '' || $configuredApiKey === 'your-secret-api-key-here') {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Server API key is not configured. Copy .env.example to .env and set REGISTRATION_API_KEY.'
    ]);
    exit;
}

// 2. Verify client API key
$providedApiKey = extractClientApiKey();
if (!verifyApiKey($providedApiKey, $configuredApiKey)) {
    http_response_code(401);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Unauthorized: Missing or invalid API key.'
    ]);
    exit;
}

// 3. Parse either JSON body or standard form POST data
$inputData = $_POST;
$contentType = isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : '';
if (stripos($contentType, 'application/json') !== false) {
    $rawBody = file_get_contents('php://input');
    $decoded = json_decode($rawBody, true);
    if (!is_array($decoded)) {
        http_response_code(400);
        echo json_encode([
            'status'  => 'error',
            'message' => 'Invalid JSON request body.'
        ]);
        exit;
    }
    $inputData = $decoded;
}

// 4. Validate student details and optional profile photo
$validation = validateStudentSubmission($inputData);
$student = $validation['student'];
$errors = $validation['errors'];

$photoResult = handleProfilePhotoUpload('profile_photo');
if (!empty($photoResult['errors'])) {
    $errors = array_merge($errors, $photoResult['errors']);
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Validation failed.',
        'errors'  => $errors
    ]);
    exit;
}

// 5. Return formatted JSON confirmation with generated Registration Token
$registrationToken = generateRegistrationToken();
$dobParsed = DateTime::createFromFormat('Y-m-d', $student['dob']);

http_response_code(201);
echo json_encode([
    'status'             => 'success',
    'message'            => 'Student registration processed via authenticated API.',
    'registration_token' => $registrationToken,
    'registered_at'      => date('d M Y, h:i A'),
    'student'            => [
        'full_name'     => $student['full_name'],
        'dob'           => $dobParsed ? $dobParsed->format('d M Y') : $student['dob'],
        'gender'        => $student['gender'],
        'email'         => $student['email'],
        'mobile'        => $student['mobile'],
        'address'       => $student['address'],
        'usn'           => $student['usn'],
        'college_name'  => $student['college_name'],
        'course'        => $student['course'],
        'department'    => $student['department'],
        'semester'      => $student['semester'],
        'academic_year' => $student['academic_year'],
        'skills'        => parseCommaList($student['skills']),
        'hobbies'       => parseCommaList($student['hobbies']),
        'photo_uploaded'=> $photoResult['photoSrc'] !== null
    ]
], JSON_PRETTY_PRINT);
