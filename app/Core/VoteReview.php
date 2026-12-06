<?php

declare(strict_types=1);

namespace App\Core;

final class VoteReview
{
    public const MIN_VOTES = 4;
    public const MAX_GAP_MINUTES = 10;
    public const PRIORITY_MIN_VOTES = 5;
    public const PRIORITY_MAX_GAP_SECONDS = 30;

    public static function report(): array
    {
        $minVotes = self::MIN_VOTES;
        $maxGapSeconds = self::MAX_GAP_MINUTES * 60;
        $priorityMin = self::PRIORITY_MIN_VOTES;
        $priorityGap = self::PRIORITY_MAX_GAP_SECONDS;
        // One SELECT keeps the baseline and all case counts on the same snapshot.
        $sql = <<<SQL
            WITH sequence AS (
                SELECT v.id, v.finalist_id, v.ip_hash, v.user_agent_hash, v.confirmed_at, v.status, v.audit_event_id,
                    TIMESTAMPDIFF(SECOND, LAG(v.confirmed_at) OVER (
                        PARTITION BY v.ip_hash, v.user_agent_hash, v.finalist_id ORDER BY v.confirmed_at, v.id
                    ), v.confirmed_at) AS gap_seconds
                FROM votes v JOIN finalists f ON f.id = v.finalist_id WHERE f.active = 1
            ), grouped_votes AS (
                SELECT sequence.*, SUM(CASE WHEN gap_seconds IS NULL OR gap_seconds > {$maxGapSeconds}
                    THEN 1 ELSE 0 END) OVER (
                        PARTITION BY ip_hash, user_agent_hash, finalist_id
                        ORDER BY confirmed_at, id ROWS UNBOUNDED PRECEDING
                    ) AS case_group
                FROM sequence
            ), rapid_votes AS (
                SELECT grouped_votes.*, SUM(CASE WHEN gap_seconds IS NULL OR gap_seconds > {$priorityGap}
                    THEN 1 ELSE 0 END) OVER (
                        PARTITION BY ip_hash, user_agent_hash, finalist_id, case_group
                        ORDER BY confirmed_at, id ROWS UNBOUNDED PRECEDING
                    ) AS rapid_group
                FROM grouped_votes
            ), rapid_runs AS (
                SELECT finalist_id, ip_hash, user_agent_hash, case_group,
                    COUNT(*) AS run_votes, TIMESTAMPDIFF(SECOND, MIN(confirmed_at), MAX(confirmed_at)) AS run_seconds,
                    MIN(id) AS run_id
                FROM rapid_votes
                GROUP BY finalist_id, ip_hash, user_agent_hash, case_group, rapid_group
                HAVING COUNT(*) >= {$priorityMin}
            ), ranked_runs AS (
                SELECT rapid_runs.*, ROW_NUMBER() OVER (
                    PARTITION BY ip_hash, user_agent_hash, finalist_id, case_group
                    ORDER BY run_votes DESC, run_seconds ASC, run_id
                ) AS run_rank
                FROM rapid_runs
            ), cases AS (
                SELECT g.finalist_id, g.ip_hash, g.user_agent_hash, g.case_group,
                    MIN(g.id) AS case_id, MIN(g.confirmed_at) AS started_at, MAX(g.confirmed_at) AS ended_at,
                    COUNT(*) AS case_votes, SUM(g.status = 'valid') AS case_valid,
                    SUM(g.status = 'review') AS case_review, SUM(g.status = 'invalid') AS case_invalid,
                    SUM(CASE WHEN gap_seconds <= 60 THEN 1 ELSE 0 END) AS quick_gaps,
                    SUM(CASE WHEN CAST(JSON_UNQUOTE(JSON_EXTRACT(a.metadata_json, '$.elapsed_seconds'))
                        AS SIGNED) BETWEEN 8 AND 20 THEN 1 ELSE 0 END) AS quick_confirmations
                FROM grouped_votes g
                LEFT JOIN audit_events a ON a.id = g.audit_event_id
                GROUP BY g.finalist_id, g.ip_hash, g.user_agent_hash, g.case_group
                HAVING COUNT(*) >= {$minVotes}
            ), official AS (
                SELECT finalist_id, COUNT(*) AS valid_votes FROM sequence
                WHERE status = 'valid' GROUP BY finalist_id
            ), totals AS (
                SELECT COUNT(*) AS registered, COUNT(CASE WHEN status = 'review' THEN 1 END) AS held,
                    COUNT(CASE WHEN status = 'invalid' THEN 1 END) AS invalidated,
                    COUNT(CASE WHEN status = 'valid' THEN 1 END) AS valid
                FROM votes
            )
            SELECT t.*, f.id AS finalist_id, f.project_title, COALESCE(o.valid_votes, 0) AS valid_votes,
                c.case_id, c.started_at, c.ended_at, c.case_votes, c.case_valid,
                c.case_review, c.case_invalid, c.quick_gaps, c.quick_confirmations, r.run_votes, r.run_seconds
            FROM totals t LEFT JOIN finalists f ON f.active = 1
            LEFT JOIN official o ON o.finalist_id = f.id
            LEFT JOIN cases c ON c.finalist_id = f.id
            LEFT JOIN ranked_runs r ON r.finalist_id = c.finalist_id AND r.ip_hash <=> c.ip_hash
                AND r.user_agent_hash <=> c.user_agent_hash AND r.case_group = c.case_group AND r.run_rank = 1
            ORDER BY f.id, c.case_votes DESC, c.started_at, c.case_id
            SQL;

        $ranking = [];
        $cases = [];
        foreach (Database::connection()->query($sql)->fetchAll() as $row) {
            $totals ??= [
                'registered' => (int) $row['registered'],
                'held' => (int) $row['held'],
                'invalidated' => (int) $row['invalidated'],
                'valid' => (int) $row['valid'],
            ];
            if ($row['finalist_id'] === null) {
                continue;
            }
            $id = (int) $row['finalist_id'];
            $ranking[$id] ??= [
                'id' => $id,
                'project' => $row['project_title'],
                'official' => (int) $row['valid_votes'],
            ];
            if ($row['case_id'] !== null) {
                $cases[] = $row;
            }
        }
        usort($cases, static fn (array $a, array $b): int =>
            (($b['run_votes'] !== null) <=> ($a['run_votes'] !== null))
            ?: ((int) $b['case_votes'] <=> (int) $a['case_votes'])
            ?: ((int) $b['quick_gaps'] <=> (int) $a['quick_gaps'])
            ?: ((int) $a['case_id'] <=> (int) $b['case_id'])
        );
        return compact('ranking', 'cases', 'totals');
    }

    public static function closingTotals(\DateTimeImmutable $ends): array
    {
        // The audit trail preserves the decision in force at closing, even after a later review.
        $cutoff = $ends->modify('+1 second')->format('Y-m-d H:i:s');
        $sql = <<<'SQL'
            WITH decisions AS (
                SELECT CAST(JSON_UNQUOTE(JSON_EXTRACT(metadata_json, '$.vote_id')) AS UNSIGNED) AS vote_id,
                    JSON_UNQUOTE(JSON_EXTRACT(metadata_json, '$.status')) AS status,
                    ROW_NUMBER() OVER (
                        PARTITION BY JSON_EXTRACT(metadata_json, '$.vote_id') ORDER BY id DESC
                    ) AS decision_rank
                FROM audit_events
                WHERE event_type = 'admin.vote_reviewed' AND created_at < ?
            ), at_closing AS (
                SELECT COALESCE(d.status, JSON_UNQUOTE(JSON_EXTRACT(e.metadata_json, '$.status'))) AS status
                FROM votes v
                LEFT JOIN audit_events e ON e.id = v.audit_event_id
                LEFT JOIN decisions d ON d.vote_id = v.id AND d.decision_rank = 1
                WHERE v.confirmed_at < ?
            )
            SELECT COUNT(*) AS registered, COUNT(CASE WHEN status = 'valid' THEN 1 END) AS valid,
                COUNT(CASE WHEN status = 'review' THEN 1 END) AS held,
                COUNT(CASE WHEN status = 'invalid' THEN 1 END) AS invalidated
            FROM at_closing
            SQL;
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([$cutoff, $cutoff]);
        return array_map('intval', $stmt->fetch());
    }

    public static function caseVotes(array $case): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT v.id, v.receipt_code, v.confirmed_at, v.status, v.risk_score, v.risk_signals_json, "
            . "v.review_notes, v.reviewed_at, e.metadata_json, JSON_UNQUOTE(JSON_EXTRACT(e.metadata_json, '$.status')) AS initial_status "
            . 'FROM votes v JOIN votes anchor ON anchor.id = ? '
            . 'AND v.finalist_id = anchor.finalist_id AND v.ip_hash = anchor.ip_hash '
            . 'AND v.user_agent_hash = anchor.user_agent_hash '
            . 'LEFT JOIN audit_events e ON e.id = v.audit_event_id '
            . 'WHERE v.confirmed_at BETWEEN ? AND ? ORDER BY v.confirmed_at, v.id'
        );
        $stmt->execute([(int) $case['case_id'], $case['started_at'], $case['ended_at']]);
        return $stmt->fetchAll();
    }

    public static function simulate(array $ranking, array $cases, ?array $selection): array
    {
        $selected = $selection === null ? null : array_fill_keys(array_filter($selection, 'is_string'), true);
        $selectedCases = 0;
        $removed = [];
        foreach ($cases as $case) {
            if ($selected === null || isset($selected[$case['case_id']])) {
                $selectedCases++;
                $id = (int) $case['finalist_id'];
                $removed[$id] = ($removed[$id] ?? 0) + (int) $case['case_valid'];
            }
        }
        $officialTotal = array_sum(array_column($ranking, 'official'));
        $simulatedTotal = $officialTotal - array_sum($removed);
        foreach ($ranking as &$row) {
            $row['removed'] = $removed[$row['id']] ?? 0;
            $row['simulated'] = $row['official'] - $row['removed'];
            $row['officialPct'] = $officialTotal > 0 ? $row['official'] * 100 / $officialTotal : 0;
            $row['simulatedPct'] = $simulatedTotal > 0 ? $row['simulated'] * 100 / $simulatedTotal : 0;
        }
        unset($row);
        usort($ranking, static fn (array $a, array $b): int =>
            ($b['simulated'] <=> $a['simulated']) ?: ($a['id'] <=> $b['id'])
        );
        return compact('ranking', 'selected', 'officialTotal', 'simulatedTotal', 'selectedCases');
    }
}
