<?php
declare(strict_types=1);

/**
 * TulongGIS — Public Privacy Notice (Barangay Balele).
 */

require __DIR__ . '/../includes/resident-auth.php';
require __DIR__ . '/../includes/helpers.php';

$authUser = auth_user();
if ($authUser !== null && $authUser['must_change_password']) {
    auth_redirect('password-change.php');
}

$pageTitle = 'Privacy notice';
$pageDescription = 'How TulongGIS collects, uses, stores, and protects personal information for Barangay Balele community activities.';
$activeNav = 'privacy-notice';
$topbarTitle = 'Privacy notice';
$topbarSubtitle = 'How Barangay Balele handles personal information submitted through TulongGIS.';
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
                <a href="activities.php"><i class="bi bi-arrow-left" aria-hidden="true"></i> Activities</a>
                <span class="breadcrumb-sep" aria-hidden="true">/</span>
                <span aria-current="page">Privacy notice</span>
            </nav>

            <div class="page-intro">
                <div class="page-intro-copy">
                    <p class="eyebrow">Notice v<?= e(TULONGGIS_PRIVACY_NOTICE_VERSION) ?> · Barangay Balele</p>
                    <h1 class="page-title">Privacy notice</h1>
                    <p class="page-copy">This notice explains what personal information TulongGIS collects when you create a resident account or register for a community activity, how it is used, and who can access it.</p>
                </div>
            </div>

            <section class="ledger-section" aria-labelledby="pn-collect-title">
                <div class="section-head">
                    <h2 class="section-title" id="pn-collect-title">1. Information we collect</h2>
                </div>
                <p class="page-copy" style="max-width: 72ch;">When you sign up for a resident account or submit an activity registration, TulongGIS collects only the details needed for barangay coordination:</p>
                <ul style="max-width: 72ch; padding-left: 1.25rem; line-height: 1.7; color: var(--ink-2);">
                    <li><strong>Identity &amp; contact details:</strong> Full name, contact number, and optional purok/address and age.</li>
                    <li><strong>Account credentials (if you sign up):</strong> Username and a one-way hashed password (plaintext passwords are never stored).</li>
                    <li><strong>Participation records:</strong> Activity selections, participation role (attendee or volunteer), registration reference, approval status, and attendance status.</li>
                    <li><strong>Consent records:</strong> The Privacy Notice version and server timestamp when you confirm consent.</li>
                </ul>
            </section>

            <section class="ledger-section" aria-labelledby="pn-use-title">
                <div class="section-head">
                    <h2 class="section-title" id="pn-use-title">2. Why it is collected &amp; how it is used</h2>
                </div>
                <p class="page-copy" style="max-width: 72ch;">Your information is used solely to coordinate Barangay Balele community activities: reviewing registrations, managing attendee and volunteer capacity, allowing you to check your registration status by reference number, and recording activity attendance.</p>
            </section>

            <section class="ledger-section" aria-labelledby="pn-access-title">
                <div class="section-head">
                    <h2 class="section-title" id="pn-access-title">3. Who can access your information</h2>
                </div>
                <ul style="max-width: 72ch; padding-left: 1.25rem; line-height: 1.7; color: var(--ink-2);">
                    <li><strong>Barangay staff:</strong> Only authorized Barangay Balele Coordinators and Administrators can view resident directories, review registrations, record attendance, and generate operational reports.</li>
                    <li><strong>Signed-in residents:</strong> You can view only your own registration history under <em>My registrations</em>.</li>
                    <li><strong>Public reference lookup:</strong> Checking a registration reference shows the registration status for that reference without exposing full resident lists.</li>
                </ul>
            </section>

            <section class="ledger-section" aria-labelledby="pn-retention-title">
                <div class="section-head">
                    <h2 class="section-title" id="pn-retention-title">4. Retention &amp; safeguards</h2>
                </div>
                <p class="page-copy" style="max-width: 72ch;">Records are retained in the Barangay Balele prototype database as needed for ongoing activity coordination, participation history, and operational audit accountability. Access is protected by role-based authorization, CSRF checks, hashed credentials, and restricted database privileges.</p>
            </section>

            <section class="ledger-section" aria-labelledby="pn-concerns-title">
                <div class="section-head">
                    <h2 class="section-title" id="pn-concerns-title">5. Corrections &amp; privacy concerns</h2>
                </div>
                <p class="page-copy" style="max-width: 72ch;">If you need to update your name, contact number, or purok/address, or if you have questions or concerns about how your information is handled, please coordinate directly with the Barangay Balele Coordinator or barangay office staff in person.</p>
            </section>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
