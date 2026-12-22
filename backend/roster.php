<?php
declare(strict_types=1);

/** Validate the submitted roster before saving registration or confirmation. */
function validate_roster(array $input): array
{
    $size = $input['member_index'] ?? null;
    if (!in_array($size, ['4', '5'], true)) {
        throw new InvalidArgumentException('Select 4 or 5 team members.');
    }
    $count = (int)$size;
    foreach ($input as $field => $value) {
        if (preg_match('/^a([0-9]+)_(name|phone)$/', (string)$field, $match)
            && (int)$match[1] > $count && $value !== '') {
            throw new InvalidArgumentException('The roster exceeds the selected team size.');
        }
    }

    // The existing registration table still has six member slots.
    $members = [];
    $phoneOwners = [];
    for ($i = 1; $i <= 6; $i++) {
        $name = $phone = null;
        if ($i <= $count) {
            $name = $input["a{$i}_name"] ?? null;
            $phone = $input["a{$i}_phone"] ?? null;
            if (!is_string($name) || trim($name) === '') {
                throw new InvalidArgumentException("Member {$i} name is required.");
            }
            $name = mb_substr(trim($name), 0, 150, 'UTF-8');
            if (!is_string($phone) || !preg_match('/^[0-9]{10}$/D', trim($phone))) {
                throw new InvalidArgumentException("Member {$i} phone must be a valid 10-digit mobile number.");
            }
            $phone = trim($phone);
            if (isset($phoneOwners[$phone])) {
                throw new InvalidArgumentException("Member {$i} must use a different mobile number from Member {$phoneOwners[$phone]}.");
            }
            $phoneOwners[$phone] = $i;
        }
        $members["a{$i}_name"] = $name;
        $members["a{$i}_phone"] = $phone;
    }
    return [$count, $members];
}

final class TeamPhoneConflict extends RuntimeException
{
    public function __construct(public array $fieldErrors)
    {
        parent::__construct('Check the highlighted mobile numbers. Each participant can join only one team.');
    }
}

/** Return only matches for submitted fields, never another team's details. */
function check_team_phones(PDO $pdo, string $leaderPhone, array $members, int $ownId = 0): void
{
    $phones = ['leader_phone' => $leaderPhone];
    $labels = ['leader_phone' => 'Team leader'];
    for ($i = 1; $i <= 5; $i++) {
        $field = "a{$i}_phone";
        if (isset($members[$field])) {
            $phones[$field] = $members[$field];
            $labels[$field] = "Member {$i}";
        }
    }
    if (($phones['a1_phone'] ?? null) === $leaderPhone) {
        $labels['leader_phone'] = $labels['a1_phone'] = 'Member 1 (team leader)';
    }

    // Aggregate across all teams so one submission can flag multiple conflicts.
    $match = 'MAX(CASE WHEN ? IN (leader_phone, a1_phone, a2_phone, a3_phone, a4_phone, a5_phone, a6_phone) THEN 1 ELSE 0 END)';
    $columns = implode(', ', array_fill(0, count($phones), $match));
    $query = $pdo->prepare("SELECT $columns FROM registrations WHERE id <> ?");
    $query->execute([...array_values($phones), $ownId]);
    $matches = $query->fetch(PDO::FETCH_NUM);
    $errors = [];
    foreach (array_keys($phones) as $index => $field) {
        if ($matches[$index]) {
            $errors[$field] = $labels[$field] . ': This mobile number is already registered with another team.';
        }
    }
    if ($errors) {
        throw new TeamPhoneConflict($errors);
    }
}

/**
 * Both registration and confirmation use this database-scoped MySQL lock.
 * Keep the check and the single autocommitted write on the same connection.
 */
function save_team_roster(PDO $pdo, PDOStatement $write, string $leaderPhone, array $members, int $ownId = 0): int
{
    $lock = "CONCAT('su.roster.', MD5(DATABASE()))";
    if ((int)$pdo->query("SELECT GET_LOCK($lock, 10)")->fetchColumn() !== 1) {
        throw new RuntimeException('Registration is busy. Please try again in a few seconds.');
    }
    try {
        check_team_phones($pdo, $leaderPhone, $members, $ownId);
        $write->execute();
        // Capture the insert ID before the lock release runs another query.
        return $ownId ?: (int)$pdo->lastInsertId();
    } finally {
        $pdo->query("SELECT RELEASE_LOCK($lock)")->closeCursor();
    }
}
