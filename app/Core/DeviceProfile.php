<?php

declare(strict_types=1);

namespace App\Core;

final class DeviceProfile
{
    public static function fromRequest(array $server, array $input): array
    {
        $userAgent = substr((string) ($server['HTTP_USER_AGENT'] ?? ''), 0, 500);
        $reportedPlatform = trim((string) ($server['HTTP_SEC_CH_UA_PLATFORM'] ?? ''), '" ');
        $platform = in_array($reportedPlatform, ['Android', 'iOS', 'macOS', 'Windows', 'Linux', 'Chrome OS'], true)
            ? $reportedPlatform
            : match (true) {
                preg_match('/iPhone|iPad|iPod/i', $userAgent) === 1 => 'iOS',
                stripos($userAgent, 'Android') !== false => 'Android',
                stripos($userAgent, 'Macintosh') !== false => 'macOS',
                stripos($userAgent, 'Windows') !== false => 'Windows',
                stripos($userAgent, 'CrOS') !== false => 'Chrome OS',
                stripos($userAgent, 'Linux') !== false => 'Linux',
                default => '',
            };
        $tablet = preg_match('/iPad|Tablet/i', $userAgent) === 1
            || ($platform === 'Android' && ($server['HTTP_SEC_CH_UA_MOBILE'] ?? '') === '?0');
        $agent = Analytics::agent($userAgent);
        $type = match (true) {
            $tablet => 'Tablet',
            ($server['HTTP_SEC_CH_UA_MOBILE'] ?? '') === '?1' || $platform === 'iOS' => 'Celular',
            $platform !== '' => $agent['device'],
            default => '',
        };

        $platformVersion = trim((string) ($server['HTTP_SEC_CH_UA_PLATFORM_VERSION'] ?? ''), '" ');
        if (in_array($platform, ['Android', 'iOS', 'macOS'], true)
            && preg_match('/^([1-9][0-9]{0,2})(?:\.[0-9]{1,4}){0,3}$/D', $platformVersion, $parts)) {
            $platform .= ' ' . $parts[1];
        } elseif ($platform === 'Android' && preg_match('/Android ([1-9][0-9]{0,2})(?=[.; )])/i', $userAgent, $parts)
            && !preg_match('/Android 10; K\)/i', $userAgent)) {
            $platform .= ' ' . $parts[1];
        }

        // Safari may freeze the iOS version in its user-agent. The device family is still useful when supplied.
        $family = match (true) {
            stripos($userAgent, 'iPhone') !== false => 'iPhone',
            stripos($userAgent, 'iPad') !== false => 'iPad',
            stripos($userAgent, 'iPod') !== false => 'iPod',
            default => '',
        };
        $model = trim((string) ($server['HTTP_SEC_CH_UA_MODEL'] ?? ''), '" ');
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9 ._+()\/-]{0,47}$/D', $model)) {
            $model = '';
        }

        $screen = '';
        $width = filter_var($input['screen_width'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 100, 'max_range' => 10000]]);
        $height = filter_var($input['screen_height'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 100, 'max_range' => 10000]]);
        if ($width !== false && $height !== false) {
            $short = (int) (round(min($width, $height) / 50) * 50);
            $long = (int) (round(max($width, $height) / 50) * 50);
            $screen = "{$short} × {$long} CSS px";
        }

        return array_filter([
            'type' => $type,
            'platform' => $platform,
            'browser' => $agent['browser'] === 'Outro' ? '' : $agent['browser'],
            'family' => $model === '' ? $family : '',
            'model' => $model,
            'screen' => $screen,
        ], static fn (string $value): bool => $value !== '');
    }

    public static function forVotes(array $votes): array
    {
        $profiles = [];
        $needsVisit = [];
        foreach ($votes as $vote) {
            $id = (int) $vote['id'];
            $profile = self::readEvent((string) $vote['metadata_json']);
            $profiles[$id] = $profile;
            if (empty($profile['type']) || empty($profile['browser'])) {
                $needsVisit[] = $id;
            }
        }

        foreach (Analytics::priorVotingVisits($needsVisit) as $id => $visit) {
            $fallback = ['type' => $visit['device_type']];
            if ($visit['browser'] !== 'Outro') {
                $fallback['browser'] = $visit['browser'];
            }
            $profiles[$id] += $fallback;
        }

        foreach ($votes as &$vote) {
            $vote['device_description'] = self::describe($profiles[(int) $vote['id']]);
        }
        unset($vote);
        return $votes;
    }

    public static function describeEvent(string $metadataJson): string
    {
        return self::describe(self::readEvent($metadataJson));
    }

    private static function readEvent(string $metadataJson): array
    {
        $event = json_decode($metadataJson, true);
        $profile = $event['device_profile'] ?? null;
        return is_array($profile) ? $profile : [];
    }

    private static function describe(array $profile): string
    {
        $parts = [];
        foreach (['type', 'platform', 'browser', 'family', 'model', 'screen'] as $key) {
            if (is_string($profile[$key] ?? null) && $profile[$key] !== '') {
                $parts[] = $profile[$key];
            }
        }
        return $parts ? implode(' · ', $parts) : 'Não informado';
    }
}
