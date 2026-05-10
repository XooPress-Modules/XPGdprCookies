<?php
/**
 * XPGdprCookies Consent Model
 *
 * Manages visitor consent records for GDPR compliance.
 *
 * @package XPGdprCookies
 * @subpackage Models
 */

namespace XPGdprCookies\Models;

use XooPress\Core\Model;

class Consent extends Model
{
    protected string $table = 'gdpr_consent_log';

    protected array $fillable = [
        'visitor_id',
        'accepted_services',
        'denied_services',
        'consent_type',
        'ip_address',
        'user_agent',
    ];

    /**
     * Get consent log for a specific visitor.
     */
    public function getByVisitor(string $visitorId): ?array
    {
        return $this->db->selectOne(
            "SELECT * FROM {$this->table} WHERE visitor_id = :vid ORDER BY consented_at DESC LIMIT 1",
            [':vid' => $visitorId]
        );
    }

    /**
     * Get consent statistics.
     */
    public function getStats(): array
    {
        $total = 0;
        $totalResult = $this->db->select("SELECT COUNT(*) as cnt FROM {$this->table}");
        if (!empty($totalResult)) {
            $total = (int) $totalResult[0]['cnt'];
        }

        $byType = $this->db->select(
            "SELECT consent_type, COUNT(*) as count FROM {$this->table} GROUP BY consent_type"
        );

        $today = 0;
        $todayResult = $this->db->select(
            "SELECT COUNT(*) as cnt FROM {$this->table} WHERE DATE(consented_at) = CURDATE()"
        );
        if (!empty($todayResult)) {
            $today = (int) $todayResult[0]['cnt'];
        }

        $uniqueVisitors = 0;
        $uvResult = $this->db->select(
            "SELECT COUNT(DISTINCT visitor_id) as cnt FROM {$this->table}"
        );
        if (!empty($uvResult)) {
            $uniqueVisitors = (int) $uvResult[0]['cnt'];
        }

        $popularAccepted = $this->getMostAcceptedServices();

        return [
            'total' => $total,
            'by_type' => $byType,
            'today' => $today,
            'unique_visitors' => $uniqueVisitors,
            'popular_accepted' => $popularAccepted,
        ];
    }

    /**
     * Get the most commonly accepted services.
     * Parses JSON from accepted_services column in PHP instead of MySQL JSON_TABLE
     * for broader MySQL/MariaDB compatibility.
     */
    public function getMostAcceptedServices(int $limit = 10): array
    {
        $rows = $this->db->select(
            "SELECT accepted_services FROM {$this->table} WHERE accepted_services IS NOT NULL AND accepted_services != ''"
        );
        $serviceCounts = [];
        foreach ($rows as $row) {
            $services = json_decode($row['accepted_services'], true);
            if (is_array($services)) {
                foreach ($services as $service) {
                    $key = is_string($service) ? $service : (is_array($service) ? ($service['service'] ?? 'unknown') : 'unknown');
                    $serviceCounts[$key] = ($serviceCounts[$key] ?? 0) + 1;
                }
            }
        }
        arsort($serviceCounts);
        $result = [];
        $i = 0;
        foreach ($serviceCounts as $service => $count) {
            if ($i++ >= $limit) break;
            $result[] = ['service' => $service, 'count' => $count];
        }
        return $result;
    }

    /**
     * Get consent logs with pagination.
     */
    public function getRecent(int $limit = 50, int $offset = 0): array
    {
        return $this->db->select(
            "SELECT * FROM {$this->table} ORDER BY consented_at DESC LIMIT :lim OFFSET :off",
            [':lim' => $limit, ':off' => $offset]
        );
    }

    /**
     * Generate a unique visitor ID.
     */
    public static function generateVisitorId(): string
    {
        return bin2hex(random_bytes(16));
    }

    /**
     * Record a new consent decision.
     */
    public function recordConsent(
        string $visitorId,
        array $acceptedServices,
        array $deniedServices,
        string $consentType = 'custom'
    ): bool {
        return (bool) $this->create([
            'visitor_id' => $visitorId,
            'accepted_services' => json_encode($acceptedServices),
            'denied_services' => json_encode($deniedServices),
            'consent_type' => $consentType,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        ]);
    }
}