<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/messages.php';

/** Where a team is, in order: label and badge colour. "todo" means it waits for the admin. */
const TEAM_STEPS = [
    'fee' => ['Check first payment', 'todo'],
    'select' => ['Review idea', 'todo'],
    'waiting' => ['Waiting for balance', ''],
    'balance' => ['Check balance', 'todo'],
    'confirm' => ['Ready to confirm', 'todo'],
    'done' => ['Confirmed', 'good'],
];

function team_step(array $team): string
{
    return match (true) {
        (bool)$team['is_confirmed'] => 'done',
        (bool)$team['final_payment_done'] => 'confirm',
        !$team['is_verified'] => 'fee',
        !$team['is_selected'] => 'select',
        (bool)$team['final_submission_locked'] => 'balance',
        default => 'waiting',
    };
}

function update_team(PDO $pdo, int $id, string $action): void
{
    if ($id > 0) {
        if ($action === 'toggle_initial') {
            $next = (int)($_POST['value'] ?? 0) ? 1 : 0;
            $stmt = $pdo->prepare("
                UPDATE registrations
                SET is_verified = :v,
                    payment_status = CASE
                        WHEN final_payment_done = 1 THEN 'completed'
                        WHEN :v2 = 1 THEN 'initial_verified'
                        ELSE 'initial_paid'
                    END
                WHERE id = :id
            ");
            $stmt->execute([':v' => $next, ':v2' => $next, ':id' => $id]);
        } elseif ($action === 'toggle_final') {
            $next = (int)($_POST['value'] ?? 0) ? 1 : 0;
            $stmt = $pdo->prepare("
                UPDATE registrations
                SET final_payment_done = :f,
                    final_amount_paid = CASE
                        WHEN :f4 = 1 THEN GREATEST(0, total_amount - initial_amount_paid)
                        ELSE 0.00
                    END,
                    pending_amount = CASE
                        WHEN :f3 = 1 THEN 0.00
                        ELSE GREATEST(0, total_amount - initial_amount_paid)
                    END,
                    payment_status = CASE
                        WHEN :f2 = 1 THEN 'completed'
                        WHEN is_verified = 1 THEN 'initial_verified'
                        ELSE 'initial_paid'
                    END
                WHERE id = :id
            ");
            $stmt->execute([':f' => $next, ':f2' => $next, ':f3' => $next, ':f4' => $next, ':id' => $id]);
        } elseif ($action === 'toggle_selected') {
            $next = (int)($_POST['value'] ?? 0) ? 1 : 0;
            $stmt = $pdo->prepare("UPDATE registrations SET is_selected = :s WHERE id = :id");
            $stmt->execute([':s' => $next, ':id' => $id]);
            queue_selection_messages($pdo, $id, $next === 1);
        } elseif ($action === 'toggle_confirmed') {
            $next = (int)($_POST['value'] ?? 0) ? 1 : 0;
            $stmt = $pdo->prepare("UPDATE registrations SET is_confirmed = :c WHERE id = :id");
            $stmt->execute([':c' => $next, ':id' => $id]);
        } elseif ($action === 'update_total') {
            $total = max(0, (float)($_POST['total_amount'] ?? 0));
            $tStr = number_format($total, 2, '.', '');
            $stmt = $pdo->prepare("
                UPDATE registrations
                SET total_amount = :t,
                    pending_amount = CASE
                        WHEN final_payment_done = 1 THEN 0.00
                        ELSE GREATEST(0, :t2 - initial_amount_paid)
                    END
                WHERE id = :id
            ");
            $stmt->execute([':t' => $tStr, ':t2' => $tStr, ':id' => $id]);
        }
    }
}

/** Messages of every team, grouped by registration ID. */
function messages_by_team(PDO $pdo): array
{
    return $pdo->query('SELECT registration_id, channel, template, status, sent_at, next_attempt_at, last_error
        FROM message_queue ORDER BY id')->fetchAll(PDO::FETCH_GROUP);
}

function registered_teams(PDO $pdo): array
{
    return $pdo->query("
        SELECT
            id, public_id, team_name, college, leader_name, leader_email, leader_phone,
            a1_name, a1_phone, a2_name, a2_phone, a3_name, a3_phone,
            a4_name, a4_phone, a5_name, a5_phone, a6_name, a6_phone,
            category, theme, member_index, ps_no, ps_name, initial_transaction_id,
            initial_amount_paid, pending_amount, final_amount_paid, total_amount, payment_status, final_transaction_id,
            (initial_payment_screenshot IS NOT NULL) AS has_payment_shot,
            (final_payment_screenshot IS NOT NULL) AS has_final_shot,
            (solution_document IS NOT NULL) AS has_doc,
            solution_document_name,
            is_verified, is_selected, final_payment_done, is_confirmed, final_submission_locked, created_at,
            privacy_consent_at, privacy_notice_version, whatsapp_opt_in_at
        FROM registrations
        ORDER BY id DESC
    ")->fetchAll();
}
