<?php
/**
 * XPGdprCookies Public Controller
 *
 * Handles front-end consent operations.
 *
 * @package XPGdprCookies
 * @subpackage Controllers
 */

namespace XPGdprCookies\Controllers;

use XooPress\Core\Controller;
use XooPress\Core\Container;

class GdprController extends Controller
{
    private ?\XPGdprCookies\Models\Consent $consentModel = null;
    private ?\XPGdprCookies\Models\Service $serviceModel = null;

    public function __construct(Container $container)
    {
        parent::__construct($container);

        try {
            $db = $container->get('database');
            $this->consentModel = new \XPGdprCookies\Models\Consent($db);
            $this->serviceModel = new \XPGdprCookies\Models\Service($db);
        } catch (\Throwable $e) {
            error_log('XPGdprCookies GdprController: ' . $e->getMessage());
        }
    }

    /**
     * Save a user's consent decision (AJAX endpoint).
     */
    public function saveConsent(): void
    {
        $this->setJsonHeader();

        $data = $this->all();
        $visitorId = $_COOKIE['gdpr_visitor_id'] ?? null;

        if (!$visitorId) {
            $visitorId = \XPGdprCookies\Models\Consent::generateVisitorId();
            setcookie('gdpr_visitor_id', $visitorId, time() + 365 * 86400, '/', '', false, true);
        }

        $accepted = isset($data['accepted']) ? (array) $data['accepted'] : [];
        $denied = isset($data['denied']) ? (array) $data['denied'] : [];
        $consentType = $data['consent_type'] ?? 'custom';

        if (!in_array($consentType, ['all', 'custom', 'required'])) {
            $consentType = 'custom';
        }

        if ($this->consentModel) {
            $this->consentModel->recordConsent($visitorId, $accepted, $denied, $consentType);
        }

        echo json_encode([
            'success' => true,
            'message' => 'Consent saved successfully.',
        ]);
        exit;
    }

    /**
     * Get current consent status for the visitor (AJAX endpoint).
     */
    public function status(): void
    {
        $this->setJsonHeader();

        $visitorId = $_COOKIE['gdpr_visitor_id'] ?? null;
        $status = 'not_consented';
        $consent = null;

        if ($visitorId && $this->consentModel) {
            $consent = $this->consentModel->getByVisitor($visitorId);
            if ($consent) {
                $status = 'consented';
            }
        }

        $services = $this->serviceModel ? $this->serviceModel->getEnabled() : [];

        echo json_encode([
            'status' => $status,
            'consent' => $consent ? [
                'type' => $consent['consent_type'],
                'accepted_services' => json_decode($consent['accepted_services'] ?? '[]', true),
                'denied_services' => json_decode($consent['denied_services'] ?? '[]', true),
                'consented_at' => $consent['consented_at'],
            ] : null,
            'services' => array_map(function ($s) {
                return [
                    'key' => $s['service_key'],
                    'name' => $s['name'],
                    'type' => $s['type'],
                    'is_required' => (bool) $s['is_required'],
                ];
            }, $services),
        ]);
        exit;
    }

    /**
     * Set JSON response header.
     */
    private function setJsonHeader(): void
    {
        header('Content-Type: application/json; charset=utf-8');
    }
}