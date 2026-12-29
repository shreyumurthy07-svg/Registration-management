<?php
/**
 * Online Student Registration Portal - Shared Configuration, Security & Helpers
 * Loads environment variables from local .env (untracked), verifies API keys,
 * and provides shared validation, sanitization, and upload helpers.
 */

/**
 * Load KEY=VALUE pairs from a local .env file if it exists.
 */
function loadEnvFile($envPath) {
    if (!is_file($envPath) || !is_readable($envPath)) {
        return [];
    }

    $vars = [];
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return [];
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || strpos($trimmed, '#') === 0) {
            continue;
        }
        $parts = explode('=', $trimmed, 2);
        if (count($parts) === 2) {
            $key = trim($parts[0]);
            $val = trim($parts[1]);
            // Strip matching surrounding quotes if present
            if (strlen($val) >= 2 && (
                ($val[0] === '"' && $val[strlen($val) - 1] === '"') ||
                ($val[0] === "'" && $val[strlen($val) - 1] === "'")
            )) {
                $val = substr($val, 1, -1);
            }
            if ($key !== '') {
                $vars[$key] = $val;
            }
        }
    }

    return $vars;
}

/**
 * Retrieve the configured server API key from environment or local .env file.
 */
function getConfiguredApiKey() {
    $envKey = getenv('REGISTRATION_API_KEY');
    if (is_string($envKey) && trim($envKey) !== '') {
        return trim($envKey);
    }

    $envVars = loadEnvFile(__DIR__ . '/.env');
    if (isset($envVars['REGISTRATION_API_KEY']) && trim($envVars['REGISTRATION_API_KEY']) !== '') {
        return trim($envVars['REGISTRATION_API_KEY']);
    }

    return '';
}

/**
 * Extract the API key sent by the client from headers or request payload.
 */
function extractClientApiKey() {
    if (isset($_SERVER['HTTP_X_API_KEY'])) {
        return trim((string)$_SERVER['HTTP_X_API_KEY']);
    }

    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $auth = trim((string)$_SERVER['HTTP_AUTHORIZATION']);
        if (stripos($auth, 'Bearer ') === 0) {
            return trim(substr($auth, 7));
        }
    }

    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        if (is_array($headers)) {
            foreach ($headers as $name => $value) {
                if (strcasecmp($name, 'X-API-Key') === 0) {
                    return trim((string)$value);
                }
                if (strcasecmp($name, 'Authorization') === 0 && stripos(trim((string)$value), 'Bearer ') === 0) {
                    return trim(substr(trim((string)$value), 7));
                }
            }
        }
    }

    if (isset($_POST['api_key'])) {
        return trim((string)$_POST['api_key']);
    }

    return '';
}

/**
 * Compare client API key with server API key in constant time.
 */
function verifyApiKey($providedKey, $configuredKey) {
    if ($configuredKey === '' || $providedKey === '') {
        return false;
    }
    return hash_equals($configuredKey, $providedKey);
}

/**
 * Generate a unique Registration Verification Token for each completed registration.
 */
function generateRegistrationToken() {
    return 'REG-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
}

/**
 * Trim whitespace from string input.
 */
function sanitizeInput($value) {
    return is_string($value) ? trim($value) : '';
}

/**
 * Safely escape text for HTML output to prevent XSS attacks.
 */
function escapeHtml($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generate student initials (up to 2 letters) for fallback avatar.
 */
function getInitials($fullName) {
    $parts = preg_split('/\s+/', trim($fullName));
    $initials = '';
    $count = 0;
    foreach ($parts as $part) {
        if ($part !== '') {
            if (function_exists('mb_substr') && function_exists('mb_strtoupper')) {
                $initials .= mb_strtoupper(mb_substr($part, 0, 1, 'UTF-8'), 'UTF-8');
            } else {
                $initials .= strtoupper(substr($part, 0, 1));
            }
            $count++;
            if ($count >= 2) {
                break;
            }
        }
    }
    return $initials !== '' ? $initials : 'ST';
}

/**
 * Split comma-separated optional items (skills/hobbies) into clean non-empty tags.
 */
function parseCommaList($text) {
    if ($text === '') {
        return [];
    }
    $items = explode(',', $text);
    $clean = [];
    foreach ($items as $item) {
        $trimmed = trim($item);
        if ($trimmed !== '') {
            $clean[] = $trimmed;
        }
    }
    return $clean;
}

/**
 * Collect, sanitize, and validate student registration fields from an associative array.
 * Returns ['student' => array, 'errors' => array].
 */
function validateStudentSubmission(array $source) {
    $student = [
        'full_name'     => '',
        'dob'           => '',
        'gender'        => '',
        'email'         => '',
        'mobile'        => '',
        'address'       => '',
        'usn'           => '',
        'college_name'  => '',
        'course'        => '',
        'department'    => '',
        'semester'      => '',
        'academic_year' => '',
        'skills'        => '',
        'hobbies'       => ''
    ];

    foreach ($student as $key => $default) {
        $student[$key] = isset($source[$key]) ? sanitizeInput($source[$key]) : '';
    }

    $errors = [];

    if ($student['full_name'] === '' || !preg_match('/^\p{L}[\p{L}\s.\'-]{1,99}$/u', $student['full_name'])) {
        $errors[] = 'Please provide a valid Full Name.';
    }

    if ($student['dob'] === '') {
        $errors[] = 'Date of Birth is required.';
    } else {
        $dobObj = DateTime::createFromFormat('Y-m-d', $student['dob']);
        $today = new DateTime('today');
        if (!$dobObj || $dobObj->format('Y-m-d') !== $student['dob'] || $dobObj >= $today) {
            $errors[] = 'Please provide a valid Date of Birth in the past.';
        }
    }

    $allowedGenders = ['Male', 'Female', 'Other'];
    if (!in_array($student['gender'], $allowedGenders, true)) {
        $errors[] = 'Please select a valid Gender.';
    }

    if ($student['email'] === '' || !filter_var($student['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please provide a valid Email Address.';
    }

    $mobileDigits = preg_replace('/[\s()-]/', '', $student['mobile']);
    if ($student['mobile'] === '' || !preg_match('/^\+?\d{10,15}$/', $mobileDigits)) {
        $errors[] = 'Please provide a valid Mobile Number (10 to 15 digits).';
    }

    if (strlen($student['address']) < 5) {
        $errors[] = 'Please provide a complete Residential Address.';
    }

    if (!preg_match('/^[A-Za-z0-9\-\/]{4,25}$/', $student['usn'])) {
        $errors[] = 'Please provide a valid USN / Registration Number.';
    }

    if (strlen($student['college_name']) < 2) {
        $errors[] = 'College Name is required.';
    }

    if ($student['course'] === '') {
        $errors[] = 'Course is required.';
    }

    if ($student['department'] === '') {
        $errors[] = 'Department is required.';
    }

    if ($student['semester'] === '') {
        $errors[] = 'Current Semester is required.';
    }

    if ($student['academic_year'] === '') {
        $errors[] = 'Academic Year is required.';
    }

    return [
        'student' => $student,
        'errors'  => $errors
    ];
}

/**
 * Validate and save an optional uploaded profile photo.
 * Returns ['photoSrc' => ?string, 'errors' => array].
 */
function handleProfilePhotoUpload($fileField = 'profile_photo') {
    $errors = [];
    $photoSrc = null;

    if (!isset($_FILES[$fileField]) || $_FILES[$fileField]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['photoSrc' => null, 'errors' => []];
    }

    $uploadError = $_FILES[$fileField]['error'];
    if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
        $errors[] = 'Uploaded profile photo exceeds the maximum allowed size.';
        return ['photoSrc' => null, 'errors' => $errors];
    }
    if ($uploadError !== UPLOAD_ERR_OK) {
        $errors[] = 'An error occurred while uploading the profile photo.';
        return ['photoSrc' => null, 'errors' => $errors];
    }

    $tmpName = $_FILES[$fileField]['tmp_name'];
    $fileSize = $_FILES[$fileField]['size'];
    $maxSize = 2 * 1024 * 1024; // 2 MB

    if ($fileSize > $maxSize) {
        $errors[] = 'Profile photo must be smaller than 2 MB.';
        return ['photoSrc' => null, 'errors' => $errors];
    }

    $imageInfo = @getimagesize($tmpName);
    $mimeToExt = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp'
    ];

    if ($imageInfo === false || !isset($mimeToExt[$imageInfo['mime']])) {
        $errors[] = 'Invalid image format. Only JPG, PNG, GIF, and WEBP files are supported.';
        return ['photoSrc' => null, 'errors' => $errors];
    }

    $mime = $imageInfo['mime'];
    $ext = $mimeToExt[$mime];
    $uploadDir = __DIR__ . '/uploads';

    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0755, true);
    }

    $safeFilename = 'student_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $targetPath = $uploadDir . '/' . $safeFilename;

    if (is_dir($uploadDir) && is_writable($uploadDir) && @move_uploaded_file($tmpName, $targetPath)) {
        $photoSrc = 'uploads/' . $safeFilename;
    } else {
        $rawImage = @file_get_contents($tmpName);
        if ($rawImage !== false) {
            $photoSrc = 'data:' . $mime . ';base64,' . base64_encode($rawImage);
        }
    }

    return ['photoSrc' => $photoSrc, 'errors' => $errors];
}
