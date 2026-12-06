<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;

final class VoteCooldown
{
    public const EVENT = 'vote.cooldown';
    private const SECONDS = 30;
    private const PREVIOUS_VOTES = 2;

    public static function serialize(PDO $pdo, callable $vote): array
    {
        // Serialize across finalists for this IP and browser signature.
        $key = hash('sha256', 'passaporte-vote:' . Config::get('database.name') . ':' . Security::ipHash() . ':' . Security::userAgentHash());
        $lock = $pdo->prepare('SELECT GET_LOCK(?, 3)');
        $lock->execute([$key]);
        if ((int) $lock->fetchColumn() !== 1) {
            throw new RuntimeException('A confirmação está ocupada. Aguarde alguns segundos e tente novamente.');
        }
        try {
            return Database::transaction($vote);
        } finally {
            $release = $pdo->prepare('SELECT RELEASE_LOCK(?)');
            $release->execute([$key]);
        }
    }

    public static function remaining(PDO $pdo, int $finalistId, array $deviceMetadata): int
    {
        $identity = [Security::ipHash(), Security::userAgentHash()];
        $now = (int) $pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
        $previous = $pdo->prepare(
            'SELECT id, UNIX_TIMESTAMP(confirmed_at) AS confirmed FROM votes WHERE ip_hash = ? AND user_agent_hash = ? '
            . 'AND confirmed_at >= FROM_UNIXTIME(?) ORDER BY confirmed_at DESC, id DESC LIMIT ' . self::PREVIOUS_VOTES
        );
        $previous->execute([...$identity, $now - self::SECONDS * (self::PREVIOUS_VOTES + 1)]);
        $votes = $previous->fetchAll();
        if (count($votes) < self::PREVIOUS_VOTES) {
            return 0;
        }

        $latest = $pdo->prepare(
            'SELECT metadata_json FROM audit_events WHERE event_type = ? AND ip_hash = ? AND user_agent_hash = ? '
            . 'AND created_at >= FROM_UNIXTIME(?) ORDER BY created_at DESC, id DESC LIMIT 1'
        );
        $latest->execute([self::EVENT, ...$identity, $now - self::SECONDS * 2]);
        $event = json_decode((string) $latest->fetchColumn(), true);
        $anchorId = (int) $votes[0]['id'];
        if (($event['anchor_vote_id'] ?? null) === $anchorId) {
            return max(0, (int) $event['release_at'] - $now);
        }

        $precedingTime = $now;
        foreach ($votes as $vote) {
            $voteTime = (int) $vote['confirmed'];
            if ($precedingTime - $voteTime > self::SECONDS) {
                return 0;
            }
            $precedingTime = $voteTime;
        }

        Audit::log(self::EVENT, [
            'anchor_vote_id' => $anchorId,
            'finalist_id' => $finalistId,
            'release_at' => $now + self::SECONDS,
            'wait_seconds' => self::SECONDS,
        ] + $deviceMetadata, 'visitor', null, 0, $pdo);
        return self::SECONDS;
    }
}
