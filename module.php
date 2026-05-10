<?php
/**
 * XPGdprCookies Module Definition
 *
 * GDPR Cookies module for XooPress - integrates Tarte au Citron cookie consent
 * manager to help site administrators follow GDPR requirements regarding user
 * tracking and integration of third party content.
 *
 * @package XPGdprCookies
 * @subpackage Modules
 */

return [
    'name' => 'XPGdprCookies',
    'version' => '1.0.0',
    'description' => 'GDPR Cookies - Manage user consent for third-party services (Analytics, Videos, Fonts, Social plugins) using Tarte au Citron. Blocks scripts and embedded content until the user has given their consent.',
    'author' => 'XooPress Community',
    'license' => 'GPL-2.0-or-later',

    'dependencies' => ['system'],

    'admin_menu' => [
        [
            'label' => 'GDPR Cookies',
            'url' => '/admin/xpgdprcookies',
            'order' => 24,
        ],
        [
            'label' => 'GDPR Services',
            'url' => '/admin/xpgdprcookies/services',
            'order' => 25,
        ],
    ],

    'services' => [
        'xpgdprcookies.service' => function ($container) {
            return new XPGdprCookies\Models\Service($container->get('database'));
        },
        'xpgdprcookies.consent' => function ($container) {
            return new XPGdprCookies\Models\Consent($container->get('database'));
        },
    ],

    'routes' => [
        // Front-end GDPR cookie consent endpoint
        [
            'method' => 'POST',
            'pattern' => '/gdpr-cookies/consent',
            'handler' => ['XPGdprCookies\Controllers\GdprController', 'saveConsent'],
        ],
        [
            'method' => 'GET',
            'pattern' => '/gdpr-cookies/status',
            'handler' => ['XPGdprCookies\Controllers\GdprController', 'status'],
        ],
        // Admin routes
        [
            'method' => 'GET',
            'pattern' => '/admin/xpgdprcookies',
            'handler' => ['XPGdprCookies\Controllers\AdminController', 'settings'],
        ],
        [
            'method' => 'GET',
            'pattern' => '/admin/xpgdprcookies/services',
            'handler' => ['XPGdprCookies\Controllers\AdminController', 'services'],
        ],
        [
            'method' => 'POST',
            'pattern' => '/admin/xpgdprcookies/services/save',
            'handler' => ['XPGdprCookies\Controllers\AdminController', 'serviceSave'],
        ],
        [
            'method' => 'GET',
            'pattern' => '/admin/xpgdprcookies/services/delete/:num',
            'handler' => ['XPGdprCookies\Controllers\AdminController', 'serviceDelete'],
        ],
        [
            'method' => 'POST',
            'pattern' => '/admin/xpgdprcookies/settings/save',
            'handler' => ['XPGdprCookies\Controllers\AdminController', 'saveSettings'],
        ],
    ],

    'install' => function ($container) {
        $db = $container->get('database');
        $prefix = $db->getPrefix();

        // GDPR services table - defines third-party services that need consent
        $db->query("CREATE TABLE IF NOT EXISTS {$prefix}gdpr_services (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            service_key VARCHAR(100) NOT NULL UNIQUE,
            type ENUM('analytics', 'social', 'video', 'font', 'comment', 'other') NOT NULL DEFAULT 'other',
            label VARCHAR(255) NOT NULL,
            description TEXT,
            script_url VARCHAR(500) NULL,
            script_params TEXT NULL,
            is_required TINYINT(1) DEFAULT 0,
            is_enabled TINYINT(1) DEFAULT 1,
            sort_order INT DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_type (type),
            INDEX idx_enabled (is_enabled),
            INDEX idx_sort (sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // GDPR consent records table - logs user consent decisions
        $db->query("CREATE TABLE IF NOT EXISTS {$prefix}gdpr_consent_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            visitor_id VARCHAR(128) NOT NULL,
            accepted_services TEXT NULL,
            denied_services TEXT NULL,
            consent_type ENUM('all', 'custom', 'required') NOT NULL DEFAULT 'custom',
            ip_address VARCHAR(45) NULL,
            user_agent TEXT NULL,
            consented_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_visitor (visitor_id),
            INDEX idx_type (consent_type),
            INDEX idx_date (consented_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Module settings
        $db->query("CREATE TABLE IF NOT EXISTS {$prefix}gdpr_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(100) NOT NULL UNIQUE,
            setting_value TEXT NULL,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_key (setting_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Insert default settings
        $settings = [
            ['gdpr_cookie_name', 'tarteaucitron'],
            ['gdpr_cookie_expiry', '365'],
            ['gdpr_show_alert_small', 'false'],
            ['gdpr_accept_all_on_click', 'false'],
            ['gdpr_adblocker', 'false'],
            ['gdpr_high_privacy', 'true'],
            ['gdpr_handle_browser_dnt', 'false'],
            ['gdpr_orientation', 'bottom'],
            ['gdpr_mandatory_text', 'This website uses cookies to provide you with the best experience.'],
            ['gdpr_mandatory_btn_text', 'Accept All'],
            ['gdpr_customize_btn_text', 'Customize'],
            ['gdpr_deny_all_btn_text', 'Deny All'],
            ['gdpr_position', 'bottom'],
            ['gdpr_remove_credit', 'false'],
        ];
        foreach ($settings as $setting) {
            $db->insert($prefix . 'gdpr_settings', [
                'setting_key' => $setting[0],
                'setting_value' => $setting[1],
            ]);
        }

        // Insert default services
        $services = [
            [
                'name' => 'Google Analytics',
                'service_key' => 'googleanalytics',
                'type' => 'analytics',
                'label' => 'Google Analytics',
                'description' => 'Website traffic measurement and analysis.',
                'sort_order' => 1,
            ],
            [
                'name' => 'YouTube',
                'service_key' => 'youtube',
                'type' => 'video',
                'label' => 'YouTube',
                'description' => 'Video content from YouTube.',
                'sort_order' => 2,
            ],
            [
                'name' => 'Vimeo',
                'service_key' => 'vimeo',
                'type' => 'video',
                'label' => 'Vimeo',
                'description' => 'Video content from Vimeo.',
                'sort_order' => 3,
            ],
            [
                'name' => 'Google Webfonts',
                'service_key' => 'googlewebfonts',
                'type' => 'font',
                'label' => 'Google Fonts',
                'description' => 'Web fonts provided by Google.',
                'sort_order' => 4,
            ],
            [
                'name' => 'Twitter/X',
                'service_key' => 'twitter',
                'type' => 'social',
                'label' => 'Twitter (X)',
                'description' => 'Twitter/X embedded content and widgets.',
                'sort_order' => 5,
            ],
            [
                'name' => 'Facebook',
                'service_key' => 'facebook',
                'type' => 'social',
                'label' => 'Facebook',
                'description' => 'Facebook plugins and embedded content.',
                'sort_order' => 6,
            ],
        ];
        foreach ($services as $service) {
            $db->insert($prefix . 'gdpr_services', $service);
        }

        return true;
    },

    'uninstall' => function ($container) {
        $db = $container->get('database');
        $prefix = $db->getPrefix();

        $db->query("DROP TABLE IF EXISTS {$prefix}gdpr_consent_log");
        $db->query("DROP TABLE IF EXISTS {$prefix}gdpr_services");
        $db->query("DROP TABLE IF EXISTS {$prefix}gdpr_settings");

        return true;
    },

    'init' => function ($container) {
        try {
            $db = $container->get('database');
            $prefix = $db->getPrefix();

            // Add script_params column if it doesn't exist
            $result = $db->selectOne("SHOW COLUMNS FROM {$prefix}gdpr_services WHERE Field = 'script_params'");
            if (!$result) {
                $db->query("ALTER TABLE {$prefix}gdpr_services ADD COLUMN script_params TEXT NULL AFTER script_url");
            }
        } catch (\Throwable $e) {
            // Table may not exist yet
        }
    },

    'head' => function ($container) {
        try {
            $db = $container->get('database');
            $prefix = $db->getPrefix();
            $settings = [];
            $rows = $db->select("SELECT setting_key, setting_value FROM {$prefix}gdpr_settings");
            foreach ($rows as $row) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }

            $services = $db->select("SELECT * FROM {$prefix}gdpr_services WHERE is_enabled = 1 ORDER BY sort_order ASC");

            if (empty($services)) {
                return '';
            }

            $moduleUrl = '/modules/xpgdprcookies';
            $html = '';

            // Tarte au Citron CSS
            $html .= '<link rel="stylesheet" type="text/css" href="' . $moduleUrl . '/assets/tarteaucitron/css/tarteaucitron.min.css" />' . "\n";

            // Tarte au Citron JS
            $html .= '<script src="' . $moduleUrl . '/assets/tarteaucitron/tarteaucitron.min.js"></script>' . "\n";

            // Service configuration script
            $html .= '<script>' . "\n";
            $html .= 'window.tarteaucitronForceLanguage = "' . ($_SESSION['language'] ?? 'en') . '";' . "\n";
            $html .= 'tarteaucitron.init({' . "\n";
            $html .= '    "cookieName": "' . ($settings['gdpr_cookie_name'] ?? 'tarteaucitron') . '",' . "\n";
            $html .= '    "cookieExpiry": ' . ((int)($settings['gdpr_cookie_expiry'] ?? 365)) . ',' . "\n";
            $html .= '    "orientation": "' . ($settings['gdpr_orientation'] ?? 'bottom') . '",' . "\n";
            $html .= '    "showAlertSmall": ' . ($settings['gdpr_show_alert_small'] === 'true' ? 'true' : 'false') . ',' . "\n";
            $html .= '    "acceptAllOnClick": ' . ($settings['gdpr_accept_all_on_click'] === 'true' ? 'true' : 'false') . ',' . "\n";
            $html .= '    "handleBrowserDNT": ' . ($settings['gdpr_handle_browser_dnt'] === 'true' ? 'true' : 'false') . ',' . "\n";
            $html .= '    "adblocker": ' . ($settings['gdpr_adblocker'] === 'true' ? 'true' : 'false') . ',' . "\n";
            $html .= '    "highPrivacy": ' . ($settings['gdpr_high_privacy'] === 'true' ? 'true' : 'false') . ',' . "\n";
            $html .= '    "removeCredit": ' . ($settings['gdpr_remove_credit'] === 'true' ? 'true' : 'false') . ',' . "\n";
            $html .= '    "moreInfoLink": true,' . "\n";
            $html .= '    "useExternalCss": false,' . "\n";
            $html .= '    "readmoreLink": "",' . "\n";
            $html .= '    "mandatoryText": "' . addslashes($settings['gdpr_mandatory_text'] ?? 'This website uses cookies to provide you with the best experience.') . '",' . "\n";
            $html .= '    "mandatoryBtnText": "' . addslashes($settings['gdpr_mandatory_btn_text'] ?? 'Accept All') . '",' . "\n";
            $html .= '    "customizeBtnText": "' . addslashes($settings['gdpr_customize_btn_text'] ?? 'Customize') . '",' . "\n";
            $html .= '    "denyAllBtnText": "' . addslashes($settings['gdpr_deny_all_btn_text'] ?? 'Deny All') . '",' . "\n";

            if (!empty($settings['gdpr_position'])) {
                $html .= '    "position": "' . $settings['gdpr_position'] . '",' . "\n";
            }

            $html .= '});' . "\n";

            // Register each enabled service
            foreach ($services as $service) {
                $html .= 'tarteaucitron.user.' . $service['service_key'] . ' = ' . ($service['script_params'] ?? '{}') . ';' . "\n";
                $html .= '(tarteaucitron.job = tarteaucitron.job || []).push("' . $service['service_key'] . '");' . "\n";
            }

            $html .= '</script>' . "\n";

            return $html;
        } catch (\Throwable $e) {
            error_log('XPGdprCookies head: ' . $e->getMessage());
            return '';
        }
    },
];