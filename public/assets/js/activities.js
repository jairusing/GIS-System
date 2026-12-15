/*
 * TulongGIS — Activity Management behavior.
 * Search/filter, form checks, and status dialogs. Saving happens on the server.
 */
(function () {
    'use strict';

    function byId(id) {
        return document.getElementById(id);
    }

    function radioValue(name) {
        var checked = document.querySelector('input[name="' + name + '"]:checked');

        return checked ? checked.value : '';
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

    /* ---------------------------------------------------------------
       Listing: search and filters
       --------------------------------------------------------------- */
    var filterForm = byId('activityFilters');

    if (filterForm && filterForm.getAttribute('data-server-filters') !== '1') {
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
        var deadlineInput = byId('activityDeadline');
        var attendeeCapacityInput = byId('attendeeCapacity');
        var volunteerCapacityInput = byId('volunteerCapacity');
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
        var formPreviewSubmit = byId('formPreviewSubmit');
        var sessionRows = byId('sessionRows');
        var addSession = byId('addSession');

        function sessionInputs() {
            return Array.prototype.slice.call(form.querySelectorAll('[data-session-row]')).map(function (row) {
                return {
                    row: row,
                    date: row.querySelector('[name="session_date[]"]'),
                    start: row.querySelector('[name="session_start[]"]'),
                    end: row.querySelector('[name="session_end[]"]')
                };
            });
        }

        function renumberSessions() {
            sessionInputs().forEach(function (session, index) {
                var number = index + 1;
                if (session.date) {
                    session.date.id = 'sessionDate' + number;
                }
                if (session.start) {
                    session.start.id = 'sessionStart' + number;
                }
                if (session.end) {
                    session.end.id = 'sessionEnd' + number;
                }

                var labels = session.row.querySelectorAll('label');
                if (labels[0]) {
                    labels[0].textContent = 'Session ' + number + ' date';
                    labels[0].setAttribute('for', 'sessionDate' + number);
                }
                if (labels[1]) {
                    labels[1].textContent = 'Start time';
                    labels[1].setAttribute('for', 'sessionStart' + number);
                }
                if (labels[2]) {
                    labels[2].textContent = 'End time';
                    labels[2].setAttribute('for', 'sessionEnd' + number);
                }
            });
        }

        function syncCapacityFields() {
            var type = radioValue('participation_type');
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

        function updatePreview() {
            var first = sessionInputs()[0] || null;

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
                    ? (categoryInput.options[categoryInput.selectedIndex] || {}).text || 'Category'
                    : 'Category';
            }

            if (previewDate) {
                previewDate.textContent = first && first.date && first.date.value !== ''
                    ? formatDate(first.date.value)
                    : 'Not set';
            }

            if (previewTime) {
                var start = first && first.start ? first.start.value : '';
                var end = first && first.end ? first.end.value : '';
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
                previewParticipation.textContent = participationLabel(radioValue('participation_type'));
            }

            if (previewDeadline) {
                previewDeadline.textContent = deadlineInput && deadlineInput.value !== ''
                    ? formatDate(deadlineInput.value)
                    : 'Not set';
            }

            if (first && first.date && first.date.value) {
                var parts = first.date.value.split('-');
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

        function clearError(name) {
            if (!name) {
                return;
            }

            var error = form.querySelector('[data-error-for="' + name + '"]');
            if (error) {
                error.textContent = '';
                error.hidden = true;
            }

            var controls = name === 'sessions'
                ? form.querySelectorAll('[name="session_date[]"], [name="session_start[]"], [name="session_end[]"]')
                : form.querySelectorAll('[name="' + name + '"]');
            controls.forEach(function (control) {
                control.classList.remove('is-invalid');
                control.removeAttribute('aria-invalid');
            });

            if (name === 'participation_type' && participationChoices) {
                participationChoices.classList.remove('choice-grid--error');
            }
        }

        function showError(name, message) {
            var error = form.querySelector('[data-error-for="' + name + '"]');
            if (error) {
                error.textContent = message;
                error.hidden = false;
            }

            var controls = name === 'sessions'
                ? form.querySelectorAll('[name="session_date[]"], [name="session_start[]"], [name="session_end[]"]')
                : form.querySelectorAll('[name="' + name + '"]');
            controls.forEach(function (control) {
                control.classList.add('is-invalid');
                control.setAttribute('aria-invalid', 'true');
            });

            if (name === 'participation_type' && participationChoices) {
                participationChoices.classList.add('choice-grid--error');
            }

            if (controls.length > 0) {
                return controls[0];
            }

            return name === 'sessions' ? form.querySelector('[name="session_date[]"]') : null;
        }

        function clearAllErrors() {
            form.querySelectorAll('[data-error-for]').forEach(function (error) {
                error.textContent = '';
                error.hidden = true;
            });
            form.querySelectorAll('.is-invalid').forEach(function (control) {
                control.classList.remove('is-invalid');
                control.removeAttribute('aria-invalid');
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
                fail('category_id', 'Select a category.');
            }

            if (!officeInput || officeInput.value === '') {
                fail('organizing_office_id', 'Select an organizing office.');
            }

            if (!descriptionInput || descriptionInput.value.trim() === '') {
                fail('description', 'Add a short description of the activity.');
            }

            if (!locationInput || locationInput.value.trim() === '') {
                fail('location', 'Enter an activity location.');
            }

            if (!deadlineInput || deadlineInput.value === '') {
                fail('registration_deadline', 'Select a registration deadline.');
            }

            var sessions = sessionInputs();
            if (sessions.length === 0) {
                fail('sessions', 'Add at least one activity session.');
            }

            var startTimes = {};
            sessions.forEach(function (session, index) {
                var label = 'Session ' + (index + 1) + ' ';
                if (!session.date || session.date.value === '') {
                    fail('sessions', label + 'needs a date.');
                } else if (!session.start || session.start.value === '') {
                    fail('sessions', label + 'needs a start time.');
                } else if (!session.end || session.end.value === '') {
                    fail('sessions', label + 'needs an end time.');
                } else if (session.end.value <= session.start.value) {
                    fail('sessions', label + 'must end after it starts.');
                }

                if (session.date && session.date.value !== '' && session.start && session.start.value !== '') {
                    var startKey = session.date.value + ' ' + session.start.value;
                    if (startTimes[startKey]) {
                        fail('sessions', 'Session ' + startTimes[startKey] + ' and ' + label.trim()
                            + ' cannot have the same start time.');
                    } else {
                        startTimes[startKey] = index + 1;
                    }
                }
            });

            var participation = radioValue('participation_type');
            if (participation === '') {
                fail('participation_type', 'Select a participation type.');
            }

            if (participation === 'attendees' || participation === 'both') {
                if (!attendeeCapacityInput || !isPositiveWholeNumber(attendeeCapacityInput.value)) {
                    fail('attendee_capacity', 'Enter a whole-number attendee capacity greater than zero.');
                }
            }

            if (participation === 'volunteers' || participation === 'both') {
                if (!volunteerCapacityInput || !isPositiveWholeNumber(volunteerCapacityInput.value)) {
                    fail('volunteer_capacity', 'Enter a whole-number volunteer capacity greater than zero.');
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

            var first = sessionInputs()[0] || null;
            var categoryText = categoryInput && categoryInput.value !== ''
                ? (categoryInput.options[categoryInput.selectedIndex] || {}).text || 'Not set'
                : 'Not set';
            var officeText = officeInput && officeInput.value !== ''
                ? (officeInput.options[officeInput.selectedIndex] || {}).text || 'Not set'
                : 'Not set';
            var scheduleDate = first && first.date ? formatDate(first.date.value) : '';
            var scheduleTime = first
                ? [first.start ? first.start.value : '', first.end ? first.end.value : ''].filter(Boolean).join(' – ')
                : '';
            var rows = [
                ['Activity', titleInput && titleInput.value.trim() !== '' ? titleInput.value.trim() : 'Untitled activity'],
                ['Category', categoryText],
                ['Office', officeText],
                ['First session', [scheduleDate, scheduleTime].filter(Boolean).join(' · ') || 'Not set'],
                ['Location', locationInput && locationInput.value.trim() !== '' ? locationInput.value.trim() : 'Not set'],
                ['Participation', participationLabel(radioValue('participation_type'))],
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

        form.addEventListener('input', function (event) {
            if (event.target && event.target.name) {
                if (event.target.name.indexOf('session_') === 0) {
                    clearError('sessions');
                } else {
                    clearError(event.target.name);
                }
            }
            updatePreview();
        });

        form.addEventListener('change', function (event) {
            if (event.target && event.target.name === 'participation_type') {
                clearError('participation_type');
                syncCapacityFields();
            }

            if (event.target && (event.target.name === 'attendee_capacity' || event.target.name === 'volunteer_capacity')) {
                clearError(event.target.name);
            }

            updatePreview();
        });

        form.addEventListener('submit', function (event) {
            if (form.dataset.confirmed === '1') {
                return;
            }

            event.preventDefault();

            if (!validateForm()) {
                return;
            }

            buildDialogSummary();
            openDialog(formDialog);
        });

        if (formPreviewSubmit) {
            formPreviewSubmit.addEventListener('click', function () {
                form.dataset.confirmed = '1';
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            });
        }

        if (addSession) {
            addSession.addEventListener('click', function () {
                var rows = sessionInputs();
                if (rows.length === 0) {
                    return;
                }

                var clone = rows[rows.length - 1].row.cloneNode(true);
                clone.querySelectorAll('input').forEach(function (input) {
                    input.value = '';
                    input.classList.remove('is-invalid');
                    input.removeAttribute('aria-invalid');
                });
                sessionRows.appendChild(clone);
                clearError('sessions');
                renumberSessions();
                updatePreview();
                var inputs = clone.querySelectorAll('input');
                if (inputs[0]) {
                    inputs[0].focus();
                }
            });
        }

        if (sessionRows) {
            sessionRows.addEventListener('click', function (event) {
                var button = event.target.closest('[data-remove-session]');
                if (!button) {
                    return;
                }

                var row = button.closest('[data-session-row]');
                var rows = sessionInputs();
                if (rows.length <= 1) {
                    row.querySelectorAll('input').forEach(function (input) {
                        input.value = '';
                    });
                } else {
                    row.remove();
                }

                clearError('sessions');
                renumberSessions();
                updatePreview();
            });
        }

        form.querySelectorAll('input[name="participation_type"]').forEach(function (radio) {
            radio.addEventListener('change', syncCapacityFields);
        });

        syncCapacityFields();
        renumberSessions();
        updatePreview();
    }

    /* ---------------------------------------------------------------
       Activity detail: status actions
       --------------------------------------------------------------- */
    var actionDialog = byId('activityActionDialog');

    if (actionDialog) {
        var actionButtons = Array.prototype.slice.call(document.querySelectorAll('[data-activity-action]'));
        var actionInput = byId('actionDialogAction');
        var actionTitle = byId('actionDialogTitle');
        var actionBody = byId('actionDialogBody');
        var actionActivity = byId('actionDialogActivity');
        var actionRef = byId('actionDialogRef');
        var actionNoteWrap = byId('actionDialogNoteWrap');
        var actionNote = byId('actionDialogNote');
        var actionConfirm = byId('actionDialogConfirm');

        var actionCopy = {
            publish: {
                title: 'Publish this activity?',
                body: 'Publishing makes the activity visible to guests and moves it out of draft.'
            },
            postpone: {
                title: 'Postpone this activity?',
                body: 'The activity is marked postponed and can be published again later.'
            },
            cancel: {
                title: 'Cancel this activity?',
                body: 'Cancellation closes the activity. The record becomes read-only and keeps its history.'
            },
            complete: {
                title: 'Complete this activity?',
                body: 'Completing the activity closes the record. It becomes read-only and keeps its history.'
            }
        };

        actionButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                var action = button.getAttribute('data-activity-action');
                var copy = actionCopy[action] || {
                    title: 'Confirm action',
                    body: 'This saves the status change.'
                };
                var label = button.getAttribute('data-action-label') || action;

                if (actionInput) {
                    actionInput.value = action;
                }
                if (actionTitle) {
                    actionTitle.textContent = copy.title;
                }
                if (actionBody) {
                    actionBody.textContent = copy.body;
                }
                if (actionActivity) {
                    actionActivity.textContent = button.getAttribute('data-activity-title') || 'this activity';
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
                    actionConfirm.textContent = 'Confirm ' + label.toLowerCase();
                }

                openDialog(actionDialog);
            });
        });
    }

    /* ---------------------------------------------------------------
       Dialog utilities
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
})();
