<?php
/**
 * Centralized content & placeholder configuration for SU_Hackathon 2.0.
 * Replace any bracketed [TBA] / [₹X] values before launch.
 */

require_once __DIR__ . '/db.php';
require_once dirname(__DIR__) . '/includes/typeset.php';

$site = [
    'name' => 'SU_Hackathon 2.0',
    'university' => 'Sangam University',
    'city' => 'Bhilwara, Rajasthan',
    'edition' => 'Edition 2 · Feb 2027',
    'dates_short' => 'Feb 20–21, 2027',
    'countdown_iso' => '2027-02-20T09:00:00+05:30',
    'reg_close_date' => 'Dec 28, 2026',
    'prize_pool' => '₹1,50,000',
    'email' => 'hackathon@sangamuniversity.ac.in',
    'phone' => '+91 88299 32234',
    'register_url' => 'register',
    // Official Sangam University profiles, as linked from sangamuniversity.ac.in.
    'social' => [
        ['icon' => 'instagram', 'name' => 'Instagram', 'url' => 'https://www.instagram.com/sangamuniversity/'],
        ['icon' => 'facebook', 'name' => 'Facebook', 'url' => 'https://www.facebook.com/sangam.univ/'],
        ['icon' => 'linkedin', 'name' => 'LinkedIn', 'url' => 'https://www.linkedin.com/school/sangam-university-bhilwara/'],
    ],
    'sponsor_url' => 'mailto:hackathon@sangamuniversity.ac.in?subject=Sponsorship%20Inquiry%20-%20SU_Hackathon%202.0',
    'calendar_ics' => [
        'title' => 'SU_Hackathon 2.0',
        'location' => 'Sangam University, NH-79, Bhilwara, Rajasthan',
        'start' => '20270220T090000',
        'end' => '20270221T180000',
    ],
];

$stats = [
    ['value' => 500, 'suffix' => '+', 'label' => 'Student Builders', 'accent' => true],
    ['value' => 36, 'suffix' => '', 'label' => 'Hours Non-Stop', 'accent' => false],
    ['value' => 0, 'display' => '₹1,50,000', 'label' => 'Total Prize Pool', 'accent' => true],
    ['value' => 25, 'suffix' => '+', 'label' => 'Industry Mentors', 'accent' => false],
];

$tracks = [];
$scriptName = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
if (!empty($need_tracks) || in_array($scriptName, ['index.php', 'ps.php', 'tracks.php', 'register.php'], true)) {
    $tracks = get_tracks_from_db();
}

$prizes = [
    'total' => '₹1,50,000',
    'tiers' => [
        ['rank' => '1st Place · Grand Winner', 'amount' => '₹51,000', 'note' => 'Trophy, incubation support, and fast-track interviews'],
        ['rank' => '2nd Place · Runner Up', 'amount' => '₹21,000', 'note' => 'Certificates, cloud credits, and partner swag'],
        ['rank' => 'Best in Category', 'amount' => '₹11,000', 'note' => 'For each of the top 5 category winners'],
    ],
    'perks' => [
        ['icon' => 'award', 'title' => 'Verified Certificates', 'desc' => 'Participation and winner certificates for every checked-in builder.'],
        ['icon' => 'briefcase', 'title' => 'Internship Pathways', 'desc' => 'Direct technical interviews with hiring partners and startups.'],
        ['icon' => 'users', 'title' => '1-on-1 Mentorship', 'desc' => 'Round-the-clock help from visiting engineers and founders.'],
        ['icon' => 'package', 'title' => 'Builder Swag Kit', 'desc' => 'T-shirts, stickers, and event merchandise for all finalists.'],
        ['icon' => 'cloud', 'title' => 'Cloud & API Credits', 'desc' => 'Cloud, AI API, and domain credits from sponsors for the weekend.'],
        ['icon' => 'utensils', 'title' => 'Meals & Campus Stay', 'desc' => 'Free meals, coffee, and campus hostel rooms for the weekend.'],
    ],
];

$voices = [
    'featured' => [
        'quote' => '“Thirty-six hours of building, 2 AM mentor check-ins, and a live demo on stage helped us take a rough idea to a working prototype.”',
        'name' => 'SU_Hackathon 2026',
        'role' => 'SU_HACKATHON 2026 · SANGAM UNIVERSITY, BHILWARA',
    ],
    'cards' => [
        [
            'quote' => '“The 2 AM mentor check-in stopped us from over-engineering. We cut three features and got a clean demo working on stage.”',
            'name' => 'Priya Rathore',
            'role' => 'FINALIST · RTU KOTA',
        ],
        [
            'quote' => '“It is rare to see a campus hackathon run this smoothly. The Wi-Fi held up, the problem statements were practical, and the jury asked sharp questions.”',
            'name' => 'Rohan Mehta',
            'role' => 'JURY MEMBER · INDUSTRY PARTNER',
        ],
    ],
];

$gallery = [
    ['img' => 'assets/img/gallery_2026/moment-1.jpg', 'caption' => 'Opening inaugural session at Sangam University', 'tall' => true],
    ['img' => 'assets/img/gallery_2026/moment-2.jpg', 'caption' => 'Keynote & problem statement briefing', 'tall' => false],
    ['img' => 'assets/img/gallery_2026/moment-3.jpg', 'caption' => 'Afternoon build sprint & team mentoring', 'tall' => false],
    ['img' => 'assets/img/gallery_2026/moment-4.jpg', 'caption' => 'Day 2 live demos & prototype reviews', 'tall' => true],
    ['img' => 'assets/img/gallery_2026/moment-5.jpg', 'caption' => 'Finalist presentations before the jury', 'tall' => false],
    ['img' => 'assets/img/gallery_2026/moment-6.jpg', 'caption' => 'SU_Hackathon 2026 campus highlights', 'tall' => false],
];

$faqs = [];
$rules = [];
$dataJsonPath = __DIR__ . '/data.json';
if (is_file($dataJsonPath)) {
    $parsedJson = json_decode((string)file_get_contents($dataJsonPath), true);
    if (is_array($parsedJson)) {
        if (!empty($parsedJson['rules']) && is_array($parsedJson['rules'])) {
            $rules = $parsedJson['rules'];
        }
        if (!empty($parsedJson['faqs']) && is_array($parsedJson['faqs'])) {
            foreach ($parsedJson['faqs'] as $fq) {
                if (isset($fq['q'], $fq['a'])) {
                    $faqs[] = [$fq['q'], $fq['a']];
                }
            }
        }
    }
}

$venue = [
    'name' => 'Sangam University Campus',
    'address' => 'NH-79, Bhilwara–Chittorgarh Bypass, Atoon, Bhilwara, Rajasthan 311001',
    'travel' => [
        'Rail: Bhilwara Railway Station (BHL), about 12 km away (20 mins by cab or auto).',
        'Air: Maharana Pratap Airport, Udaipur (UDR), about 135 km via NH-79.',
        'Bus: Direct state and private buses from Jaipur, Udaipur, Ajmer, and Kota.',
    ],
    'map_embed' => 'https://www.google.com/maps?q=Sangam+University+Bhilwara+Rajasthan&output=embed',
];

$types  = ['ceremony' => 'Ceremony', 'build' => 'Build', 'mentor' => 'Mentoring', 'judging' => 'Judging', 'break' => 'Meals & Breaks'];
$colors = ['ceremony' => '#63B834', 'build' => '#4A90E2', 'mentor' => '#1FA88A', 'judging' => '#63B834', 'break' => '#8FA3C7'];
$days   = [['SAT', 20], ['SUN', 21]]; // 20-21 Feb 2027
$events = [
    // Day 1
    ['d' => 0, 's' => 9,    'e' => 10,   't' => 'ceremony', 'title' => 'Check-in & Kits', 'where' => 'Main Gate Lobby', 'desc' => 'Pick up your ID badges, swag kits, and Wi-Fi login details.'],
    ['d' => 0, 's' => 10,   'e' => 12,   't' => 'ceremony', 'title' => 'Inauguration & Problem Statements', 'where' => 'Main Auditorium', 'desc' => 'Opening session and release of all track problem statements.'],
    ['d' => 0, 's' => 12,   'e' => 13,   't' => 'build',    'title' => 'Hacking Begins', 'where' => 'Innovation Labs', 'desc' => 'Teams start building for the next 36 hours.'],
    ['d' => 0, 's' => 13,   'e' => 14,   't' => 'break',    'title' => 'Lunch', 'where' => 'Food Court', 'desc' => 'Lunch for all registered teams.'],
    ['d' => 0, 's' => 14,   'e' => 15,   't' => 'build',    'title' => 'Build Sprint', 'where' => 'Innovation Labs', 'desc' => 'Teams work on their prototypes.'],
    ['d' => 0, 's' => 15,   'e' => 17,   't' => 'mentor',   'title' => 'Mentor Round 1', 'where' => 'Labs A and B', 'desc' => 'Validate your idea with industry mentors.'],
    ['d' => 0, 's' => 17,   'e' => 20,   't' => 'build',    'title' => 'Build Sprint', 'where' => 'Innovation Labs', 'desc' => 'Afternoon build session.'],
    ['d' => 0, 's' => 20,   'e' => 21,   't' => 'break',    'title' => 'Dinner', 'where' => 'Food Court', 'desc' => 'Dinner break at the Food Court.'],
    ['d' => 0, 's' => 21,   'e' => 22,   't' => 'build',    'title' => 'Night Build', 'where' => 'Innovation Labs', 'desc' => 'Labs stay open overnight.'],
    // Day 2
    ['d' => 1, 's' => 8,    'e' => 9,    't' => 'build',    'title' => 'Morning Build', 'where' => 'Innovation Labs', 'desc' => 'Morning build session.'],
    ['d' => 1, 's' => 9,    'e' => 10,   't' => 'break',    'title' => 'Breakfast', 'where' => 'Food Court', 'desc' => 'Breakfast for all teams.'],
    ['d' => 1, 's' => 10,   'e' => 11,   't' => 'mentor',   'title' => 'Mentor Round 2', 'where' => 'Labs A and B', 'desc' => 'Technical review and pitch feedback.'],
    ['d' => 1, 's' => 11,   'e' => 12,   't' => 'build',    'title' => 'Final Build & Code Freeze', 'where' => 'Innovation Labs', 'desc' => 'Push final code and submit your repo, demo video, and deck by 12:00 PM.'],
    ['d' => 1, 's' => 12,   'e' => 13,   't' => 'break',    'title' => 'Lunch', 'where' => 'Food Court', 'desc' => 'Lunch for all teams.'],
    ['d' => 1, 's' => 13,   'e' => 15,   't' => 'judging',  'title' => 'Judging Round', 'where' => 'Lab Booths', 'desc' => 'Jury visits each team for a live demo.'],
    ['d' => 1, 's' => 15,   'e' => 16.5, 't' => 'judging',  'title' => 'Finalist Pitches', 'where' => 'Main Auditorium', 'desc' => 'Top teams pitch on stage to the jury.'],
    ['d' => 1, 's' => 16.5, 'e' => 17.5, 't' => 'ceremony', 'title' => 'Valedictory & Prizes', 'where' => 'Main Auditorium', 'desc' => 'Winner announcements, certificates, and prizes.'],
];
if (!function_exists('fmt')) {
    function fmt($h) {
        $H = floor($h);
        $m = ($h - $H) * 60;
        return sprintf("%d:%02d\u{00A0}%s", $H % 12 ?: 12, $m, $H >= 12 ? 'PM' : 'AM');
    }
}

// Characters, dashes and no-break spaces are set once here, so the copy above can be typed plainly.
$site['dates_short'] = typeset($site['dates_short']);
$site['reg_close_date'] = typeset($site['reg_close_date']);
$faqs = typeset_fields($faqs, []);
$rules = typeset_fields($rules, ['title', 'desc']);
$voices = typeset_fields($voices, ['quote']);
$gallery = typeset_fields($gallery, ['caption']);
$prizes = typeset_fields($prizes, ['note', 'title', 'desc']);
$events = typeset_fields($events, ['title', 'desc']);
$venue['travel'] = typeset_fields($venue['travel'], []);
