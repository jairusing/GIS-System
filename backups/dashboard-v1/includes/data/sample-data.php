<?php
declare(strict_types=1);

/**
 * DEMONSTRATION DATA ONLY.
 *
 * Every name, figure, activity, reference number, and timestamp in this file is
 * FICTIONAL and exists solely to preview the TulongGIS Coordinator Dashboard UI.
 * None of it represents real Barangay Balele records.
 *
 * No database connection is used in this phase.
 *
 * @return array<string, mixed>
 */
return [
    'coordinator' => [
        'first_name' => 'Mara',
        'full_name'  => 'Mara Villanueva',
        'initials'   => 'MV',
        'role'       => 'Coordinator',
        'barangay'   => 'Barangay Balele',
    ],

    'stats' => [
        'total_activities'              => 48,
        'upcoming_activities'           => 9,
        'ongoing_activities'            => 3,
        'completed_activities'          => 36,
        'pending_registrations'         => 14,
        'total_registered_participants' => 1286,
        'attendance_present'            => 1104,
        'attendance_absent'             => 91,
        'attendance_rate'               => 92.4,
    ],

    'upcoming_activities' => [
        [
            'title'                 => 'Coastal Cleanup Drive',
            'category'              => 'Environment',
            'office'                => 'Barangay Environment Office',
            'date'                  => '2026-12-13',
            'time'                  => '06:30 - 10:00',
            'location'              => 'Purok 3 Shoreline',
            'participation'         => 'both',
            'attendees_registered'  => 48,
            'attendees_capacity'    => 60,
            'volunteers_registered' => 22,
            'volunteers_capacity'   => 30,
            'deadline'              => '2026-12-12',
        ],
        [
            'title'                 => 'Barangay Health Check-up',
            'category'              => 'Health',
            'office'                => 'Barangay Health Center',
            'date'                  => '2026-12-15',
            'time'                  => '08:00 - 15:00',
            'location'              => 'Barangay Health Center',
            'participation'         => 'attendees',
            'attendees_registered'  => 126,
            'attendees_capacity'    => 150,
            'volunteers_registered' => 0,
            'volunteers_capacity'   => 0,
            'deadline'              => '2026-12-14',
        ],
        [
            'title'                 => 'Tree Planting & Reforestation',
            'category'              => 'Environment',
            'office'                => 'Municipal Agriculture Office',
            'date'                  => '2026-12-18',
            'time'                  => '07:00 - 11:30',
            'location'              => 'Sitio Balete Hills',
            'participation'         => 'both',
            'attendees_registered'  => 64,
            'attendees_capacity'    => 80,
            'volunteers_registered' => 40,
            'volunteers_capacity'   => 50,
            'deadline'              => '2026-12-17',
        ],
        [
            'title'                 => 'Bayanihan Repainting of Day Care',
            'category'              => 'Community',
            'office'                => 'Barangay Maintenance Team',
            'date'                  => '2026-12-20',
            'time'                  => '08:00 - 16:00',
            'location'              => 'Purok 1 Day Care Center',
            'participation'         => 'volunteers',
            'attendees_registered'  => 0,
            'attendees_capacity'    => 0,
            'volunteers_registered' => 18,
            'volunteers_capacity'   => 25,
            'deadline'              => '2026-12-19',
        ],
    ],

    'pending_registrations' => [
        [
            'name'       => 'Maria Santos',
            'activity'   => 'Coastal Cleanup Drive',
            'type'       => 'Attendee',
            'reference'  => 'REG-2026-0142',
            'submitted'  => '12 min ago',
            'purok'      => 'Purok 3',
        ],
        [
            'name'       => 'Juan dela Cruz',
            'activity'   => 'Tree Planting & Reforestation',
            'type'       => 'Volunteer',
            'reference'  => 'REG-2026-0141',
            'submitted'  => '38 min ago',
            'purok'      => 'Purok 5',
        ],
        [
            'name'       => 'Ana Reyes',
            'activity'   => 'Barangay Health Check-up',
            'type'       => 'Attendee',
            'reference'  => 'REG-2026-0140',
            'submitted'  => '1 hr ago',
            'purok'      => 'Purok 2',
        ],
        [
            'name'       => 'Pedro Bautista',
            'activity'   => 'Bayanihan Repainting of Day Care',
            'type'       => 'Volunteer',
            'reference'  => 'REG-2026-0139',
            'submitted'  => '2 hrs ago',
            'purok'      => 'Purok 1',
        ],
    ],

    'attendance_chart' => [
        'labels'  => [
            'Feeding',
            'Deworming',
            'Wellness',
            'Workshop',
            'Drill',
            'Family Day',
        ],
        'present' => [148, 96, 74, 52, 118, 132],
        'absent'  => [12, 8, 9, 6, 15, 10],
    ],

    'recent_activity' => [
        [
            'actor'  => 'Mara Villanueva',
            'action' => 'approved 6 registrations for',
            'target' => 'Coastal Cleanup Drive',
            'time'   => '09:42 - Today',
            'tone'   => 'accent',
            'icon'   => 'bi-check2-circle',
        ],
        [
            'actor'  => 'Administrator',
            'action' => 'created a staff account for',
            'target' => 'J. Ramos',
            'time'   => '09:15 - Today',
            'tone'   => 'ink',
            'icon'   => 'bi-person-plus',
        ],
        [
            'actor'  => 'Mara Villanueva',
            'action' => 'published the activity',
            'target' => 'Youth Sports Fest',
            'time'   => '08:58 - Today',
            'tone'   => 'accent',
            'icon'   => 'bi-megaphone',
        ],
        [
            'actor'  => 'Registration',
            'action' => 'is awaiting review',
            'target' => 'REG-2026-0142',
            'time'   => '08:31 - Today',
            'tone'   => 'warn',
            'icon'   => 'bi-hourglass-split',
        ],
        [
            'actor'  => 'Mara Villanueva',
            'action' => 'finalized attendance for',
            'target' => 'Feeding Program (160 present, 12 absent)',
            'time'   => '17:20 - Yesterday',
            'tone'   => 'ok',
            'icon'   => 'bi-clipboard2-check',
        ],
        [
            'actor'  => 'Mara Villanueva',
            'action' => 'set documentation photos to private for',
            'target' => 'Family Day',
            'time'   => '16:05 - Yesterday',
            'tone'   => 'ink',
            'icon'   => 'bi-images',
        ],
    ],
];
