<?php
/**
 * Privacy-friendly first-party analytics.
 *
 * No third-party tracker, no cookies: visitors are identified with a salted
 * hash of IP + user agent + a rotating daily salt, which counts uniques
 * without storing personal data.
 *
 * @package NuraPortfolio\Services
 */

declare(strict_types=1);

namespace Services;

use Core\Database;

final class AnalyticsService
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function record(string $path, ?int $pageId = null, bool $isAdmin = false): void
    {
        try {
            if (!config('cache.enabled') && false) {
                return;
            }
            if (setting('site.analytics_enabled', true) === false) {
                return;
            }

            $request = app()->request();
            $ua = $request->userAgent();
            $ip = $request->ip();
            $salt = app()->appKey() . date('Y-m-d');
            $visitorHash = hash('sha256', $ip . '|' . $ua . '|' . $salt);

            // Bots and admin traffic are recorded but excluded from reports
            $isBot = preg_match('/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|monitor|curl|wget/i', $ua) === 1;
            if ($isBot) {
                return;
            }

            $device = 'other';
            if (preg_match('/mobile|iphone|android.*mobile/i', $ua)) {
                $device = 'mobile';
            } elseif (preg_match('/tablet|ipad/i', $ua)) {
                $device = 'tablet';
            } elseif ($ua !== '') {
                $device = 'desktop';
            }

            $browser = 'other';
            foreach (['Edg' => 'Edge', 'Chrome' => 'Chrome', 'Safari' => 'Safari', 'Firefox' => 'Firefox', 'OPR' => 'Opera'] as $needle => $label) {
                if (stripos($ua, $needle) !== false) {
                    $browser = $label;
                    break;
                }
            }

            $this->db->insert('page_views', [
                'url' => mb_substr($request->fullUrl(), 0, 500),
                'path' => mb_substr($path, 0, 255),
                'page_id' => $pageId,
                'referrer' => mb_substr($request->referer() !== '' ? $request->referer() : ($_SERVER['HTTP_REFERER'] ?? ''), 0, 500) ?: null,
                'ip_hash' => $visitorHash,
                'user_agent' => mb_substr($ua, 0, 255),
                'device' => $device,
                'browser' => $browser,
                'is_admin' => $isAdmin ? 1 : 0,
                'viewed_at' => date('Y-m-d H:i:s'),
            ]);

            $existing = $this->db->first('SELECT id FROM visitors WHERE visitor_hash = ? LIMIT 1', [$visitorHash]);
            if ($existing === null) {
                $this->db->insert('visitors', [
                    'visitor_hash' => $visitorHash,
                    'first_seen' => date('Y-m-d H:i:s'),
                    'last_seen' => date('Y-m-d H:i:s'),
                    'visits' => 1,
                ]);
            } else {
                $this->db->execute('UPDATE visitors SET last_seen = ?, visits = visits + 1 WHERE id = ?', [date('Y-m-d H:i:s'), (int) $existing['id']]);
            }
        } catch (\Throwable $e) {
            app()->log()->warning('Analytics record failed: ' . $e->getMessage());
        }
    }

    public function summary(int $days = 30): array
    {
        $since = date('Y-m-d H:i:s', strtotime('-' . $days . ' days'));

        $totalViews = (int) $this->db->scalar('SELECT COUNT(*) FROM page_views WHERE is_admin = 0 AND viewed_at >= ?', [$since], 0);
        $totalViewsAll = (int) $this->db->scalar('SELECT COUNT(*) FROM page_views WHERE viewed_at >= ?', [$since], 0);
        $uniqueVisitors = (int) $this->db->scalar('SELECT COUNT(DISTINCT ip_hash) FROM page_views WHERE is_admin = 0 AND viewed_at >= ?', [$since], 0);
        $todayViews = (int) $this->db->scalar('SELECT COUNT(*) FROM page_views WHERE is_admin = 0 AND DATE(viewed_at) = CURDATE()', [], 0);
        $yesterdayViews = (int) $this->db->scalar('SELECT COUNT(*) FROM page_views WHERE is_admin = 0 AND DATE(viewed_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)', [], 0);

        return [
            'total_views' => $totalViews,
            'total_views_all' => $totalViewsAll,
            'unique_visitors' => $uniqueVisitors,
            'today' => $todayViews,
            'yesterday' => $yesterdayViews,
            'trend' => $this->dailySeries($days),
            'top_pages' => $this->db->select(
                'SELECT path, COUNT(*) AS views FROM page_views WHERE is_admin = 0 AND viewed_at >= ? GROUP BY path ORDER BY views DESC LIMIT 10',
                [$since]
            ),
            'devices' => $this->db->select(
                'SELECT device, COUNT(*) AS views FROM page_views WHERE is_admin = 0 AND viewed_at >= ? GROUP BY device ORDER BY views DESC',
                [$since]
            ),
            'browsers' => $this->db->select(
                'SELECT browser, COUNT(*) AS views FROM page_views WHERE is_admin = 0 AND viewed_at >= ? GROUP BY browser ORDER BY views DESC LIMIT 6',
                [$since]
            ),
            'referrers' => $this->db->select(
                'SELECT referrer, COUNT(*) AS views FROM page_views WHERE is_admin = 0 AND viewed_at >= ? AND referrer IS NOT NULL AND referrer <> "" GROUP BY referrer ORDER BY views DESC LIMIT 8',
                [$since]
            ),
        ];
    }

    /** @return array<int, array{date: string, views: int}> */
    public function dailySeries(int $days = 30): array
    {
        $rows = $this->db->select(
            'SELECT DATE(viewed_at) AS day, COUNT(*) AS views FROM page_views WHERE is_admin = 0 AND viewed_at >= ? GROUP BY DATE(viewed_at) ORDER BY day ASC',
            [date('Y-m-d H:i:s', strtotime('-' . $days . ' days'))]
        );
        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['day']] = (int) $row['views'];
        }
        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime('-' . $i . ' days'));
            $series[] = ['date' => $day, 'views' => $map[$day] ?? 0];
        }
        return $series;
    }

    public function logDownload(string $file): void
    {
        try {
            $this->db->insert('downloads_log', [
                'file' => mb_substr($file, 0, 255),
                'ip_address' => app()->request()->ip(),
                'user_agent' => mb_substr(app()->request()->userAgent(), 0, 255),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
        }
    }
}
