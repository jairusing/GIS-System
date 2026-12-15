<?php
declare(strict_types=1);

/**
 * TulongGIS — Public activity registration (and staff walk-in encoding).
 */

require __DIR__ . '/../includes/resident-auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/activity-service.php';
require __DIR__ . '/../includes/registration-service.php';

$authUser = auth_user();
if ($authUser !== null && $authUser['must_change_password']) {
    auth_redirect('password-change.php');
}

$isStaff = $authUser !== null;
$residentUser = !$isStaff ? resident_user() : null;
$canManageReg = $authUser !== null && auth_user_can($authUser, 'manage_registrations');
$isWalkInMode = $canManageReg && (($_GET['walk_in'] ?? $_POST['is_walk_in'] ?? '') === '1');

$pdo = db();
$activityService = new ActivityService($pdo);
$registrationService = new RegistrationService($pdo);

$publishedActivities = array_map(
    static fn (array $row): array => activity_view($row),
    $activityService->listActivities(true)
);

$activityId = filter_var($_POST['activity_id'] ?? $_GET['id'] ?? null, FILTER_VALIDATE_INT);
$selectedActivity = null;
if (is_int($activityId) && $activityId > 0) {
    foreach ($publishedActivities as $candidate) {
        if ((int) $candidate['activity_id'] === $activityId) {
            $selectedActivity = $candidate;
            break;
        }
    }
}

$formErrors = [];
$conflictMessage = '';
$values = [
    'activity_id' => $selectedActivity !== null ? (string) $selectedActivity['activity_id'] : '',
    'participation_role' => '',
    'full_name' => $residentUser !== null ? (string) $residentUser['full_name'] : '',
    'contact_number' => '',
    'purok_address' => '',
    'age' => '',
];

if ($selectedActivity !== null) {
    if ($selectedActivity['participation'] === 'attendees') {
        $values['participation_role'] = 'attendee';
    } elseif ($selectedActivity['participation'] === 'volunteers') {
        $values['participation_role'] = 'volunteer';
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!auth_verify_csrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Forbidden';
        exit;
    }

    $values = [
        'activity_id' => (string) ($_POST['activity_id'] ?? ''),
        'participation_role' => (string) ($_POST['participation_role'] ?? ''),
        'full_name' => (string) ($_POST['full_name'] ?? ''),
        'contact_number' => (string) ($_POST['contact_number'] ?? ''),
        'purok_address' => (string) ($_POST['purok_address'] ?? ''),
        'age' => (string) ($_POST['age'] ?? ''),
    ];

    try {
        $created = $registrationService->submitRegistration(
            (int) $values['activity_id'],
            [
                'full_name' => $values['full_name'],
                'contact_number' => $values['contact_number'],
                'purok_address' => $values['purok_address'],
                'age' => $values['age'],
                'participation_role' => $values['participation_role'],
                'is_walk_in' => $isWalkInMode,
                'privacy_consent' => !$isWalkInMode && (string) ($_POST['privacy_consent'] ?? '') === '1',
            ],
            $isWalkInMode ? $authUser : null,
            (!$isWalkInMode && $residentUser !== null) ? (int) $residentUser['resident_account_id'] : null
        );
        auth_flash('success', 'Registration submitted. Your reference number is ' . $created['reference'] . '.');
        auth_redirect('registration-status.php?ref=' . urlencode((string) $created['reference']) . '&submitted=1');
    } catch (RegistrationValidationException $exception) {
        $formErrors = $exception->errors();
    } catch (RegistrationConflictException $exception) {
        $conflictMessage = $exception->getMessage();
    } catch (RegistrationAuthorizationException) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Forbidden';
        exit;
    } catch (Throwable $exception) {
        error_log('TulongGIS registration failed: ' . $exception->getMessage());
        $conflictMessage = 'The registration could not be submitted. Please try again.';
    }
}

$pageTitle = $isWalkInMode ? 'Encode walk-in registration' : 'Activity registration';
$pageDescription = 'Register for a published community activity in Barangay Balele.';
$activeNav = $isWalkInMode ? 'registrations' : 'activities';
$topbarTitle = $isWalkInMode ? 'Walk-in registration' : 'Activity registration';
$topbarSubtitle = $isWalkInMode
    ? 'Encode a walk-in resident registration on behalf of a participant.'
    : 'Register for a published community activity without creating an account.';
$pageStyles = ['assets/css/activities.css'];
$dataModeLabel = 'Live records';
$topbarAsParagraph = true;

require __DIR__ . '/../includes/head.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="app-body">
        <?php require __DIR__ . '/../includes/topbar.php'; ?>

        <main class="app-main" id="main">
            <nav class="breadcrumb-line" aria-label="Breadcrumb">
                <a href="<?= $isWalkInMode ? 'registrations.php' : 'activities.php' ?>">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i>
                    <?= $isWalkInMode ? 'Registrations' : 'Activities' ?>
                </a>
                <?php if ($selectedActivity !== null): ?>
                    <span class="breadcrumb-sep" aria-hidden="true">/</span>
                    <a href="activity-details.php?id=<?= (int) $selectedActivity['activity_id'] ?>"><?= e((string) $selectedActivity['reference']) ?></a>
                <?php endif; ?>
                <span class="breadcrumb-sep" aria-hidden="true">/</span>
                <span aria-current="page"><?= $isWalkInMode ? 'Walk-in' : 'Register' ?></span>
            </nav>

            <div class="page-intro">
                <div class="page-intro-copy">
                    <p class="eyebrow"><?= $isWalkInMode ? 'Staff encoding' : 'Public registration' ?></p>
                    <h1 class="page-title"><?= $isWalkInMode ? 'Encode walk-in registration' : 'Register for an activity' ?></h1>
                    <p class="page-copy"><?= $publishedActivities === []
                        ? 'No published activities are accepting registrations right now. Check back later or browse upcoming schedules.'
                        : 'Complete the short form below. You will receive a unique reference number to track approval status.' ?></p>
                </div>
                <a class="btn btn--quiet" href="registration-status.php">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <span>Check registration status</span>
                </a>
            </div>

            <?php if ($publishedActivities === []): ?>
                <section class="not-found-panel">
                    <span class="not-found-mark" aria-hidden="true"><i class="bi bi-calendar-x"></i></span>
                    <p class="eyebrow">No open activities</p>
                    <h2>No published activities are open right now</h2>
                    <p>Check back later or browse the activity list.</p>
                    <a class="btn btn--primary" href="activities.php">Back to activities</a>
                </section>
            <?php elseif (!$isWalkInMode && $residentUser !== null && !resident_is_verified($residentUser)): ?>
                <section class="not-found-panel">
                    <span class="not-found-mark" aria-hidden="true"><i class="bi bi-person-exclamation"></i></span>
                    <p class="eyebrow">Account verification pending</p>
                    <h2>Your resident account is pending verification</h2>
                    <p>Please visit the Barangay Balele office for in-person verification before submitting resident registrations. You can still browse published activities or view your existing registration history.</p>
                    <div style="display: flex; gap: 0.75rem; justify-content: center; flex-wrap: wrap;">
                        <a class="btn btn--primary" href="my-registrations.php">View my registrations</a>
                        <a class="btn btn--quiet" href="activities.php">Browse activities</a>
                    </div>
                </section>
            <?php else: ?>
                <form class="activity-form" method="post" action="register.php<?= $isWalkInMode ? '?walk_in=1' : '' ?>" novalidate>
                    <?= auth_csrf_input() ?>
                    <?php if ($isWalkInMode): ?>
                        <input type="hidden" name="is_walk_in" value="1">
                    <?php endif; ?>

                    <?php if ($conflictMessage !== '' || $formErrors !== []): ?>
                        <div class="form-alert" role="alert">
                            <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                            <span><?= e($conflictMessage !== '' ? $conflictMessage : implode(' ', $formErrors)) ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="form-grid">
                        <div class="form-main">
                            <section class="form-section" aria-labelledby="reg-activity-title">
                                <div class="form-section-head">
                                    <span class="form-step">01</span>
                                    <div>
                                        <h3 class="section-title" id="reg-activity-title">Activity &amp; role</h3>
                                        <p>Choose the published activity and your participation role.</p>
                                    </div>
                                </div>

                                <div class="field-grid">
                                    <div class="field field--full">
                                        <label class="field-label" for="regActivity">Activity <span class="required-mark" aria-hidden="true">*</span></label>
                                        <select class="form-select<?= isset($formErrors['activity_id']) ? ' is-invalid' : '' ?>" id="regActivity" name="activity_id" required<?= isset($formErrors['activity_id']) ? ' aria-invalid="true" aria-describedby="regActivityError"' : '' ?>>
                                            <option value="">Select a published activity</option>
                                            <?php foreach ($publishedActivities as $item): ?>
                                                <?php
                                                if (!$isWalkInMode && !$item['is_registration_open'] && (string) $item['activity_id'] !== $values['activity_id']) {
                                                    continue;
                                                }
                                                $slotParts = [];
                                                if (activity_includes_attendees((string) $item['participation'])) {
                                                    $attLeft = max(0, (int) $item['attendees_capacity'] - (int) $item['attendees_registered']);
                                                    $slotParts[] = $attLeft . ' att';
                                                }
                                                if (activity_includes_volunteers((string) $item['participation'])) {
                                                    $volLeft = max(0, (int) $item['volunteers_capacity'] - (int) $item['volunteers_registered']);
                                                    $slotParts[] = $volLeft . ' vol';
                                                }
                                                $optLabel = (string) $item['reference'] . ' — ' . (string) $item['title'];
                                                if ($slotParts !== []) {
                                                    $optLabel .= ' (' . implode(', ', $slotParts) . ' left)';
                                                }
                                                ?>
                                                <option value="<?= (int) $item['activity_id'] ?>"<?= (string) $item['activity_id'] === $values['activity_id'] ? ' selected' : '' ?>>
                                                    <?= e($optLabel) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <p class="field-error" id="regActivityError"<?= isset($formErrors['activity_id']) ? '' : ' hidden' ?>><?= e((string) ($formErrors['activity_id'] ?? '')) ?></p>
                                    </div>

                                    <fieldset class="field field--full">
                                        <legend class="field-label">Participation role <span class="required-mark" aria-hidden="true">*</span></legend>
                                        <div class="choice-inline">
                                            <?php
                                            $allowAttendee = $selectedActivity === null || activity_includes_attendees((string) $selectedActivity['participation']);
                                            $allowVolunteer = $selectedActivity === null || activity_includes_volunteers((string) $selectedActivity['participation']);
                                            ?>
                                            <label class="choice-chip"<?= $allowAttendee ? '' : ' hidden' ?>>
                                                <input class="choice-input" type="radio" name="participation_role" value="attendee"<?= $values['participation_role'] === 'attendee' ? ' checked' : '' ?><?= $allowAttendee ? '' : ' disabled' ?>>
                                                <span>Attendee</span>
                                            </label>
                                            <label class="choice-chip"<?= $allowVolunteer ? '' : ' hidden' ?>>
                                                <input class="choice-input" type="radio" name="participation_role" value="volunteer"<?= $values['participation_role'] === 'volunteer' ? ' checked' : '' ?><?= $allowVolunteer ? '' : ' disabled' ?>>
                                                <span>Volunteer</span>
                                            </label>
                                        </div>
                                        <p class="field-error"<?= isset($formErrors['participation_role']) ? '' : ' hidden' ?>><?= e((string) ($formErrors['participation_role'] ?? '')) ?></p>
                                    </fieldset>
                                </div>
                            </section>

                            <section class="form-section" aria-labelledby="reg-resident-title">
                                <div class="form-section-head">
                                    <span class="form-step">02</span>
                                    <div>
                                        <h3 class="section-title" id="reg-resident-title">Resident information</h3>
                                        <p>No account is required. Provide your name and contact number.</p>
                                    </div>
                                </div>

                                <div class="field-grid">
                                    <div class="field field--full">
                                        <label class="field-label" for="regFullName">Full name <span class="required-mark" aria-hidden="true">*</span></label>
                                        <input class="form-input<?= isset($formErrors['full_name']) ? ' is-invalid' : '' ?>" type="text" id="regFullName" name="full_name"
                                               value="<?= e($values['full_name']) ?>" maxlength="120" required<?= isset($formErrors['full_name']) ? ' aria-invalid="true" aria-describedby="regFullNameError"' : '' ?>>
                                        <p class="field-error" id="regFullNameError"<?= isset($formErrors['full_name']) ? '' : ' hidden' ?>><?= e((string) ($formErrors['full_name'] ?? '')) ?></p>
                                    </div>

                                    <div class="field">
                                        <label class="field-label" for="regContact">Contact number <span class="required-mark" aria-hidden="true">*</span></label>
                                        <input class="form-input<?= isset($formErrors['contact_number']) ? ' is-invalid' : '' ?>" type="text" id="regContact" name="contact_number"
                                               value="<?= e($values['contact_number']) ?>" maxlength="30" placeholder="09XX XXX XXXX" required<?= isset($formErrors['contact_number']) ? ' aria-invalid="true" aria-describedby="regContactError"' : '' ?>>
                                        <p class="field-error" id="regContactError"<?= isset($formErrors['contact_number']) ? '' : ' hidden' ?>><?= e((string) ($formErrors['contact_number'] ?? '')) ?></p>
                                    </div>

                                    <div class="field">
                                        <label class="field-label" for="regAge">Age (optional)</label>
                                        <input class="form-input<?= isset($formErrors['age']) ? ' is-invalid' : '' ?>" type="number" id="regAge" name="age"
                                               value="<?= e($values['age']) ?>" min="1" max="120" step="1"<?= isset($formErrors['age']) ? ' aria-invalid="true" aria-describedby="regAgeError"' : '' ?>>
                                        <p class="field-error" id="regAgeError"<?= isset($formErrors['age']) ? '' : ' hidden' ?>><?= e((string) ($formErrors['age'] ?? '')) ?></p>
                                    </div>

                                    <div class="field field--full">
                                        <label class="field-label" for="regPurok">Purok / address (optional)</label>
                                        <input class="form-input<?= isset($formErrors['purok_address']) ? ' is-invalid' : '' ?>" type="text" id="regPurok" name="purok_address"
                                               value="<?= e($values['purok_address']) ?>" maxlength="160"<?= isset($formErrors['purok_address']) ? ' aria-invalid="true" aria-describedby="regPurokError"' : '' ?>>
                                        <p class="field-error" id="regPurokError"<?= isset($formErrors['purok_address']) ? '' : ' hidden' ?>><?= e((string) ($formErrors['purok_address'] ?? '')) ?></p>
                                    </div>
                                </div>
                            </section>

                            <?php if (!$isWalkInMode): ?>
                                <section class="ledger-section" aria-labelledby="reg-consent-title">
                                    <div class="section-head">
                                        <h2 class="section-title" id="reg-consent-title">Privacy consent</h2>
                                        <span class="section-note">Notice v<?= e(TULONGGIS_PRIVACY_NOTICE_VERSION) ?></span>
                                    </div>
                                    <div class="field field--full">
                                        <label class="d-flex align-items-start gap-2" for="regPrivacyConsent" style="cursor: pointer; font-size: 13.5px; line-height: 1.55; color: var(--ink);">
                                            <input type="checkbox" id="regPrivacyConsent" name="privacy_consent" value="1" required
                                                   <?= isset($formErrors['privacy_consent']) ? 'aria-invalid="true" aria-describedby="regConsentError"' : '' ?>
                                                   style="margin-top: 4px; accent-color: var(--accent);">
                                            <span>I have read and agree to the <a href="privacy-notice.php" target="_blank" rel="noopener" style="color: var(--accent); text-decoration: underline; text-underline-offset: 2px;">Barangay Balele Privacy Notice</a> regarding the collection and use of my registration details.</span>
                                        </label>
                                        <p class="field-error" id="regConsentError"<?= isset($formErrors['privacy_consent']) ? '' : ' hidden' ?>><?= e((string) ($formErrors['privacy_consent'] ?? '')) ?></p>
                                    </div>
                                </section>
                            <?php endif; ?>

                            <div class="form-actions">
                                <button class="btn btn--primary" type="submit">
                                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                    <span><?= $isWalkInMode ? 'Save walk-in registration' : 'Submit registration' ?></span>
                                </button>
                                <a class="btn btn--quiet" href="<?= $selectedActivity !== null ? 'activity-details.php?id=' . (int) $selectedActivity['activity_id'] : 'activities.php' ?>">Cancel</a>
                            </div>
                        </div>

                        <aside class="form-aside" id="regActivityAside" aria-label="Selected activity summary"<?= $selectedActivity === null ? ' hidden' : '' ?>>
                            <div class="form-preview">
                                <div class="form-preview-head">
                                    <span class="preview-label">Selected activity</span>
                                    <span class="ledger-ref" id="regPreviewRef"><?= e((string) ($selectedActivity['reference'] ?? '')) ?></span>
                                </div>
                                <h3 class="form-preview-title" id="regPreviewTitle"><?= e((string) ($selectedActivity['title'] ?? '')) ?></h3>
                                <dl class="preview-list">
                                    <div>
                                        <dt>Schedule</dt>
                                        <dd id="regPreviewSchedule">
                                            <?php
                                            $sessionLabels = array_map(
                                                static fn (array $s): string => (string) ($s['label'] ?? ''),
                                                (array) ($selectedActivity['sessions'] ?? [])
                                            );
                                            echo e($sessionLabels !== [] ? implode(' · ', $sessionLabels) : ($selectedActivity !== null ? activity_date_label((string) $selectedActivity['start_date']) : ''));
                                            ?>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt>Location</dt>
                                        <dd id="regPreviewLocation"><?= e((string) ($selectedActivity['location'] ?? '')) ?></dd>
                                    </div>
                                    <div>
                                        <dt>Registration</dt>
                                        <dd id="regPreviewReg"><?= e($selectedActivity !== null ? activity_registration_note($selectedActivity) : '') ?></dd>
                                    </div>
                                    <div id="regPreviewAttRow"<?= ($selectedActivity === null || !activity_includes_attendees((string) $selectedActivity['participation'])) ? ' hidden' : '' ?>>
                                        <dt>Attendees</dt>
                                        <dd id="regPreviewAtt"><?= $selectedActivity !== null ? (int) $selectedActivity['attendees_registered'] . ' / ' . (int) $selectedActivity['attendees_capacity'] . ' approved' : '' ?></dd>
                                    </div>
                                    <div id="regPreviewVolRow"<?= ($selectedActivity === null || !activity_includes_volunteers((string) $selectedActivity['participation'])) ? ' hidden' : '' ?>>
                                        <dt>Volunteers</dt>
                                        <dd id="regPreviewVol"><?= $selectedActivity !== null ? (int) $selectedActivity['volunteers_registered'] . ' / ' . (int) $selectedActivity['volunteers_capacity'] . ' approved' : '' ?></dd>
                                    </div>
                                </dl>
                            </div>
                        </aside>
                    </div>
                </form>
                <?php
                $activityMetaMap = [];
                foreach ($publishedActivities as $act) {
                    $labels = array_map(static fn (array $s): string => (string) ($s['label'] ?? ''), (array) ($act['sessions'] ?? []));
                    $activityMetaMap[(string) $act['activity_id']] = [
                        'reference' => (string) $act['reference'],
                        'title' => (string) $act['title'],
                        'participation' => (string) $act['participation'],
                        'schedule' => $labels !== [] ? implode(' · ', $labels) : activity_date_label((string) $act['start_date']),
                        'location' => (string) $act['location'],
                        'registration' => activity_registration_note($act),
                        'attText' => (int) $act['attendees_registered'] . ' / ' . (int) $act['attendees_capacity'] . ' approved',
                        'volText' => (int) $act['volunteers_registered'] . ' / ' . (int) $act['volunteers_capacity'] . ' approved',
                    ];
                }
                ?>
                <script>
                (function () {
                    var metaMap = <?= json_encode($activityMetaMap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                    var sel = document.getElementById('regActivity');
                    var aside = document.getElementById('regActivityAside');
                    var radios = Array.prototype.slice.call(document.querySelectorAll('input[name="participation_role"]'));
                    if (!sel) return;

                    function syncActivity() {
                        var m = metaMap[sel.value] || null;
                        if (aside) aside.hidden = !m;
                        if (m) {
                            document.getElementById('regPreviewRef').textContent = m.reference;
                            document.getElementById('regPreviewTitle').textContent = m.title;
                            document.getElementById('regPreviewSchedule').textContent = m.schedule;
                            document.getElementById('regPreviewLocation').textContent = m.location;
                            document.getElementById('regPreviewReg').textContent = m.registration;
                            var attRow = document.getElementById('regPreviewAttRow');
                            var volRow = document.getElementById('regPreviewVolRow');
                            attRow.hidden = !(m.participation === 'attendees' || m.participation === 'both');
                            volRow.hidden = !(m.participation === 'volunteers' || m.participation === 'both');
                            document.getElementById('regPreviewAtt').textContent = m.attText;
                            document.getElementById('regPreviewVol').textContent = m.volText;
                        }
                        radios.forEach(function (r) {
                            var allowed = !m || m.participation === 'both'
                                || (m.participation === 'attendees' && r.value === 'attendee')
                                || (m.participation === 'volunteers' && r.value === 'volunteer');
                            r.disabled = !allowed;
                            if (r.parentElement) r.parentElement.hidden = !allowed;
                            if (!allowed) r.checked = false;
                        });
                        if (m && m.participation === 'attendees') {
                            var a = radios.find(function (r) { return r.value === 'attendee'; });
                            if (a) a.checked = true;
                        } else if (m && m.participation === 'volunteers') {
                            var v = radios.find(function (r) { return r.value === 'volunteer'; });
                            if (v) v.checked = true;
                        }
                    }
                    sel.addEventListener('change', syncActivity);
                    window.addEventListener('pageshow', syncActivity);
                    syncActivity();
                })();
                </script>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
