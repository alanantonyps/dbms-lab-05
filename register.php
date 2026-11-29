<?php
include 'db.php';

$success_msg = isset($_GET['success']) ? "Participant registered successfully!" : "";
$error_msg   = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_p_name     = trim($_POST['new_p_name'] ?? '');
    $new_p_college  = trim($_POST['new_p_college'] ?? '');
    $new_p_phone    = trim($_POST['new_p_phone'] ?? '');
    $participant_id = $_POST['participant_id'] ?? '';

    $new_e_name  = trim($_POST['new_e_name'] ?? '');
    $new_e_venue = trim($_POST['new_e_venue'] ?? '');
    $new_e_date  = trim($_POST['new_e_date'] ?? '');
    $event_id    = $_POST['event_id'] ?? '';

    $reg_date  = $_POST['reg_date'] ?? '';
    $team_name = trim($_POST['team_name'] ?? '');

    // Server-side enforcement of mutual exclusivity
    // If a dropdown value is selected, ignore the "new" fields (and vice versa)
    if (!empty($participant_id)) {
        $new_p_name = $new_p_college = $new_p_phone = '';
    }
    if (!empty($event_id)) {
        $new_e_name = $new_e_venue = $new_e_date = '';
    }

    $has_new_p  = ($new_p_name !== '' || $new_p_college !== '' || $new_p_phone !== '');
    $full_new_p = ($new_p_name !== '' && $new_p_college !== '' && $new_p_phone !== '');

    $has_new_e  = ($new_e_name !== '' || $new_e_venue !== '' || $new_e_date !== '');
    $full_new_e = ($new_e_name !== '' && $new_e_venue !== '' && $new_e_date !== '');

    if ($has_new_p && !$full_new_p) {
        $error_msg = "Please fill in all three fields (Name, College, Phone) to add a new participant.";
    } elseif ($has_new_e && !$full_new_e) {
        $error_msg = "Please fill in all three fields (Event Name, Venue, Event Date) to add a new event.";
    } else {
        mysqli_begin_transaction($conn);
        try {
            // 1. Participant — new OR dropdown
            if ($full_new_p) {
                $stmt_p = mysqli_prepare($conn, "INSERT INTO participant (name, college, phone) VALUES (?, ?, ?)");
                mysqli_stmt_bind_param($stmt_p, "sss", $new_p_name, $new_p_college, $new_p_phone);
                mysqli_stmt_execute($stmt_p);
                $participant_id = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt_p);
            }

            // 2. Event — new OR dropdown
            if ($full_new_e) {
                $stmt_e = mysqli_prepare($conn, "INSERT INTO events (event_name, venue, event_date) VALUES (?, ?, ?)");
                mysqli_stmt_bind_param($stmt_e, "sss", $new_e_name, $new_e_venue, $new_e_date);
                mysqli_stmt_execute($stmt_e);
                $event_id = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt_e);
            }

            // 3. Registration
            if (!empty($participant_id) && !empty($event_id) && !empty($reg_date) && !empty($team_name)) {
                $stmt = mysqli_prepare($conn, "INSERT INTO registration (participant_id, event_id, reg_date, team_name) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "iiss", $participant_id, $event_id, $reg_date, $team_name);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                mysqli_commit($conn);
                header("Location: register.php?success=1");
                exit();
            } else {
                mysqli_rollback($conn);
                $error_msg = "Please select or enter both a Participant and an Event, and fill in Team Name and Date.";
            }
        } catch (mysqli_sql_exception $e) {
            mysqli_rollback($conn);
            if ($e->getCode() === 1062) {
                $error_msg = "This participant is already registered for the selected event.";
            } else {
                $error_msg = "Error: " . $e->getMessage();
            }
        }
    }
}

$participants = mysqli_query($conn, "SELECT participant_id, name, college FROM participant ORDER BY name ASC");
// IMPORTANT: include event_date so JS can auto-fill it
$events = mysqli_query($conn, "SELECT event_id, event_name, venue, event_date FROM events ORDER BY event_id ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Registration</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="page-container">
        <h2>College Fest Event Registration</h2>

        <?php if (!empty($success_msg)): ?>
            <p class="msg msg-success"><?= htmlspecialchars($success_msg) ?></p>
        <?php endif; ?>
        <?php if (!empty($error_msg)): ?>
            <p class="msg msg-error"><?= htmlspecialchars($error_msg) ?></p>
        <?php endif; ?>

        <form method="POST" action="">

            <!-- ================= PARTICIPANT ================= -->
            <div class="form-section" id="participantSection">
                <h3>1. Select Existing Participant OR Add New</h3>

                <div class="field-group">
                    <label class="field-label" for="participant_id">Select Existing Participant:</label>
                    <select name="participant_id" id="participant_id">
                        <option value="">-- Choose Participant --</option>
                        <?php while ($row = mysqli_fetch_assoc($participants)): ?>
                            <option value="<?= (int)$row['participant_id'] ?>">
                                <?= htmlspecialchars($row['name'] . " (" . $row['college'] . ")") ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <span class="sub-label" id="pSubLabel">OR Enter New Participant Details:</span>

                <div id="newParticipantBlock">
                    <div class="field-group">
                        <label class="field-label">Name:</label>
                        <input type="text" name="new_p_name" id="new_p_name" placeholder="Participant Name">
                    </div>
                    <div class="field-group">
                        <label class="field-label">College:</label>
                        <input type="text" name="new_p_college" id="new_p_college" placeholder="College Name">
                    </div>
                    <div class="field-group">
                        <label class="field-label">Phone:</label>
                        <input type="text" name="new_p_phone" id="new_p_phone" placeholder="Phone Number">
                    </div>
                </div>
            </div>

            <hr>

            <!-- ================= EVENT ================= -->
            <div class="form-section" id="eventSection">
                <h3>2. Select Existing Event OR Add New</h3>

                <div class="field-group">
                    <label class="field-label" for="event_id">Select Existing Event:</label>
                    <select name="event_id" id="event_id">
                        <option value="">-- Choose Event --</option>
                        <?php while ($row = mysqli_fetch_assoc($events)): ?>
                            <option
                                value="<?= (int)$row['event_id'] ?>"
                                data-event-date="<?= htmlspecialchars($row['event_date']) ?>"
                                data-event-name="<?= htmlspecialchars($row['event_name']) ?>"
                                data-event-venue="<?= htmlspecialchars($row['venue']) ?>">
                                <?= htmlspecialchars($row['event_name'] . " @ " . $row['venue']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <span class="sub-label" id="eSubLabel">OR Enter New Event Details:</span>

                <div id="newEventBlock">
                    <div class="field-group">
                        <label class="field-label">Event Name:</label>
                        <input type="text" name="new_e_name" id="new_e_name" placeholder="Event Name">
                    </div>
                    <div class="field-group">
                        <label class="field-label">Venue:</label>
                        <input type="text" name="new_e_venue" id="new_e_venue" placeholder="Event Venue">
                    </div>
                    <div class="field-group">
                        <label class="field-label">Event Date:</label>
                        <input type="date" name="new_e_date" id="new_e_date">
                    </div>
                </div>
            </div>

            <hr>

            <!-- ================= REGISTRATION DETAILS ================= -->
            <div class="form-section">
                <h3>3. Registration Details</h3>

                <div class="field-group">
                    <label class="field-label">Team Name:</label>
                    <input type="text" name="team_name" required placeholder="Enter team or individual name">
                </div>

                <div class="field-group">
                    <label class="field-label">Registration Date:</label>
                    <input type="date" name="reg_date" required value="<?= date('Y-m-d') ?>">
                </div>

                <button type="submit">Register</button>
            </div>
        </form>

        <p class="note">
            Note: Selecting an existing participant/event locks the "new" fields.
            Typing in a "new" field disables the dropdown. Event date auto-fills when picking from the dropdown.
        </p>
        <a class="report-link" href="report.php">View Registration Report</a>
    </div>

    <script>
    (function () {
        'use strict';

        /* ---------- PARTICIPANT SECTION ---------- */
        const pSelect     = document.getElementById('participant_id');
        const pBlock      = document.getElementById('newParticipantBlock');
        const pInputs     = [
            document.getElementById('new_p_name'),
            document.getElementById('new_p_college'),
            document.getElementById('new_p_phone')
        ];
        const pSubLabel   = document.getElementById('pSubLabel');

        function setParticipantMode(mode) {
            // mode: 'dropdown' | 'new' | 'none'
            const usingDropdown = mode === 'dropdown';
            const usingNew      = mode === 'new';

            // Disable the "new" inputs when a dropdown item is selected
            pInputs.forEach(function (inp) {
                inp.disabled = usingDropdown;
                inp.classList.toggle('is-disabled', usingDropdown);
            });

            // Disable the dropdown when the user is typing a new participant
            pSelect.disabled = usingNew;
            pSelect.classList.toggle('is-disabled', usingNew);

            // Visual feedback on sub-label
            pSubLabel.classList.toggle('is-muted', usingDropdown);
            pSubLabel.textContent = usingDropdown
                ? '✓ Using existing participant — new fields disabled'
                : 'OR Enter New Participant Details:';
        }

        pSelect.addEventListener('change', function () {
            if (pSelect.value !== '') {
                // Clear and lock the new fields
                pInputs.forEach(function (inp) { inp.value = ''; });
                setParticipantMode('dropdown');
            } else {
                setParticipantMode('none');
            }
        });

        pInputs.forEach(function (inp) {
            inp.addEventListener('input', function () {
                const anyTyped = pInputs.some(function (i) { return i.value.trim() !== ''; });
                if (anyTyped) {
                    if (pSelect.value !== '') {
                        pSelect.value = ''; // clear dropdown to avoid confusion
                    }
                    setParticipantMode('new');
                } else {
                    setParticipantMode('none');
                }
            });
        });

        /* ---------- EVENT SECTION ---------- */
        const eSelect    = document.getElementById('event_id');
        const eBlock     = document.getElementById('newEventBlock');
        const eName      = document.getElementById('new_e_name');
        const eVenue     = document.getElementById('new_e_venue');
        const eDate      = document.getElementById('new_e_date');
        const eInputs    = [eName, eVenue, eDate];
        const eSubLabel  = document.getElementById('eSubLabel');

        function setEventMode(mode) {
            const usingDropdown = mode === 'dropdown';
            const usingNew      = mode === 'new';

            eInputs.forEach(function (inp) {
                inp.disabled = usingDropdown;
                inp.classList.toggle('is-disabled', usingDropdown);
            });

            eSelect.disabled = usingNew;
            eSelect.classList.toggle('is-disabled', usingNew);

            eSubLabel.classList.toggle('is-muted', usingDropdown);
            eSubLabel.textContent = usingDropdown
                ? '✓ Using existing event — new fields disabled & date auto-filled'
                : 'OR Enter New Event Details:';
        }

        // Auto-fill the event date (and name/venue for clarity) when selecting from dropdown
        eSelect.addEventListener('change', function () {
            const opt = eSelect.options[eSelect.selectedIndex];

            if (eSelect.value !== '') {
                // Pull data attributes from the selected <option>
                const eventDate  = opt.getAttribute('data-event-date')  || '';
                const eventName  = opt.getAttribute('data-event-name')  || '';
                const eventVenue = opt.getAttribute('data-event-venue') || '';

                // Auto-fill the date field (this is the key behavior you asked for)
                if (eventDate) eDate.value = eventDate;

                // Also mirror name/venue so the summary is complete if needed server-side
                // (these stay disabled, so they won't submit — that's fine)
                eName.value  = eventName;
                eVenue.value = eventVenue;

                setEventMode('dropdown');
            } else {
                // Cleared — reset everything
                eName.value  = '';
                eVenue.value = '';
                eDate.value  = '';
                setEventMode('none');
            }
        });

        eInputs.forEach(function (inp) {
            inp.addEventListener('input', function () {
                const anyTyped = eInputs.some(function (i) { return i.value.trim() !== ''; });
                if (anyTyped) {
                    if (eSelect.value !== '') {
                        eSelect.value = '';
                    }
                    setEventMode('new');
                } else {
                    setEventMode('none');
                }
            });
        });

        /* ---------- INITIALIZE ---------- */
        setParticipantMode('none');
        setEventMode('none');
    })();
    </script>
</body>
</html>