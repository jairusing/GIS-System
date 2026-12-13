<?php
declare(strict_types=1);

/**
 * Shared Create/Edit Activity form for the UI prototype.
 * Expects: $data, $formMode ('create'|'edit'), $activity (array|null),
 *          $categoryOptions (array), $officeOptions (array).
 * All submission behavior is a local preview; nothing is saved.
 */

$isEdit = ($formMode ?? 'create') === 'edit';
$activity = $activity ?? null;
$categoryOptions = $categoryOptions ?? [];
$officeOptions = $officeOptions ?? [];

$values = [
    'title' => (string) ($activity['title'] ?? ''),
    'category' => (string) ($activity['category'] ?? ''),
    'office' => (string) ($activity['office'] ?? ''),
    'description' => (string) ($activity['description'] ?? ''),
    'location' => (string) ($activity['location'] ?? ''),
    'start_date' => (string) ($activity['start_date'] ?? ''),
    'start_time' => (string) ($activity['start_time'] ?? ''),
    'end_time' => (string) ($activity['end_time'] ?? ''),
    'deadline' => (string) ($activity['deadline'] ?? ''),
    'participation' => (string) ($activity['participation'] ?? ''),
    'attendees_capacity' => $activity !== null && activity_includes_attendees((string) $activity['participation'])
        ? (string) $activity['attendees_capacity']
        : '',
    'volunteers_capacity' => $activity !== null && activity_includes_volunteers((string) $activity['participation'])
        ? (string) $activity['volunteers_capacity']
        : '',
    'require_id' => (bool) ($activity['require_id'] ?? false),
    'creator_name' => (string) ($activity['creator_name'] ?? ''),
];

$includesAttendees = activity_includes_attendees($values['participation']);
$includesVolunteers = activity_includes_volunteers($values['participation']);
$coordinator = function_exists('auth_view_user') ? (auth_view_user() ?? $data['coordinator']) : $data['coordinator'];
$detailUrl = $isEdit && $activity !== null
    ? 'activity-details.php?id=' . urlencode((string) $activity['id'])
    : 'activities.php';
?>
<form class="activity-form" id="activityForm" novalidate
      data-form-mode="<?= $isEdit ? 'edit' : 'create' ?>"
      data-detail-url="<?= e($detailUrl) ?>">
    <div class="form-alert" id="formAlert" role="alert" hidden>
        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
        <span>Please review the highlighted fields before continuing.</span>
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
                        <p class="field-error" id="activityTitleError" data-error-for="title" hidden></p>
                    </div>

                    <div class="field">
                        <label class="field-label" for="activityCategory">Category <span class="required-mark" aria-hidden="true">*</span></label>
                        <select class="form-select" id="activityCategory" name="category" required
                                aria-describedby="activityCategoryHelp activityCategoryError">
                            <option value="">Select a category</option>
                            <?php foreach ($categoryOptions as $category): ?>
                                <option value="<?= e($category) ?>"<?= $category === $values['category'] ? ' selected' : '' ?>><?= e($category) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="field-help" id="activityCategoryHelp">Demonstration options; the final list is pending clarification.</p>
                        <p class="field-error" id="activityCategoryError" data-error-for="category" hidden></p>
                    </div>

                    <div class="field">
                        <label class="field-label" for="activityOffice">Organizing office <span class="required-mark" aria-hidden="true">*</span></label>
                        <select class="form-select" id="activityOffice" name="office" required
                                aria-describedby="activityOfficeHelp activityOfficeError">
                            <option value="">Select an office</option>
                            <?php foreach ($officeOptions as $office): ?>
                                <option value="<?= e($office) ?>"<?= $office === $values['office'] ? ' selected' : '' ?>><?= e($office) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="field-help" id="activityOfficeHelp">Demonstration options; the final list is pending clarification.</p>
                        <p class="field-error" id="activityOfficeError" data-error-for="office" hidden></p>
                    </div>

                    <div class="field field--full">
                        <label class="field-label" for="activityDescription">Description <span class="required-mark" aria-hidden="true">*</span></label>
                        <textarea class="form-input form-textarea" id="activityDescription" name="description"
                                  rows="7" maxlength="1500" required
                                  aria-describedby="activityDescriptionHelp activityDescriptionError"><?= e($values['description']) ?></textarea>
                        <p class="field-help" id="activityDescriptionHelp">Explain what will happen, who should join, and what to bring. Line breaks are preserved.</p>
                        <p class="field-error" id="activityDescriptionError" data-error-for="description" hidden></p>
                    </div>

                    <div class="field field--full">
                        <label class="field-label" for="activityLocation">Location <span class="required-mark" aria-hidden="true">*</span></label>
                        <input class="form-input" type="text" id="activityLocation" name="location"
                               value="<?= e($values['location']) ?>" maxlength="160" required
                               aria-describedby="activityLocationError">
                        <p class="field-error" id="activityLocationError" data-error-for="location" hidden></p>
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

                <div class="field-grid field-grid--schedule">
                    <div class="field">
                        <label class="field-label" for="activityStartDate">Start date <span class="required-mark" aria-hidden="true">*</span></label>
                        <input class="form-input" type="date" id="activityStartDate" name="start_date"
                               value="<?= e($values['start_date']) ?>" required
                               aria-describedby="activityStartDateError">
                        <p class="field-error" id="activityStartDateError" data-error-for="start_date" hidden></p>
                    </div>

                    <div class="field">
                        <label class="field-label" for="activityStartTime">Start time <span class="required-mark" aria-hidden="true">*</span></label>
                        <input class="form-input" type="time" id="activityStartTime" name="start_time"
                               value="<?= e($values['start_time']) ?>" required
                               aria-describedby="activityStartTimeError">
                        <p class="field-error" id="activityStartTimeError" data-error-for="start_time" hidden></p>
                    </div>

                    <div class="field">
                        <label class="field-label" for="activityEndTime">End time <span class="required-mark" aria-hidden="true">*</span></label>
                        <input class="form-input" type="time" id="activityEndTime" name="end_time"
                               value="<?= e($values['end_time']) ?>" required
                               aria-describedby="activityEndTimeError">
                        <p class="field-error" id="activityEndTimeError" data-error-for="end_time" hidden></p>
                    </div>

                    <div class="field">
                        <label class="field-label" for="activityDeadline">Registration deadline <span class="required-mark" aria-hidden="true">*</span></label>
                        <input class="form-input" type="date" id="activityDeadline" name="deadline"
                               value="<?= e($values['deadline']) ?>" required
                               aria-describedby="activityDeadlineHelp activityDeadlineError">
                        <p class="field-help" id="activityDeadlineHelp">Registration closes at this date or when capacity is reached.</p>
                        <p class="field-error" id="activityDeadlineError" data-error-for="deadline" hidden></p>
                    </div>
                </div>
                <p class="section-footnote">Times are treated as local barangay time in this preview. Timezone handling remains pending clarification.</p>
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
                                <input class="choice-input" type="radio" name="participation" value="<?= e($value) ?>"
                                    <?= $values['participation'] === $value ? 'checked' : '' ?>>
                                <span class="choice-marker" aria-hidden="true"></span>
                                <span class="choice-icon" aria-hidden="true"><i class="bi <?= e($option['icon']) ?>"></i></span>
                                <span class="choice-copy">
                                    <strong><?= e($option['title']) ?></strong>
                                    <small><?= e($option['copy']) ?></small>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="field-error" data-error-for="participation" hidden></p>
                </fieldset>

                <div class="field-grid field-grid--capacity">
                    <div class="field capacity-field" data-capacity-field="attendees"<?= $includesAttendees ? '' : ' hidden' ?>>
                        <label class="field-label" for="attendeeCapacity">Attendee capacity <span class="required-mark" aria-hidden="true">*</span></label>
                        <input class="form-input" type="number" id="attendeeCapacity" name="attendees_capacity"
                               value="<?= e($values['attendees_capacity']) ?>" min="1" step="1" inputmode="numeric"
                               <?= $includesAttendees ? '' : 'disabled' ?>
                               aria-describedby="attendeeCapacityError">
                        <p class="field-error" id="attendeeCapacityError" data-error-for="attendees_capacity" hidden></p>
                    </div>

                    <div class="field capacity-field" data-capacity-field="volunteers"<?= $includesVolunteers ? '' : ' hidden' ?>>
                        <label class="field-label" for="volunteerCapacity">Volunteer capacity <span class="required-mark" aria-hidden="true">*</span></label>
                        <input class="form-input" type="number" id="volunteerCapacity" name="volunteers_capacity"
                               value="<?= e($values['volunteers_capacity']) ?>" min="1" step="1" inputmode="numeric"
                               <?= $includesVolunteers ? '' : 'disabled' ?>
                               aria-describedby="volunteerCapacityError">
                        <p class="field-error" id="volunteerCapacityError" data-error-for="volunteers_capacity" hidden></p>
                    </div>
                </div>

                <fieldset class="field field--full identity-field">
                    <legend class="field-label">Require proof of identity? <span class="required-mark" aria-hidden="true">*</span></legend>
                    <div class="choice-inline" id="identityChoices">
                        <label class="choice-chip">
                            <input class="choice-input" type="radio" name="require_id" value="yes"
                                <?= $values['require_id'] ? 'checked' : '' ?>>
                            <span>Yes</span>
                        </label>
                        <label class="choice-chip">
                            <input class="choice-input" type="radio" name="require_id" value="no"
                                <?= !$values['require_id'] ? 'checked' : '' ?>>
                            <span>No</span>
                        </label>
                    </div>
                    <p class="field-help">When required, residents may upload proof of identity. Accepted file types and size limits remain pending clarification.</p>
                    <p class="field-error" data-error-for="require_id" hidden></p>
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
                               value="<?= e($values['creator_name']) ?>" maxlength="120"
                               aria-describedby="activityCreatorHelp">
                        <p class="field-help" id="activityCreatorHelp">Optional. Use this for the person, office, or group credited on the activity. The signed-in account is stored separately.</p>
                    </div>

                    <div class="field">
                        <label class="field-label" for="activityPoster">Poster</label>
                        <div class="file-control">
                            <input class="file-input" type="file" id="activityPoster" name="poster" accept="image/*"
                                   aria-describedby="activityPosterHelp">
                            <label class="file-button" for="activityPoster">
                                <i class="bi bi-image" aria-hidden="true"></i>
                                <span>Choose image</span>
                            </label>
                            <span class="file-name" id="activityPosterName">No file chosen</span>
                        </div>
                        <p class="field-help" id="activityPosterHelp">Optional. The selected image is previewed locally and is not uploaded. Accepted formats and size limits remain pending clarification.</p>
                    </div>
                </div>
            </section>

            <div class="form-actions">
                <button class="btn btn--primary" type="submit">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                    <span><?= $isEdit ? 'Review changes' : 'Review activity' ?></span>
                </button>
                <a class="btn btn--quiet" href="<?= e($detailUrl) ?>">Cancel</a>
                <span class="form-actions-note">Preview only — nothing is saved.</span>
            </div>
        </div>

        <aside class="form-aside" aria-label="Live activity preview">
            <div class="form-preview" aria-live="polite">
                <div class="form-preview-head">
                    <span class="preview-label">Live preview</span>
                    <span class="status-pill status-pill--draft">
                        <span class="status-dot" aria-hidden="true"></span>
                        Draft preview
                    </span>
                </div>

                <div class="form-preview-poster" id="formPreviewPoster">
                    <div class="poster-placeholder poster-placeholder--small" id="formPreviewPlaceholder">
                        <span class="poster-date" aria-hidden="true">
                            <span data-preview-day><?= e($values['start_date'] !== '' ? activity_date_parts($values['start_date'])['day'] : '--') ?></span>
                            <span data-preview-month><?= e($values['start_date'] !== '' ? activity_date_parts($values['start_date'])['month'] : '---') ?></span>
                        </span>
                        <i class="bi bi-image" aria-hidden="true"></i>
                        <span class="poster-caption">Optional poster</span>
                    </div>
                    <img id="formPreviewImage" src="" alt="" hidden>
                </div>

                <span class="chip" data-preview-category><?= e($values['category'] !== '' ? $values['category'] : 'Category') ?></span>
                <h3 class="form-preview-title" data-preview-title><?= e($values['title'] !== '' ? $values['title'] : 'Untitled activity') ?></h3>
                <p class="form-preview-copy" data-preview-copy>
                    <?= e($values['description'] !== '' ? mb_strimwidth($values['description'], 0, 150, '…') : 'Add a title and description to preview the activity summary.') ?>
                </p>

                <dl class="preview-list">
                    <div>
                        <dt>Date</dt>
                        <dd data-preview-date><?= e($values['start_date'] !== '' ? activity_date_label($values['start_date']) : 'Not set') ?></dd>
                    </div>
                    <div>
                        <dt>Time</dt>
                        <dd data-preview-time><?= e(($values['start_time'] !== '' || $values['end_time'] !== '') ? trim($values['start_time'] . ' – ' . $values['end_time']) : 'Not set') ?></dd>
                    </div>
                    <div>
                        <dt>Location</dt>
                        <dd data-preview-location><?= e($values['location'] !== '' ? $values['location'] : 'Not set') ?></dd>
                    </div>
                    <div>
                        <dt>Participation</dt>
                        <dd data-preview-participation><?= e($values['participation'] !== '' ? activity_participation_label($values['participation']) : 'Not set') ?></dd>
                    </div>
                    <div>
                        <dt>Deadline</dt>
                        <dd data-preview-deadline><?= e($values['deadline'] !== '' ? activity_date_label($values['deadline']) : 'Not set') ?></dd>
                    </div>
                </dl>
            </div>

            <div class="preview-callout">
                <i class="bi bi-cone-striped" aria-hidden="true"></i>
                <p><strong>Preview only.</strong> Form checks happen in your browser. No activity is created or updated.</p>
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
    <h2 class="dialog-title" id="formPreviewDialogTitle">Ready for review</h2>
    <p class="dialog-copy" id="formPreviewDialogBody">The visible fields passed the demonstration checks. In a later backend phase, this information would be submitted for <?= $isEdit ? 'an update' : 'a new activity' ?>.</p>

    <div class="dialog-summary" id="formPreviewSummary"></div>

    <div class="dialog-warning">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <span>This is a visual preview. Nothing has been saved and no record will change.</span>
    </div>

    <div class="dialog-actions">
        <button class="btn btn--quiet" type="button" data-dialog-close>Keep editing</button>
        <a class="btn btn--primary" id="formPreviewDestination" href="<?= e($detailUrl) ?>">
            <?= $isEdit ? 'Back to activity' : 'Back to activities' ?>
        </a>
    </div>
</dialog>
