/*
 * TulongGIS — Activity Management behavior.
 * Phase 2 UI prototype. Filters, form checks, and action confirmations are local
 * only. No backend calls, uploads, or data persistence.
 */
(function () {
    'use strict';

    function byId(id) {
        return document.getElementById(id);
    }

    function formatDate(value) {
        if (!value) {
            return '';
        }

        var parts = value.split('-');
        if (parts.length !== 3) {
            return value;
        }

        var date = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
        if (isNaN(date.getTime())) {
            return value;
        }

        return date.toLocaleDateString('en-GB', {
            day: 'numeric',
            month: 'short',
            year: 'numeric'
        });
    }

    function participationLabel(value) {
        var labels = {
            attendees: 'Attendees only',
            volunteers: 'Volunteers only',
            both: 'Attendees & volunteers'
        };

        return labels[value] || 'Not set';
    }

    function truncate(value, limit) {
        var text = (value || '').trim().replace(/\s+/g, ' ');
        if (text.length <= limit) {
            return text;
        }

        return text.slice(0, Math.max(0, limit - 1)).trim() + '…';
    }

    function radioValue(name) {
        var checked = document.querySelector('input[name="' + name + '"]:checked');

        return checked ? checked.value : '';
    }

    /* ---------------------------------------------------------------
       Listing: search and filters
       --------------------------------------------------------------- */
    var filterForm = byId('activityFilters');

    if (filterForm) {
        var searchInput = byId('activitySearch');
        var statusSelect = byId('statusFilter');
        var categorySelect = byId('categoryFilter');
        var resultCount = byId('activityResultCount');
        var emptyState = byId('activityEmpty');
        var emptyReset = byId('emptyReset');
        var entries = Array.prototype.slice.call(document.querySelectorAll('[data-activity-entry]'));

        function applyFilters() {
            var term = (searchInput ? searchInput.value : '').trim().toLowerCase();
            var status = statusSelect ? statusSelect.value : '';
            var category = categorySelect ? categorySelect.value : '';
            var visible = 0;

            entries.forEach(function (entry) {
                var matchesTerm = !term || (entry.getAttribute('data-search') || '').indexOf(term) !== -1;
                var matchesStatus = !status || entry.getAttribute('data-status') === status;
                var matchesCategory = !category || entry.getAttribute('data-category') === category;
                var matches = matchesTerm && matchesStatus && matchesCategory;

                entry.hidden = !matches;
                if (matches) {
                    visible++;
                }
            });

            if (resultCount) {
                resultCount.textContent = String(visible);
            }

            if (emptyState) {
                emptyState.hidden = visible !== 0;
            }
        }

        filterForm.addEventListener('submit', function (event) {
            event.preventDefault();
            applyFilters();
        });

        if (searchInput) {
            searchInput.addEventListener('input', applyFilters);
        }

        if (statusSelect) {
            statusSelect.addEventListener('change', applyFilters);
        }

        if (categorySelect) {
            categorySelect.addEventListener('change', applyFilters);
        }

        filterForm.addEventListener('reset', function () {
            window.setTimeout(applyFilters, 0);
            if (searchInput) {
                searchInput.focus();
            }
        });

        if (emptyReset) {
            emptyReset.addEventListener('click', function () {
                filterForm.reset();
                applyFilters();
                if (searchInput) {
                    searchInput.focus();
                }
            });
        }

        applyFilters();
    }

    /* ---------------------------------------------------------------
       Create/Edit form
       --------------------------------------------------------------- */
    var form = byId('activityForm');

    if (form) {
        var titleInput = byId('activityTitle');
        var categoryInput = byId('activityCategory');
        var officeInput = byId('activityOffice');
        var descriptionInput = byId('activityDescription');
        var locationInput = byId('activityLocation');
        var startDateInput = byId('activityStartDate');
        var startTimeInput = byId('activityStartTime');
        var endTimeInput = byId('activityEndTime');
        var deadlineInput = byId('activityDeadline');
        var attendeeCapacityInput = byId('attendeeCapacity');
        var volunteerCapacityInput = byId('volunteerCapacity');
        var posterInput = byId('activityPoster');
        var posterName = byId('activityPosterName');
        var previewImage = byId('formPreviewImage');
        var previewPlaceholder = byId('formPreviewPlaceholder');
        var previewTitle = form.querySelector('[data-preview-title]');
        var previewCopy = form.querySelector('[data-preview-copy]');
        var previewCategory = form.querySelector('[data-preview-category]');
        var previewDate = form.querySelector('[data-preview-date]');
        var previewTime = form.querySelector('[data-preview-time]');
        var previewLocation = form.querySelector('[data-preview-location]');
        var previewParticipation = form.querySelector('[data-preview-participation]');
        var previewDeadline = form.querySelector('[data-preview-deadline]');
        var previewDay = form.querySelector('[data-preview-day]');
        var previewMonth = form.querySelector('[data-preview-month]');
        var participationChoices = byId('participationChoices');
        var formAlert = byId('formAlert');
        var formDialog = byId('formPreviewDialog');
        var formPreviewSummary = byId('formPreviewSummary');
        var formPreviewDestination = byId('formPreviewDestination');

        function updatePreview() {
            if (previewTitle) {
                previewTitle.textContent = titleInput && titleInput.value.trim() !== ''
                    ? titleInput.value.trim()
                    : 'Untitled activity';
            }

            if (previewCopy) {
                previewCopy.textContent = descriptionInput && descriptionInput.value.trim() !== ''
                    ? truncate(descriptionInput.value, 150)
                    : 'Add a title and description to preview the activity summary.';
            }

            if (previewCategory) {
                previewCategory.textContent = categoryInput && categoryInput.value !== ''
                    ? categoryInput.value
                    : 'Category';
            }

            if (previewDate) {
                previewDate.textContent = startDateInput && startDateInput.value !== ''
                    ? formatDate(startDateInput.value)
                    : 'Not set';
            }

            if (previewTime) {
                var start = startTimeInput ? startTimeInput.value : '';
                var end = endTimeInput ? endTimeInput.value : '';
                previewTime.textContent = (start || end)
                    ? [start, end].filter(Boolean).join(' – ')
                    : 'Not set';
            }

            if (previewLocation) {
                previewLocation.textContent = locationInput && locationInput.value.trim() !== ''
                    ? locationInput.value.trim()
                    : 'Not set';
            }

            if (previewParticipation) {
                previewParticipation.textContent = participationLabel(radioValue('participation'));
            }

            if (previewDeadline) {
                previewDeadline.textContent = deadlineInput && deadlineInput.value !== ''
                    ? formatDate(deadlineInput.value)
                    : 'Not set';
            }

            if (startDateInput && startDateInput.value) {
                var parts = startDateInput.value.split('-');
                if (parts.length === 3) {
                    var date = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
                    if (!isNaN(date.getTime())) {
                        if (previewDay) {
                            previewDay.textContent = String(date.getDate());
                        }
                        if (previewMonth) {
                            previewMonth.textContent = date.toLocaleDateString('en-GB', { month: 'short' }).toUpperCase();
                        }
                    }
                }
            } else {
                if (previewDay) {
                    previewDay.textContent = '--';
                }
                if (previewMonth) {
                    previewMonth.textContent = '---';
                }
            }
        }

        function syncCapacityFields() {
            var type = radioValue('participation');
            var showAttendees = type === 'attendees' || type === 'both';
            var showVolunteers = type === 'volunteers' || type === 'both';

            form.querySelectorAll('[data-capacity-field]').forEach(function (field) {
                var key = field.getAttribute('data-capacity-field');
                var show = key === 'attendees' ? showAttendees : showVolunteers;
                var input = field.querySelector('input');

                field.hidden = !show;
                if (input) {
                    input.disabled = !show;
                    if (!show) {
                        clearError(input.name);
                    }
                }
            });
        }

        function controlFor(name) {
            return form.querySelector('[name="' + name + '"]');
        }

        function clearError(name) {
            if (!name) {
                return;
            }

            var error = form.querySelector('[data-error-for="' + name + '"]');
            if (error) {
                error.textContent = '';
                error.hidden = true;
            }

            form.querySelectorAll('[name="' + name + '"]').forEach(function (control) {
                control.classList.remove('is-invalid');
            });

            if (name === 'participation' && participationChoices) {
                participationChoices.classList.remove('choice-grid--error');
            }
        }

        function showError(name, message) {
            var error = form.querySelector('[data-error-for="' + name + '"]');
            if (error) {
                error.textContent = message;
                error.hidden = false;
            }

            var controls = form.querySelectorAll('[name="' + name + '"]');
            controls.forEach(function (control) {
                control.classList.add('is-invalid');
            });

            if (name === 'participation' && participationChoices) {
                participationChoices.classList.add('choice-grid--error');
            }

            return controls.length > 0 ? controls[0] : null;
        }

        function clearAllErrors() {
            form.querySelectorAll('[data-error-for]').forEach(function (error) {
                error.textContent = '';
                error.hidden = true;
            });
            form.querySelectorAll('.is-invalid').forEach(function (control) {
                control.classList.remove('is-invalid');
            });
            if (participationChoices) {
                participationChoices.classList.remove('choice-grid--error');
            }
            if (formAlert) {
                formAlert.hidden = true;
            }
        }

        function isPositiveWholeNumber(value) {
            if (value === '' || value === null) {
                return false;
            }

            var number = Number(value);

            return Number.isFinite(number) && number > 0 && Math.floor(number) === number;
        }

        function validateForm() {
            clearAllErrors();

            var errors = [];
            var firstInvalid = null;

            function fail(name, message) {
                errors.push(name);
                var control = showError(name, message);
                if (!firstInvalid) {
                    firstInvalid = control;
                }
            }

            if (!titleInput || titleInput.value.trim() === '') {
                fail('title', 'Enter an activity title.');
            }

            if (!categoryInput || categoryInput.value === '') {
                fail('category', 'Select a category.');
            }

            if (!officeInput || officeInput.value === '') {
                fail('office', 'Select an organizing office.');
            }

            if (!descriptionInput || descriptionInput.value.trim() === '') {
                fail('description', 'Add a short description of the activity.');
            }

            if (!locationInput || locationInput.value.trim() === '') {
                fail('location', 'Enter an activity location.');
            }

            if (!startDateInput || startDateInput.value === '') {
                fail('start_date', 'Select a start date.');
            }

            if (!startTimeInput || startTimeInput.value === '') {
                fail('start_time', 'Select a start time.');
            }

            if (!endTimeInput || endTimeInput.value === '') {
                fail('end_time', 'Select an end time.');
            } else if (startTimeInput && startTimeInput.value !== '' && endTimeInput.value <= startTimeInput.value) {
                fail('end_time', 'End time must be later than the start time.');
            }

            if (!deadlineInput || deadlineInput.value === '') {
                fail('deadline', 'Select a registration deadline.');
            }

            var participation = radioValue('participation');
            if (participation === '') {
                fail('participation', 'Select a participation type.');
            }

            if (participation === 'attendees' || participation === 'both') {
                if (!attendeeCapacityInput || !isPositiveWholeNumber(attendeeCapacityInput.value)) {
                    fail('attendees_capacity', 'Enter a whole-number attendee capacity greater than zero.');
                }
            }

            if (participation === 'volunteers' || participation === 'both') {
                if (!volunteerCapacityInput || !isPositiveWholeNumber(volunteerCapacityInput.value)) {
                    fail('volunteers_capacity', 'Enter a whole-number volunteer capacity greater than zero.');
                }
            }

            if (errors.length > 0) {
                if (formAlert) {
                    var alertText = formAlert.querySelector('span');
                    if (alertText) {
                        alertText.textContent = 'Please review ' + errors.length + (errors.length === 1 ? ' highlighted field' : ' highlighted fields') + ' before continuing.';
                    }
                    formAlert.hidden = false;
                }

                if (firstInvalid && typeof firstInvalid.focus === 'function') {
                    firstInvalid.focus();
                }

                return false;
            }

            return true;
        }

        function buildDialogSummary() {
            if (!formPreviewSummary) {
                return;
            }

            var rows = [
                ['Activity', titleInput && titleInput.value.trim() !== '' ? titleInput.value.trim() : 'Untitled activity'],
                ['Category', categoryInput && categoryInput.value !== '' ? categoryInput.value : 'Not set'],
                ['Office', officeInput && officeInput.value !== '' ? officeInput.value : 'Not set'],
                [
                    'Schedule',
                    [formatDate(startDateInput ? startDateInput.value : ''), [startTimeInput ? startTimeInput.value : '', endTimeInput ? endTimeInput.value : ''].filter(Boolean).join(' – ')].filter(Boolean).join(' · ') || 'Not set'
                ],
                ['Location', locationInput && locationInput.value.trim() !== '' ? locationInput.value.trim() : 'Not set'],
                ['Participation', participationLabel(radioValue('participation'))],
                ['Registration deadline', formatDate(deadlineInput ? deadlineInput.value : '') || 'Not set']
            ];

            formPreviewSummary.replaceChildren();

            var list = document.createElement('dl');
            list.className = 'dialog-summary-list';

            rows.forEach(function (row) {
                var item = document.createElement('div');
                var label = document.createElement('dt');
                var value = document.createElement('dd');

                label.textContent = row[0];
                value.textContent = row[1];
                item.appendChild(label);
                item.appendChild(value);
                list.appendChild(item);
            });

            formPreviewSummary.appendChild(list);
        }

        function openDialog(dialog) {
            if (!dialog) {
                return;
            }

            if (typeof dialog.showModal === 'function') {
                dialog.showModal();
            } else {
                dialog.setAttribute('open', '');
            }
        }

        function closeDialog(dialog) {
            if (!dialog) {
                return;
            }

            if (typeof dialog.close === 'function') {
                dialog.close();
            } else {
                dialog.removeAttribute('open');
            }
        }

        form.addEventListener('input', function (event) {
            if (event.target && event.target.name) {
                clearError(event.target.name);
            }
            updatePreview();
        });

        form.addEventListener('change', function (event) {
            if (event.target && event.target.name === 'participation') {
                clearError('participation');
                syncCapacityFields();
            }

            if (event.target && (event.target.name === 'attendees_capacity' || event.target.name === 'volunteers_capacity')) {
                clearError(event.target.name);
            }

            updatePreview();
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            if (!validateForm()) {
                return;
            }

            buildDialogSummary();
            if (formPreviewDestination) {
                formPreviewDestination.setAttribute('href', form.getAttribute('data-detail-url') || 'activities.php');
            }
            openDialog(formDialog);
        });

        if (posterInput) {
            posterInput.addEventListener('change', function () {
                var file = posterInput.files && posterInput.files[0] ? posterInput.files[0] : null;

                if (posterName) {
                    posterName.textContent = file ? file.name : 'No file chosen';
                }

                if (!file || !file.type || file.type.indexOf('image/') !== 0) {
                    if (previewImage) {
                        previewImage.hidden = true;
                        previewImage.removeAttribute('src');
                    }
                    if (previewPlaceholder) {
                        previewPlaceholder.hidden = false;
                    }
                    return;
                }

                var reader = new FileReader();
                reader.onload = function (loadEvent) {
                    if (previewImage) {
                        previewImage.src = String(loadEvent.target.result);
                        previewImage.alt = 'Selected poster preview';
                        previewImage.hidden = false;
                    }
                    if (previewPlaceholder) {
                        previewPlaceholder.hidden = true;
                    }
                };
                reader.readAsDataURL(file);
            });
        }

        form.querySelectorAll('input[name="participation"]').forEach(function (radio) {
            radio.addEventListener('change', syncCapacityFields);
        });

        syncCapacityFields();
        updatePreview();
    }

    /* ---------------------------------------------------------------
       Activity detail: preview-only status actions
       --------------------------------------------------------------- */
    var actionDialog = byId('activityActionDialog');

    if (actionDialog) {
        var actionButtons = Array.prototype.slice.call(document.querySelectorAll('[data-activity-action]'));
        var actionTitle = byId('actionDialogTitle');
        var actionBody = byId('actionDialogBody');
        var actionActivity = byId('actionDialogActivity');
        var actionRef = byId('actionDialogRef');
        var actionNoteWrap = byId('actionDialogNoteWrap');
        var actionNote = byId('actionDialogNote');
        var actionConfirm = byId('actionDialogConfirm');
        var actionNotice = byId('activityActionNotice');
        var currentAction = null;

        var actionCopy = {
            publish: {
                title: 'Publish this activity?',
                body: 'This preview shows how publishing would make the activity visible to guests in the full system. It would also move the record out of draft.'
            },
            postpone: {
                title: 'Postpone this activity?',
                body: 'This preview shows how a postponement would be recorded. In a later workflow, the schedule would be updated and the reason kept with the activity.'
            },
            cancel: {
                title: 'Cancel this activity?',
                body: 'This preview shows how cancellation would be recorded. In a later workflow, the activity would stop accepting registrations and the reason would be retained.'
            },
            complete: {
                title: 'Complete this activity?',
                body: 'This preview shows how the activity would be marked complete. In a later workflow, the record would move to the completed group.'
            }
        };

        function showActionNotice(message) {
            if (!actionNotice) {
                return;
            }

            var text = actionNotice.querySelector('span');
            if (text) {
                text.textContent = message;
            }
            actionNotice.hidden = false;
        }

        actionButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                var action = button.getAttribute('data-activity-action');
                var copy = actionCopy[action] || {
                    title: 'Confirm action',
                    body: 'This preview shows how this status action would be presented.'
                };

                currentAction = {
                    key: action,
                    label: button.getAttribute('data-action-label') || action,
                    title: button.getAttribute('data-activity-title') || 'this activity'
                };

                if (actionTitle) {
                    actionTitle.textContent = copy.title;
                }
                if (actionBody) {
                    actionBody.textContent = copy.body;
                }
                if (actionActivity) {
                    actionActivity.textContent = currentAction.title;
                }
                if (actionRef) {
                    actionRef.textContent = button.getAttribute('data-activity-ref') || '';
                }
                if (actionNoteWrap) {
                    actionNoteWrap.hidden = action !== 'postpone' && action !== 'cancel';
                }
                if (actionNote) {
                    actionNote.value = '';
                }
                if (actionConfirm) {
                    actionConfirm.textContent = 'Confirm ' + currentAction.label.toLowerCase() + ' preview';
                }

                if (typeof actionDialog.showModal === 'function') {
                    actionDialog.showModal();
                } else {
                    actionDialog.setAttribute('open', '');
                }
            });
        });

        if (actionConfirm) {
            actionConfirm.addEventListener('click', function () {
                if (!currentAction) {
                    return;
                }

                closeDialog(actionDialog);
                showActionNotice(currentAction.label + ' preview confirmed for “' + currentAction.title + '”. Nothing was saved.');
                currentAction = null;
            });
        }
    }

    /* ---------------------------------------------------------------
       Dialog utilities shared by all activity pages
       --------------------------------------------------------------- */
    document.querySelectorAll('dialog').forEach(function (dialog) {
        dialog.querySelectorAll('[data-dialog-close]').forEach(function (button) {
            button.addEventListener('click', function () {
                closeDialog(dialog);
            });
        });

        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                var rect = dialog.getBoundingClientRect();
                var inside = event.clientX >= rect.left && event.clientX <= rect.right
                    && event.clientY >= rect.top && event.clientY <= rect.bottom;

                if (!inside) {
                    closeDialog(dialog);
                }
            }
        });
    });

    function closeDialog(dialog) {
        if (!dialog) {
            return;
        }

        if (typeof dialog.close === 'function') {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
    }
})();
