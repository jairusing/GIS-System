<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'activity-ui.php';

/**
 * Shared Create/Edit Activity form.
 * Expects: $formMode ('create'|'edit'), $activity (UI view array|null),
 *          $formValues (array|null), $formErrors (array), $categoryOptions,
 *          $officeOptions.
 */

$isEdit = ($formMode ?? 'create') === 'edit';
$activity = $activity ?? null;
$formValues = $formValues ?? null;
$formErrors = (array) ($formErrors ?? []);
$categoryOptions = $categoryOptions ?? [];
$officeOptions = $officeOptions ?? [];

$values = $formValues ?? [
    'title' => (string) ($activity['title'] ?? ''),
    'category_id' => (string) ($activity['category_id'] ?? ''),
    'organizing_office_id' => (string) ($activity['organizing_office_id'] ?? ''),
    'description' => (string) ($activity['description'] ?? ''),
    'location' => (string) ($activity['location'] ?? ''),
    'registration_deadline' => (string) ($activity['deadline'] ?? ''),
    'participation_type' => (string) ($activity['participation'] ?? ''),
    'attendee_capacity' => $activity !== null && activity_includes_attendees((string) $activity['participation'])
        ? (string) $activity['attendees_capacity']
        : '',
    'volunteer_capacity' => $activity !== null && activity_includes_volunteers((string) $activity['participation'])
        ? (string) $activity['volunteers_capacity']
        : '',
    'requires_identity_document' => (bool) ($activity['require_id'] ?? false),
    'creator_name' => (string) ($activity['creator_name'] ?? ''),
    'sessions' => activity_session_rows_from_activity($activity ?? []),
];

if (($values['sessions'] ?? []) === []) {
    $values['sessions'] = [['date' => '', 'start' => '', 'end' => '']];
}

$includesAttendees = activity_includes_attendees((string) $values['participation_type']);
$includesVolunteers = activity_includes_volunteers((string) $values['participation_type']);
$coordinator = auth_view_user() ?? [
    'initials' => 'S',
    'full_name' => 'Staff account',
    'role' => 'Staff',
];
$detailUrl = $isEdit && $activity !== null
    ? 'activity-details.php?id=' . urlencode((string) $activity['activity_id'])
    : 'activities.php';
$selectedCategoryName = '';
foreach ($categoryOptions as $category) {
    if ((string) $category['category_id'] === (string) $values['category_id']) {
        $selectedCategoryName = (string) $category['name'];
    }
}
$firstSession = $values['sessions'][0] ?? ['date' => '', 'start' => '', 'end' => ''];
$formStatus = $isEdit ? (string) ($activity['status'] ?? 'draft') : 'draft';
$sessionsInvalid = isset($formErrors['sessions']);
?>
<form class="activity-form" id="activityForm" method="post" novalidate
      data-form-mode="<?= $isEdit ? 'edit' : 'create' ?>"
      data-detail-url="<?= e($detailUrl) ?>">
    <?= auth_csrf_input() ?>
    <div class="form-alert" id="formAlert" role="alert"<?= $formErrors === [] ? ' hidden' : '' ?>>
        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
        <span><?= $formErrors !== [] ? e((string) reset($formErrors)) : 'Please review the highlighted fields before continuing.' ?></span>
    </div>

    <div class="form-grid">
        <div class="form-main">
            <section class="form-section" aria-labelledby="form-details-title">
                <div class="form-section-head">
                    <span class="form-step">01</span>
                    <div>
                        <h3 class="section-title" id="form-details-title">Activity details</h3>
                        <p>The information residents will see when the activity is published.</p>
                    </div>
                </div>

                <div class="field-grid">
                    <div class="field field--full">
                        <label class="field-label" for="activityTitle">Activity title <span class="required-mark" aria-hidden="true">*</span></label>
                        <input class="form-input" type="text" id="activityTitle" name="title"
                               value="<?= e($values['title']) ?>" maxlength="120" required
                               aria-describedby="activityTitleHelp activityTitleError">
                        <p class="field-help" id="activityTitleHelp">Keep it specific and easy to scan.</p>
                        <p class="field-error" id="activityTitleError" data-error-for="title"<?= isset($formErrors['title']) ? '' : ' hidden' ?>><?= e((string) ($formErrors['title'] ?? '')) ?></p>
                    </div>

                    <div class="field">
                        <label class="field-label" for="activityCategory">Category <span class="required-mark" aria-hidden="true">*</span></label>
                        <select class="form-select" id="activityCategory" name="category_id" required
                                aria-describedby="activityCategoryHelp activityCategoryError">
                            <option value="">Select a category</option>
                            <?php foreach ($categoryOptions as $category): ?>
                                <option value="<?= (int) $category['category_id'] ?>"<?= (string) $category['category_id'] === (string) $values['category_id'] ? ' selected' : '' ?>><?= e((string) $category['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="field-help" id="activityCategoryHelp">Active activity categories from TulongGIS.</p>
                        <p class="field-error" id="activityCategoryError" data-error-for="category_id"<?= isset($formErrors['category_id']) ? '' : ' hidden' ?>><?= e((string) ($formErrors['category_id'] ?? '')) ?></p>
                    </div>

                    <div class="field">
                        <label class="field-label" for="activityOffice">Organizing office <span class="required-mark" aria-hidden="true">*</span></label>
                        <select class="form-select" id="activityOffice" name="organizing_office_id" required
                                aria-describedby="activityOfficeHelp activityOfficeError">
                            <option value="">Select an office</option>
                            <?php foreach ($officeOptions as $office): ?>
                                <option value="<?= (int) $office['office_id'] ?>"<?= (string) $office['office_id'] === (string) $values['organizing_office_id'] ? ' selected' : '' ?>><?= e((string) $office['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="field-help" id="activityOfficeHelp">Active organizing offices from TulongGIS.</p>
                        <p class="field-error" id="activityOfficeError" data-error-for="organizing_office_id"<?= isset($formErrors['organizing_office_id']) ? '' : ' hidden' ?>><?= e((string) ($formErrors['organizing_office_id'] ?? '')) ?></p>
                    </div>

                    <div class="field field--full">
                        <label class="field-label" for="activityDescription">Description <span class="required-mark" aria-hidden="true">*</span></label>
                        <textarea class="form-input form-textarea" id="activityDescription" name="description"
                                  rows="7" maxlength="1500" required
                                  aria-describedby="activityDescriptionHelp activityDescriptionError"><?= e($values['description']) ?></textarea>
                        <p class="field-help" id="activityDescriptionHelp">Explain what will happen, who should join, and what to bring. Line breaks are preserved.</p>
                        <p class="field-error" id="activityDescriptionError" data-error-for="description"<?= isset($formErrors['description']) ? '' : ' hidden' ?>><?= e((string) ($formErrors['description'] ?? '')) ?></p>
                    </div>

                    <div class="field field--full">
                        <label class="field-label" for="activityLocation">Location <span class="required-mark" aria-hidden="true">*</span></label>
                        <input class="form-input" type="text" id="activityLocation" name="location"
                               value="<?= e($values['location']) ?>" maxlength="160" required
                               aria-describedby="activityLocationError">
                        <p class="field-error" id="activityLocationError" data-error-for="location"<?= isset($formErrors['location']) ? '' : ' hidden' ?>><?= e((string) ($formErrors['location'] ?? '')) ?></p>
                    </div>
                </div>
            </section>

            <section class="form-section" aria-labelledby="form-schedule-title">
                <div class="form-section-head">
                    <span class="form-step">02</span>
                    <div>
                        <h3 class="section-title" id="form-schedule-title">Schedule &amp; registration window</h3>
                        <p>Set when the activity takes place and when registration should close.</p>
                    </div>
                </div>

                <div class="field">
                    <label class="field-label" for="activityDeadline">Registration deadline <span class="required-mark" aria-hidden="true">*</span></label>
                    <input class="form-input" type="date" id="activityDeadline" name="registration_deadline"
                           value="<?= e((string) $values['registration_deadline']) ?>" required
                           aria-describedby="activityDeadlineHelp activityDeadlineError">
                    <p class="field-help" id="activityDeadlineHelp">Registration closes at the end of this day in Asia/Manila.</p>
                    <p class="field-error" id="activityDeadlineError" data-error-for="registration_deadline"<?= isset($formErrors['registration_deadline']) ? '' : ' hidden' ?>><?= e((string) ($formErrors['registration_deadline'] ?? '')) ?></p>
                </div>

                <div class="field field--full">
                    <span class="field-label">Activity sessions <span class="required-mark" aria-hidden="true">*</span></span>
                    <div id="sessionRows">
                        <?php foreach ((array) $values['sessions'] as $index => $session): ?>
                            <div class="field-grid field-grid--schedule session-row" data-session-row>
                                <div class="field">
                                    <label class="field-label" for="sessionDate<?= (int) $index ?>">Session date</label>
                                    <input class="form-input<?= $sessionsInvalid ? ' is-invalid' : '' ?>" type="date" id="sessionDate<?= (int) $index ?>" name="session_date[]"
                                           value="<?= e((string) $session['date']) ?>" required
                                           aria-describedby="activitySessionsError"<?= $sessionsInvalid ? ' aria-invalid="true"' : '' ?>>
                                </div>
                                <div class="field">
                                    <label class="field-label" for="sessionStart<?= (int) $index ?>">Start time</label>
                                    <input class="form-input<?= $sessionsInvalid ? ' is-invalid' : '' ?>" type="time" id="sessionStart<?= (int) $index ?>" name="session_start[]"
                                           value="<?= e((string) $session['start']) ?>" required
                                           aria-describedby="activitySessionsError"<?= $sessionsInvalid ? ' aria-invalid="true"' : '' ?>>
                                </div>
                                <div class="field">
                                    <label class="field-label" for="sessionEnd<?= (int) $index ?>">End time</label>
                                    <input class="form-input<?= $sessionsInvalid ? ' is-invalid' : '' ?>" type="time" id="sessionEnd<?= (int) $index ?>" name="session_end[]"
                                           value="<?= e((string) $session['end']) ?>" required
                                           aria-describedby="activitySessionsError"<?= $sessionsInvalid ? ' aria-invalid="true"' : '' ?>>
                                </div>
                                <div class="field">
                                    <button class="btn btn--quiet" type="button" data-remove-session>
                                        <i class="bi bi-trash3" aria-hidden="true"></i>
                                        <span>Remove</span>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="field-error" id="activitySessionsError" data-error-for="sessions"<?= $sessionsInvalid ? '' : ' hidden' ?>><?= e((string) ($formErrors['sessions'] ?? '')) ?></p>
                    <button class="btn btn--quiet" type="button" id="addSession">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        <span>Add another session</span>
                    </button>
                </div>
                <p class="section-footnote">Session times are stored in Asia/Manila. The first session is shown in the activity list.</p>
            </section>

            <section class="form-section" aria-labelledby="form-participation-title">
                <div class="form-section-head">
                    <span class="form-step">03</span>
                    <div>
                        <h3 class="section-title" id="form-participation-title">Participation</h3>
                        <p>Choose who can register and set separate capacities for each group.</p>
                    </div>
                </div>

                <fieldset class="field field--full">
                    <legend class="field-label">Participation type <span class="required-mark" aria-hidden="true">*</span></legend>
                    <div class="choice-grid" id="participationChoices">
                        <?php
                        $participationOptions = [
                            'attendees' => ['title' => 'Attendees', 'copy' => 'Residents joining the activity itself.', 'icon' => 'bi-people'],
                            'volunteers' => ['title' => 'Volunteers', 'copy' => 'Residents helping to run the activity.', 'icon' => 'bi-person-raised-hand'],
                            'both' => ['title' => 'Both', 'copy' => 'Separate attendee and volunteer groups.', 'icon' => 'bi-diagram-3'],
                        ];
                        ?>
                        <?php foreach ($participationOptions as $value => $option): ?>
                            <label class="choice-card">
                                <input class="choice-input" type="radio" name="participation_type" value="<?= e($value) ?>"
                                    <?= $values['participation_type'] === $value ? 'checked' : '' ?>>
                                <span class="choice-marker" aria-hidden="true"></span>
                                <span class="choice-icon" aria-hidden="true"><i class="bi <?= e($option['icon']) ?>"></i></span>
                                <span class="choice-copy">
                                    <strong><?= e($option['title']) ?></strong>
                                    <small><?= e($option['copy']) ?></small>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="field-error" data-error-for="participation_type"<?= isset($formErrors['participation_type']) ? '' : ' hidden' ?>><?= e((string) ($formErrors['participation_type'] ?? '')) ?></p>
                </fieldset>

                <div class="field-grid field-grid--capacity">
                    <div class="field capacity-field" data-capacity-field="attendees"<?= $includesAttendees ? '' : ' hidden' ?>>
                        <label class="field-label" for="attendeeCapacity">Attendee capacity <span class="required-mark" aria-hidden="true">*</span></label>
                        <input class="form-input" type="number" id="attendeeCapacity" name="attendee_capacity"
                               value="<?= e((string) $values['attendee_capacity']) ?>" min="1" step="1" inputmode="numeric"
                               <?= $includesAttendees ? '' : 'disabled' ?>
                               aria-describedby="attendeeCapacityError">
                        <p class="field-error" id="attendeeCapacityError" data-error-for="attendee_capacity"<?= isset($formErrors['attendee_capacity']) ? '' : ' hidden' ?>><?= e((string) ($formErrors['attendee_capacity'] ?? '')) ?></p>
                    </div>

                    <div class="field capacity-field" data-capacity-field="volunteers"<?= $includesVolunteers ? '' : ' hidden' ?>>
                        <label class="field-label" for="volunteerCapacity">Volunteer capacity <span class="required-mark" aria-hidden="true">*</span></label>
                        <input class="form-input" type="number" id="volunteerCapacity" name="volunteer_capacity"
                               value="<?= e((string) $values['volunteer_capacity']) ?>" min="1" step="1" inputmode="numeric"
                               <?= $includesVolunteers ? '' : 'disabled' ?>
                               aria-describedby="volunteerCapacityError">
                        <p class="field-error" id="volunteerCapacityError" data-error-for="volunteer_capacity"<?= isset($formErrors['volunteer_capacity']) ? '' : ' hidden' ?>><?= e((string) ($formErrors['volunteer_capacity'] ?? '')) ?></p>
                    </div>
                </div>

                <fieldset class="field field--full identity-field">
                    <legend class="field-label">Require proof of identity? <span class="required-mark" aria-hidden="true">*</span></legend>
                    <div class="choice-inline" id="identityChoices">
                        <label class="choice-chip">
                            <input class="choice-input" type="radio" name="requires_identity_document" value="1"
                                <?= $values['requires_identity_document'] ? 'checked' : '' ?>>
                            <span>Yes</span>
                        </label>
                        <label class="choice-chip">
                            <input class="choice-input" type="radio" name="requires_identity_document" value="0"
                                <?= !$values['requires_identity_document'] ? 'checked' : '' ?>>
                            <span>No</span>
                        </label>
                    </div>
                    <p class="field-help">When required, residents may upload proof of identity. Upload handling is not available yet.</p>
                    <p class="field-error" data-error-for="requires_identity_document"<?= isset($formErrors['requires_identity_document']) ? '' : ' hidden' ?>><?= e((string) ($formErrors['requires_identity_document'] ?? '')) ?></p>
                </fieldset>
            </section>

            <section class="form-section" aria-labelledby="form-organizer-title">
                <div class="form-section-head">
                    <span class="form-step">04</span>
                    <div>
                        <h3 class="section-title" id="form-organizer-title">Organizer &amp; poster</h3>
                        <p>Credit the activity creator and optionally attach a poster.</p>
                    </div>
                </div>

                <div class="account-readout">
                    <span class="account-avatar" aria-hidden="true"><?= e($coordinator['initials']) ?></span>
                    <div>
                        <span class="fact-label">Created by account</span>
                        <strong><?= e($coordinator['full_name']) ?> · <?= e($coordinator['role']) ?></strong>
                        <p>The signed-in staff account is recorded separately from the creator name below.</p>
                    </div>
                </div>

                <div class="field-grid">
                    <div class="field">
                        <label class="field-label" for="activityCreatorName">Activity creator name</label>
                        <input class="form-input" type="text" id="activityCreatorName" name="creator_name"
                               value="<?= e((string) $values['creator_name']) ?>" maxlength="120"
                               aria-describedby="activityCreatorHelp">
                        <p class="field-help" id="activityCreatorHelp">Optional. Use this for the person, office, or group credited on the activity. The signed-in account is stored separately.</p>
                    </div>

                    <div class="field">
                        <span class="field-label">Poster</span>
                        <p class="field-help">Poster uploads are not available yet. This activity can still be saved without one.</p>
                    </div>
                </div>
            </section>

            <div class="form-actions">
                <button class="btn btn--primary" type="submit">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    <span><?= $isEdit ? 'Save changes' : 'Create activity' ?></span>
                </button>
                <a class="btn btn--quiet" href="<?= e($detailUrl) ?>">Cancel</a>
                <span class="form-actions-note"><?= $isEdit ? 'Changes are saved to TulongGIS.' : 'New activities start as drafts.' ?></span>
            </div>
        </div>

        <aside class="form-aside" aria-label="Live activity preview">
            <div class="form-preview" aria-live="polite">
                <div class="form-preview-head">
                    <span class="preview-label">Live preview</span>
                    <span class="status-pill status-pill--<?= e(activity_status_class($formStatus)) ?>">
                        <span class="status-dot" aria-hidden="true"></span>
                        <?= e(activity_status_label($formStatus)) ?> preview
                    </span>
                </div>

                <div class="form-preview-poster" id="formPreviewPoster">
                    <div class="poster-placeholder poster-placeholder--small" id="formPreviewPlaceholder">
                        <span class="poster-date" aria-hidden="true">
                            <span data-preview-day><?= e($firstSession['date'] !== '' ? activity_date_parts($firstSession['date'])['day'] : '--') ?></span>
                            <span data-preview-month><?= e($firstSession['date'] !== '' ? activity_date_parts($firstSession['date'])['month'] : '---') ?></span>
                        </span>
                        <i class="bi bi-image" aria-hidden="true"></i>
                        <span class="poster-caption">No poster</span>
                    </div>
                    <img id="formPreviewImage" src="" alt="" hidden>
                </div>

                <span class="chip" data-preview-category><?= e($selectedCategoryName !== '' ? $selectedCategoryName : 'Category') ?></span>
                <h3 class="form-preview-title" data-preview-title><?= e($values['title'] !== '' ? $values['title'] : 'Untitled activity') ?></h3>
                <p class="form-preview-copy" data-preview-copy>
                    <?= e($values['description'] !== '' ? mb_strimwidth($values['description'], 0, 150, '…') : 'Add a title and description to preview the activity summary.') ?>
                </p>

                <dl class="preview-list">
                    <div>
                        <dt>Date</dt>
                        <dd data-preview-date><?= e($firstSession['date'] !== '' ? activity_date_label($firstSession['date']) : 'Not set') ?></dd>
                    </div>
                    <div>
                        <dt>Time</dt>
                        <dd data-preview-time><?= e(($firstSession['start'] !== '' || $firstSession['end'] !== '') ? trim($firstSession['start'] . ' – ' . $firstSession['end']) : 'Not set') ?></dd>
                    </div>
                    <div>
                        <dt>Location</dt>
                        <dd data-preview-location><?= e($values['location'] !== '' ? $values['location'] : 'Not set') ?></dd>
                    </div>
                    <div>
                        <dt>Participation</dt>
                        <dd data-preview-participation><?= e($values['participation_type'] !== '' ? activity_participation_label($values['participation_type']) : 'Not set') ?></dd>
                    </div>
                    <div>
                        <dt>Deadline</dt>
                        <dd data-preview-deadline><?= e($values['registration_deadline'] !== '' ? activity_date_label($values['registration_deadline']) : 'Not set') ?></dd>
                    </div>
                </dl>
            </div>

            <div class="preview-callout">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <p><strong>Saved securely.</strong> Server checks, CSRF protection, and the activity history are applied when you submit.</p>
            </div>
        </aside>
    </div>
</form>

<dialog class="activity-dialog" id="formPreviewDialog" aria-labelledby="formPreviewDialogTitle" aria-describedby="formPreviewDialogBody">
    <div class="dialog-head">
        <span class="dialog-kicker">Form review</span>
        <button class="dialog-close" type="button" data-dialog-close aria-label="Close form preview">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </div>
    <h2 class="dialog-title" id="formPreviewDialogTitle">Ready to save</h2>
    <p class="dialog-copy" id="formPreviewDialogBody">The visible fields passed the browser checks. TulongGIS will also validate them on the server before saving <?= $isEdit ? 'the changes' : 'the new draft activity' ?>.</p>

    <div class="dialog-summary" id="formPreviewSummary"></div>

    <div class="dialog-warning">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <span><?= $isEdit ? 'Saving updates the activity record and history.' : 'The activity is created as a draft. Publish it from the activity page when ready.' ?></span>
    </div>

    <div class="dialog-actions">
        <button class="btn btn--quiet" type="button" data-dialog-close>Keep editing</button>
        <button class="btn btn--primary" type="button" id="formPreviewSubmit">
            <?= $isEdit ? 'Save changes' : 'Create activity' ?>
        </button>
    </div>
</dialog>
