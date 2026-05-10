<?php
/**
 * XPGdprCookies Service Model
 *
 * Manages third-party services that require user consent.
 *
 * @package XPGdprCookies
 * @subpackage Models
 */

namespace XPGdprCookies\Models;

use XooPress\Core\Model;

class Service extends Model
{
    protected string $table = 'gdpr_services';

    protected array $fillable = [
        'name',
        'service_key',
        'type',
        'label',
        'description',
        'script_url',
        'script_params',
        'is_required',
        'is_enabled',
        'sort_order',
    ];

    /**
     * Get all enabled services ordered by sort order.
     */
    public function getEnabled(): array
    {
        return $this->db->select(
            "SELECT * FROM {$this->table} WHERE is_enabled = 1 ORDER BY sort_order ASC"
        );
    }

    /**
     * Get services grouped by type.
     */
    public function getGroupedByType(): array
    {
        $services = $this->db->select(
            "SELECT * FROM {$this->table} ORDER BY sort_order ASC"
        );

        $grouped = [];
        foreach ($services as $service) {
            $grouped[$service['type']][] = $service;
        }

        return $grouped;
    }

    /**
     * Get service by its key.
     */
    public function getByKey(string $key): ?array
    {
        return $this->db->selectOne(
            "SELECT * FROM {$this->table} WHERE service_key = :key",
            [':key' => $key]
        );
    }

    /**
     * Get service types with counts.
     */
    public function getTypesWithCounts(): array
    {
        return $this->db->select(
            "SELECT type, COUNT(*) as count FROM {$this->table} GROUP BY type ORDER BY type ASC"
        );
    }

    /**
     * Toggle service enabled status.
     */
    public function toggleStatus(int $id): bool
    {
        $service = $this->find($id);
        if (!$service) {
            return false;
        }

        $newStatus = $service['is_enabled'] ? 0 : 1;
        return $this->update($id, ['is_enabled' => $newStatus]);
    }

    /**
     * Get available service types with labels.
     */
    public static function getTypes(): array
    {
        return [
            'analytics' => 'Analytics',
            'social' => 'Social Media',
            'video' => 'Video',
            'font' => 'Fonts',
            'comment' => 'Comments',
            'other' => 'Other',
        ];
    }

    /**
     * Get Tarte au Citron compatible service keys.
     */
    public static function getAvailableServiceKeys(): array
    {
        return [
            'googleanalytics' => 'Google Analytics',
            'googletagmanager' => 'Google Tag Manager',
            'googleads' => 'Google Ads',
            'youtube' => 'YouTube',
            'vimeo' => 'Vimeo',
            'dailymotion' => 'Dailymotion',
            'googlewebfonts' => 'Google Webfonts',
            'twitter' => 'Twitter (X)',
            'facebook' => 'Facebook',
            'instagram' => 'Instagram',
            'linkedin' => 'LinkedIn',
            'pinterest' => 'Pinterest',
            'tiktok' => 'TikTok',
            'disqus' => 'Disqus',
            'gravatar' => 'Gravatar',
        ];
    }
}