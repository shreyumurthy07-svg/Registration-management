<?php
/**
 * Online Student Registration Portal - PHP Backend Processor & Result Page
 * Receives POST data from index.html, validates and sanitizes inputs via config.php,
 * safely handles optional fields and profile photo uploads, generates a unique
 * registration verification token, and displays the formatted student profile card.
 */

require_once __DIR__ . '/config.php';

$isPostRequest = ($_SERVER['REQUEST_METHOD'] === 'POST');
$errors = [];
$photoSrc = null;
$registrationToken = '';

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

if ($isPostRequest) {
    $validation = validateStudentSubmission($_POST);
    $student = $validation['student'];
    $errors = $validation['errors'];

    $photoResult = handleProfilePhotoUpload('profile_photo');
    $photoSrc = $photoResult['photoSrc'];
    if (!empty($photoResult['errors'])) {
        $errors = array_merge($errors, $photoResult['errors']);
    }

    if (empty($errors)) {
        $registrationToken = generateRegistrationToken();
    }
}

// Format date of birth nicely for display when valid
$formattedDob = $student['dob'];
if ($student['dob'] !== '') {
    $dobParsed = DateTime::createFromFormat('Y-m-d', $student['dob']);
    if ($dobParsed) {
        $formattedDob = $dobParsed->format('d M Y');
    }
}

$skillsList = parseCommaList($student['skills']);
$hobbiesList = parseCommaList($student['hobbies']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Result - Online Student Registration Portal</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- Top Portal Header -->
    <header class="portal-header">
        <div class="header-container">
            <div class="portal-brand">
                <div class="portal-logo" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                    </svg>
                </div>
                <div>
                    <h1>Online Student Registration Portal</h1>
                    <p class="portal-subtitle">Student Registration Summary &amp; Profile Verification</p>
                </div>
            </div>
        </div>
    </header>

    <main class="main-container">

        <?php if (!$isPostRequest): ?>
            <!-- Direct GET access without submitting the registration form -->
            <section class="notice-card">
                <h2>No Registration Submission Found</h2>
                <p>Please fill out and submit the student registration form first to view your registration profile.</p>
                <div class="form-actions" style="margin-top: 1.5rem; justify-content: flex-start;">
                    <a href="index.html" class="btn btn-primary">Go to Registration Form</a>
                </div>
            </section>

        <?php elseif (!empty($errors)): ?>
            <!-- Server-side validation failed -->
            <section class="notice-card">
                <h2>Registration Could Not Be Completed</h2>
                <p>Please fix the following issue(s) and submit the form again:</p>
                <ul class="notice-list">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo escapeHtml($error); ?></li>
                    <?php endforeach; ?>
                </ul>
                <div class="form-actions" style="justify-content: flex-start;">
                    <a href="index.html" class="btn btn-primary">Back to Registration</a>
                </div>
            </section>

        <?php else: ?>
            <!-- Registration Successful Banner -->
            <div class="success-banner" role="status">
                <div class="success-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                </div>
                <div>
                    <h2>Registration Successful!</h2>
                    <p>
                        Welcome, <strong><?php echo escapeHtml($student['full_name']); ?></strong>. Your student details have been recorded on
                        <?php echo escapeHtml(date('d M Y, h:i A')); ?>.
                    </p>
                </div>
            </div>

            <!-- Student Profile Card -->
            <article class="result-card">
                <!-- Profile Card Header -->
                <div class="profile-hero">
                    <div class="profile-avatar">
                        <?php if ($photoSrc !== null): ?>
                            <img src="<?php echo escapeHtml($photoSrc); ?>" alt="Profile photo of <?php echo escapeHtml($student['full_name']); ?>">
                        <?php else: ?>
                            <span class="avatar-initials"><?php echo escapeHtml(getInitials($student['full_name'])); ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="profile-identity">
                        <h3><?php echo escapeHtml($student['full_name']); ?></h3>
                        <div class="profile-meta">
                            <span class="meta-chip">USN: <?php echo escapeHtml($student['usn']); ?></span>
                            <span class="meta-chip"><?php echo escapeHtml($student['course']); ?></span>
                            <span class="meta-chip"><?php echo escapeHtml($student['semester']); ?></span>
                            <span class="meta-chip">Token: <?php echo escapeHtml($registrationToken); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Profile Card Body -->
                <div class="profile-body">

                    <!-- Personal Information -->
                    <section class="info-block">
                        <h4 class="info-block-title">Personal Information</h4>
                        <div class="details-grid">
                            <div class="detail-item">
                                <span class="detail-label">Full Name</span>
                                <span class="detail-value"><?php echo escapeHtml($student['full_name']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Date of Birth</span>
                                <span class="detail-value"><?php echo escapeHtml($formattedDob); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Gender</span>
                                <span class="detail-value"><?php echo escapeHtml($student['gender']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Email Address</span>
                                <span class="detail-value"><?php echo escapeHtml($student['email']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Mobile Number</span>
                                <span class="detail-value"><?php echo escapeHtml($student['mobile']); ?></span>
                            </div>
                            <div class="detail-item full-width">
                                <span class="detail-label">Residential Address</span>
                                <span class="detail-value"><?php echo nl2br(escapeHtml($student['address'])); ?></span>
                            </div>
                        </div>
                    </section>

                    <!-- Academic Information -->
                    <section class="info-block">
                        <h4 class="info-block-title">Academic Information</h4>
                        <div class="details-grid">
                            <div class="detail-item">
                                <span class="detail-label">USN / Registration Number</span>
                                <span class="detail-value"><?php echo escapeHtml($student['usn']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">College Name</span>
                                <span class="detail-value"><?php echo escapeHtml($student['college_name']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Course</span>
                                <span class="detail-value"><?php echo escapeHtml($student['course']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Department</span>
                                <span class="detail-value"><?php echo escapeHtml($student['department']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Current Semester</span>
                                <span class="detail-value"><?php echo escapeHtml($student['semester']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Academic Year</span>
                                <span class="detail-value"><?php echo escapeHtml($student['academic_year']); ?></span>
                            </div>
                        </div>
                    </section>

                    <!-- Additional Details: Skills & Hobbies -->
                    <section class="info-block">
                        <h4 class="info-block-title">Skills &amp; Hobbies</h4>
                        <div class="details-grid">
                            <div class="detail-item">
                                <span class="detail-label">Skills</span>
                                <?php if (!empty($skillsList)): ?>
                                    <div class="tag-list">
                                        <?php foreach ($skillsList as $skill): ?>
                                            <span class="tag-chip"><?php echo escapeHtml($skill); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="detail-value muted-empty">Not specified</span>
                                <?php endif; ?>
                            </div>

                            <div class="detail-item">
                                <span class="detail-label">Hobbies</span>
                                <?php if (!empty($hobbiesList)): ?>
                                    <div class="tag-list">
                                        <?php foreach ($hobbiesList as $hobby): ?>
                                            <span class="tag-chip"><?php echo escapeHtml($hobby); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="detail-value muted-empty">Not specified</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </section>

                </div>

                <!-- Result Page Actions -->
                <div class="result-actions">
                    <a href="index.html" class="btn btn-secondary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="19" y1="12" x2="5" y2="12"/>
                            <polyline points="12 19 5 12 12 5"/>
                        </svg>
                        <span>Back to Registration</span>
                    </a>

                    <button type="button" onclick="window.print()" class="btn btn-primary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="6 9 6 2 18 2 18 9"/>
                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                            <rect x="6" y="14" width="12" height="8"/>
                        </svg>
                        <span>Print Registration</span>
                    </button>
                </div>
            </article>
        <?php endif; ?>

    </main>

    <footer class="portal-footer">
        <p>&copy; 2026 Online Student Registration Portal &bull; Official Student Registration Receipt</p>
    </footer>

</body>
</html>
