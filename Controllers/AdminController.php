<?php
/**
 * XPGdprCookies Admin Controller
 *
 * Handles administration of GDPR cookie settings and services.
 *
 * @package XPGdprCookies
 * @subpackage Controllers
 */

namespace XPGdprCookies\Controllers;

use XooPress\Core\Controller;
use XooPress\Core\Container;

class AdminController extends Controller
{
    private ?\XPGdprCookies\Models\Service $serviceModel = null;
    private ?\XPGdprCookies\Models\Consent $consentModel = null;

    public function __construct(Container $container)
    {
        parent::__construct($container);

        try {
            $db = $container->get('database');
            $this->serviceModel = new \XPGdprCookies\Models\Service($db);
            $this->consentModel = new \XPGdprCookies\Models\Consent($db);
        } catch (\Throwable $e) {
            error_log('XPGdprCookies AdminController: ' . $e->getMessage());
        }
    }

    /**
     * Require admin role
     */
    private function requireAdmin(): void
    {
        if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
            $this->redirect('/user/dashboard');
            exit;
        }
    }

    /**
     * Get admin menu links
     */
    private function getAdminMenu(): array
    {
        if ($this->container->has('modules')) {
            $modules = $this->container->get('modules');
            return $modules->getAdminMenuLinks();
        }
        return [];
    }

    /**
     * Get a setting value from the database.
     */
    private function getSetting(string $key, string $default = ''): string
    {
        try {
            $db = $this->container->get('database');
            $prefix = $db->getPrefix();
            $result = $db->selectOne(
                "SELECT setting_value FROM {$prefix}gdpr_settings WHERE setting_key = :key",
                [':key' => $key]
            );
            return $result ? ($result['setting_value'] ?? $default) : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * Get all settings as key-value pairs.
     */
    private function getAllSettings(): array
    {
        $settings = [];
        try {
            $db = $this->container->get('database');
            $prefix = $db->getPrefix();
            $rows = $db->select("SELECT setting_key, setting_value FROM {$prefix}gdpr_settings");
            foreach ($rows as $row) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (\Throwable $e) {
        }
        return $settings;
    }

    /**
     * Admin settings page.
     */
    public function settings(): string
    {
        $this->requireAdmin();

        $settings = $this->getAllSettings();
        $stats = $this->consentModel ? $this->consentModel->getStats() : [];

        $message = $_SESSION['xpgdpr_message'] ?? null;
        $messageType = $_SESSION['xpgdpr_message_type'] ?? null;
        unset($_SESSION['xpgdpr_message'], $_SESSION['xpgdpr_message_type']);

        return $this->view('xpgdprcookies::settings', [
            'settings' => $settings,
            'stats' => $stats,
            'message' => $message,
            'messageType' => $messageType,
            'adminMenu' => $this->getAdminMenu(),
        ]);
    }

    /**
     * Save settings.
     */
    public function saveSettings(): void
    {
        $this->requireAdmin();

        $data = $this->all();
        $allowedKeys = [
            'gdpr_cookie_name', 'gdpr_cookie_expiry', 'gdpr_orientation',
            'gdpr_position', 'gdpr_mandatory_text', 'gdpr_mandatory_btn_text',
            'gdpr_customize_btn_text', 'gdpr_deny_all_btn_text',
        ];
        $allowedBooleans = [
            'gdpr_show_alert_small', 'gdpr_accept_all_on_click',
            'gdpr_adblocker', 'gdpr_high_privacy', 'gdpr_handle_browser_dnt',
            'gdpr_remove_credit',
        ];

        try {
            $db = $this->container->get('database');
            $prefix = $db->getPrefix();

            foreach ($allowedKeys as $key) {
                if (isset($data[$key])) {
                    $db->query(
                        "UPDATE {$prefix}gdpr_settings SET setting_value = :value WHERE setting_key = :key",
                        [':value' => $data[$key], ':key' => $key]
                    );
                }
            }

            foreach ($allowedBooleans as $key) {
                $value = isset($data[$key]) && $data[$key] === '1' ? 'true' : 'false';
                $db->query(
                    "UPDATE {$prefix}gdpr_settings SET setting_value = :value WHERE setting_key = :key",
                    [':value' => $value, ':key' => $key]
                );
            }

            $_SESSION['xpgdpr_message'] = 'Settings saved successfully.';
            $_SESSION['xpgdpr_message_type'] = 'success';
        } catch (\Throwable $e) {
            $_SESSION['xpgdpr_message'] = 'Error saving settings: ' . $e->getMessage();
            $_SESSION['xpgdpr_message_type'] = 'error';
        }

        $this->redirect('/admin/xpgdprcookies');
    }

    /**
     * Services management page.
     */
    public function services(): string
    {
        $this->requireAdmin();

        $services = $this->serviceModel ? $this->serviceModel->all() : [];
        $groupedByType = $this->serviceModel ? $this->serviceModel->getGroupedByType() : [];

        $message = $_SESSION['xpgdpr_service_message'] ?? null;
        $messageType = $_SESSION['xpgdpr_service_message_type'] ?? null;
        unset($_SESSION['xpgdpr_service_message'], $_SESSION['xpgdpr_service_message_type']);

        $availableKeys = \XPGdprCookies\Models\Service::getAvailableServiceKeys();
        $existingKeys = array_column($services, 'service_key');

        return $this->view('xpgdprcookies::services', [
            'services' => $services,
            'groupedByType' => $groupedByType,
            'serviceTypes' => \XPGdprCookies\Models\Service::getTypes(),
            'availableKeys' => $availableKeys,
            'existingKeys' => $existingKeys,
            'message' => $message,
            'messageType' => $messageType,
            'adminMenu' => $this->getAdminMenu(),
        ]);
    }

    /**
     * Save a service (create or update).
     */
    public function serviceSave(): void
    {
        $this->requireAdmin();

        $data = $this->all();
        $id = $data['id'] ?? null;

        if (empty($data['name']) || empty($data['service_key']) || empty($data['type'])) {
            $_SESSION['xpgdpr_service_message'] = 'Name, service key, and type are required.';
            $_SESSION['xpgdpr_service_message_type'] = 'error';
            $this->redirect('/admin/xpgdprcookies/services');
            return;
        }

        $saveData = [
            'name' => $data['name'],
            'service_key' => $data['service_key'],
            'type' => $data['type'],
            'label' => $data['label'] ?? $data['name'],
            'description' => $data['description'] ?? '',
            'script_url' => $data['script_url'] ?? '',
            'script_params' => $data['script_params'] ?? '',
            'is_required' => !empty($data['is_required']) ? 1 : 0,
            'is_enabled' => !empty($data['is_enabled']) ? 1 : 0,
            'sort_order' => !empty($data['sort_order']) ? (int)$data['sort_order'] : 0,
        ];

        if ($this->serviceModel) {
            try {
                if ($id) {
                    $this->serviceModel->update((int)$id, $saveData);
                    $_SESSION['xpgdpr_service_message'] = 'Service updated successfully.';
                } else {
                    $this->serviceModel->create($saveData);
                    $_SESSION['xpgdpr_service_message'] = 'Service created successfully.';
                }
                $_SESSION['xpgdpr_service_message_type'] = 'success';
            } catch (\Throwable $e) {
                $_SESSION['xpgdpr_service_message'] = 'Error: ' . $e->getMessage();
                $_SESSION['xpgdpr_service_message_type'] = 'error';
            }
        }

        $this->redirect('/admin/xpgdprcookies/services');
    }

    /**
     * Delete a service.
     */
    public function serviceDelete(int $id): void
    {
        $this->requireAdmin();

        if ($this->serviceModel) {
            try {
                $this->serviceModel->delete($id);
                $_SESSION['xpgdpr_service_message'] = 'Service deleted successfully.';
                $_SESSION['xpgdpr_service_message_type'] = 'success';
            } catch (\Throwable $e) {
                $_SESSION['xpgdpr_service_message'] = 'Error: ' . $e->getMessage();
                $_SESSION['xpgdpr_service_message_type'] = 'error';
            }
        }

        $this->redirect('/admin/xpgdprcookies/services');
    }

    /**
     * Create URL slug from text
     */
    private function createSlug(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[^\w\s-]/u', '', $text);
        $text = preg_replace('/[\s_]+/', '-', $text);
        $text = trim($text, '-');
        return $text ?: 'untitled';
    }
}