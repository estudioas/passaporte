<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;

final class VoteConfigurations
{
    public static function report(array $range, array $filters): array
    {
        $start = new DateTimeImmutable((string) Config::get('campaign.voting_starts_at'));
        $end = new DateTimeImmutable((string) Config::get('campaign.voting_ends_at'));
        $stmt = Database::connection()->prepare(
            "SELECT f.id AS finalist_id, f.project_title, f.active, v.id AS vote_id, v.status, v.confirmed_at,
                v.user_agent_hash, JSON_EXTRACT(e.metadata_json, '$.device_profile') AS profile
             FROM finalists f LEFT JOIN votes v ON v.finalist_id = f.id AND v.confirmed_at BETWEEN ? AND ?
             LEFT JOIN audit_events e ON e.id = v.audit_event_id
             ORDER BY v.confirmed_at, v.id"
        );
        $stmt->execute([$start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')]);

        $groups = $seen = $ranking = [];
        $total = $covered = $officialTotal = $simulatedTotal = $simulationCovered = 0;
        while ($vote = $stmt->fetch()) {
            $id = (int) $vote['finalist_id'];
            if ($vote['active']) {
                $ranking[$id] ??= ['title' => $vote['project_title'], 'official' => 0, 'simulated' => 0];
            }
            if ($vote['vote_id'] === null) {
                continue;
            }

            $profile = self::configuration((string) $vote['profile']);
            $key = $profile === [] || $vote['user_agent_hash'] === '' ? null
                : json_encode([$profile, $vote['user_agent_hash']], JSON_THROW_ON_ERROR);

            if ($vote['active'] && $vote['status'] === 'valid') {
                $ranking[$id]['official']++;
                $officialTotal++;
                $simulationCovered += (int) ($key !== null);
                if ($key === null || !isset($seen[$key])) {
                    $ranking[$id]['simulated']++;
                    $simulatedTotal++;
                    if ($key !== null) {
                        $seen[$key] = true;
                    }
                }
            }

            if ($vote['confirmed_at'] < $range['start'] || $vote['confirmed_at'] >= $range['until']
                || ($filters['status'] !== 'all' && $filters['status'] !== $vote['status'])
                || ($filters['finalist'] > 0 && $filters['finalist'] !== $id)) {
                continue;
            }
            $total++;
            if ($key !== null) {
                $covered++;
                $groups[$key] ??= ['label' => implode(' · ', array_filter($profile)), 'votes' => 0];
                $groups[$key]['votes']++;
            }
        }

        $unique = count($groups);
        $repeated = count(array_filter($groups, static fn (array $row): bool => $row['votes'] > 1));
        $rows = array_values(array_filter($groups, static fn (array $row): bool => match ($filters['group']) {
            'shared' => $row['votes'] > 1,
            'single' => $row['votes'] === 1,
            default => true,
        }));
        usort($rows, static fn (array $a, array $b): int => ($b['votes'] <=> $a['votes']) ?: strcmp($a['label'], $b['label']));
        $matching = count($rows);
        $pages = max(1, (int) ceil($matching / 50));
        $page = max(1, min($filters['page'], $pages));
        $rows = array_slice($rows, ($page - 1) * 50, 50);

        ksort($ranking);
        usort($ranking, static fn (array $a, array $b): int => $b['simulated'] <=> $a['simulated']);
        return compact('total', 'covered', 'unique', 'repeated', 'rows', 'matching', 'page', 'pages',
            'ranking', 'officialTotal', 'simulatedTotal', 'simulationCovered');
    }

    private static function configuration(string $json): array
    {
        $data = json_decode($json, true);
        $profile = [];
        foreach (['type', 'browser', 'platform', 'screen', 'model', 'family'] as $field) {
            $value = $data[$field] ?? null;
            $profile[$field] = is_string($value) ? trim($value) : '';
        }
        foreach (['type', 'browser', 'platform', 'screen'] as $required) {
            if ($profile[$required] === '') {
                return [];
            }
        }
        return $profile;
    }
}
