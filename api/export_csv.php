<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/backend/admin/export.php';

$rows = export_teams($teamIds, "
    SELECT
        id, team_name, college, leader_name, leader_email, leader_phone, mentor_name,
        theme, member_index,
        a1_name, a1_phone, a2_name, a2_phone, a3_name, a3_phone,
        a4_name, a4_phone, a5_name, a5_phone, a6_name, a6_phone,
        ps_no, ps_name, github, linkedin,
        payment_id, initial_amount_paid, initial_transaction_id, pending_amount, final_amount_paid, final_transaction_id, total_amount, payment_status,
        is_verified, is_selected, final_payment_done,
        solution_document_name, created_at,
        privacy_consent_at, privacy_notice_version
    FROM registrations
");

$filename = 'sangam-hackathon-teams-' . date('Y-m-d') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
// UTF-8 BOM for Excel compatibility
fwrite($out, "\xEF\xBB\xBF");

$headers = [
    'ID', 'Team Name', 'College', 'Leader Name', 'Leader Email', 'Leader Phone', 'Mentor Name',
    'Theme', 'Member Count',
    'Member 1 Name', 'Member 1 Phone', 'Member 2 Name', 'Member 2 Phone',
    'Member 3 Name', 'Member 3 Phone', 'Member 4 Name', 'Member 4 Phone',
    'Member 5 Name', 'Member 5 Phone', 'Member 6 Name', 'Member 6 Phone',
    'PS No', 'PS Name', 'GitHub', 'LinkedIn',
    'Payment ID', 'Initial Amount Paid', 'Initial Transaction ID', 'Pending Amount', 'Final Amount Paid', 'Final Transaction ID', 'Total Amount', 'Payment Status',
    'Initial Verified', 'Selected', 'Final Payment Done',
    'Solution Document Name', 'Registered At',
    'Privacy Consent At', 'Privacy Notice Version'
];
fputcsv($out, $headers, ',', '"', '');

foreach ($rows as $r) {
    fputcsv($out, [
        $r['id'],
        $r['team_name'],
        $r['college'],
        $r['leader_name'],
        $r['leader_email'],
        $r['leader_phone'],
        $r['mentor_name'],
        $r['theme'],
        $r['member_index'],
        $r['a1_name'], $r['a1_phone'],
        $r['a2_name'], $r['a2_phone'],
        $r['a3_name'], $r['a3_phone'],
        $r['a4_name'], $r['a4_phone'],
        $r['a5_name'], $r['a5_phone'],
        $r['a6_name'], $r['a6_phone'],
        $r['ps_no'],
        $r['ps_name'],
        $r['github'],
        $r['linkedin'],
        $r['payment_id'],
        $r['initial_amount_paid'],
        $r['initial_transaction_id'],
        $r['pending_amount'],
        $r['final_amount_paid'],
        $r['final_transaction_id'],
        $r['total_amount'],
        $r['payment_status'],
        $r['is_verified'] ? 'Yes' : 'No',
        $r['is_selected'] ? 'Yes' : 'No',
        $r['final_payment_done'] ? 'Yes' : 'No',
        $r['solution_document_name'],
        $r['created_at'],
        $r['privacy_consent_at'],
        $r['privacy_notice_version'],
    ], ',', '"', '');
}

fclose($out);

