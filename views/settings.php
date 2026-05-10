<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GDPR Cookies Settings - Admin</title>
    <link rel="icon" type="image/x-icon" href="/images/xp-favicon.ico">
    <link rel="stylesheet" href="/css/xoopress.css">
    <style>
        .admin-stats { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .stat-card { background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; padding: 20px; text-align: center; }
        .stat-card h3 { margin: 0 0 6px; font-size: .85rem; color: #888; text-transform: uppercase; }
        .stat-number { font-size: 1.6rem; font-weight: 700; color: #333; margin: 0; }
        .actions { margin-bottom: 16px; }
        .btn { display: inline-block; padding: 8px 16px; border-radius: 4px; text-decoration: none; font-size: .9rem; cursor: pointer; border: none; }
        .btn-primary { background: #0073aa; color: #fff; }
        .btn-primary:hover { background: #005a87; }
        .btn-secondary { background: #43a047; color: #fff; }
        .btn-secondary:hover { background: #388e3c; }
        .message { padding: 12px; border-radius: 6px; margin-bottom: 16px; }
        .message-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }
        .message-error { background: #ffebee; color: #c62828; border: 1px solid #ffcdd2; }
        .message-warning { background: #fff8e1; color: #f57f17; border: 1px solid #ffecb3; }
        .settings-section { background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; padding: 24px; margin-bottom: 24px; }
        .settings-section h2 { margin: 0 0 20px; font-size: 1.1rem; color: #333; border-bottom: 2px solid #0073aa; padding-bottom: 8px; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 4px; color: #444; font-size: .9rem; }
        .form-group .hint { font-size: .8rem; color: #888; margin-top: 2px; }
        .form-group input[type="text"], .form-group input[type="number"], .form-group select, .form-group textarea { width: 100%; max-width: 500px; padding: 8px 12px; border: 1px solid #ccc; border-radius: 4px; font-size: .9rem; }
        .form-group textarea { min-height: 60px; }
        .form-group input[type="checkbox"] { margin-right: 6px; }
        .form-row { display: flex; flex-wrap: wrap; gap: 16px; }
        .form-row .form-group { flex: 1; min-width: 200px; }
        .checkbox-group { display: flex; flex-wrap: wrap; gap: 12px; }
        .checkbox-group label { font-weight: 400; cursor: pointer; }
        .info-box { background: #e3f2fd; border: 1px solid #90caf9; border-radius: 6px; padding: 12px 16px; margin-bottom: 16px; font-size: .9rem; color: #1565c0; }
    </style>
</head>
<body class="admin-page">
    <div class="admin-layout">
        <nav class="admin-sidebar">
            <div class="admin-brand">
                <img src="/images/xp-logo.svg" alt="XooPress" style="height:32px;vertical-align:middle;margin-right:8px;">
                <span style="font-size:1.1rem;font-weight:700;">XooPress</span>
            </div>
            <ul class="admin-nav">
                <?php if (!empty($adminMenu)): ?>
                <?php foreach ($adminMenu as $menuItem): ?>
                <?php
                    $menuUrl = $menuItem['url'] ?? '';
                    $isActive = (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) === $menuUrl);
                ?>
                <li><a href="<?= htmlspecialchars($menuUrl) ?>"<?= $isActive ? ' class="active"' : '' ?>><?= htmlspecialchars($menuItem['label'] ?? '') ?></a></li>
                <?php endforeach; ?>
                <?php endif; ?>
                <li><a href="/">View Site</a></li>
                <li><a href="/logout">Logout</a></li>
            </ul>
        </nav>
        <main class="admin-content">
            <header class="admin-header">
                <h1>GDPR Cookies Settings</h1>
                <div class="actions">
                    <a href="/admin/xpgdprcookies/services" class="btn btn-secondary">Manage Services</a>
                </div>
            </header>

            <?php if (!empty($message)): ?>
            <div class="message message-<?= htmlspecialchars($messageType ?? 'info') ?>"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <?php if (!empty($stats)): ?>
            <div class="admin-stats">
                <div class="stat-card">
                    <h3>Total Consents</h3>
                    <p class="stat-number"><?= (int)($stats['total'] ?? 0) ?></p>
                </div>
                <div class="stat-card">
                    <h3>Today</h3>
                    <p class="stat-number"><?= (int)($stats['today'] ?? 0) ?></p>
                </div>
                <div class="stat-card">
                    <h3>Unique Visitors</h3>
                    <p class="stat-number"><?= (int)($stats['unique_visitors'] ?? 0) ?></p>
                </div>
                <?php if (!empty($stats['by_type'])): ?>
                <?php foreach ($stats['by_type'] as $typeStat): ?>
                <div class="stat-card">
                    <h3><?= ucfirst(htmlspecialchars($typeStat['consent_type'])) ?></h3>
                    <p class="stat-number"><?= (int)$typeStat['count'] ?></p>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="/admin/xpgdprcookies/settings/save">
                <div class="settings-section">
                    <h2>Cookie Banner Settings</h2>

                    <div class="info-box">
                        These settings control the appearance and behavior of the GDPR cookie consent banner powered by <strong>Tarte au Citron</strong>.
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="gdpr_cookie_name">Cookie Name</label>
                            <input type="text" id="gdpr_cookie_name" name="gdpr_cookie_name" value="<?= htmlspecialchars($settings['gdpr_cookie_name'] ?? 'tarteaucitron') ?>">
                            <div class="hint">Name of the cookie used to store consent preferences.</div>
                        </div>
                        <div class="form-group">
                            <label for="gdpr_cookie_expiry">Cookie Expiry (days)</label>
                            <input type="number" id="gdpr_cookie_expiry" name="gdpr_cookie_expiry" value="<?= htmlspecialchars($settings['gdpr_cookie_expiry'] ?? '365') ?>" min="1" max="3650">
                            <div class="hint">Number of days before consent expires.</div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="gdpr_orientation">Orientation</label>
                            <select id="gdpr_orientation" name="gdpr_orientation">
                                <option value="bottom" <?= ($settings['gdpr_orientation'] ?? 'bottom') === 'bottom' ? 'selected' : '' ?>>Bottom</option>
                                <option value="top" <?= ($settings['gdpr_orientation'] ?? '') === 'top' ? 'selected' : '' ?>>Top</option>
                                <option value="middle" <?= ($settings['gdpr_orientation'] ?? '') === 'middle' ? 'selected' : '' ?>>Middle</option>
                            </select>
                            <div class="hint">Position of the cookie banner on the page.</div>
                        </div>
                        <div class="form-group">
                            <label for="gdpr_position">Position</label>
                            <select id="gdpr_position" name="gdpr_position">
                                <option value="bottom" <?= ($settings['gdpr_position'] ?? 'bottom') === 'bottom' ? 'selected' : '' ?>>Bottom</option>
                                <option value="top" <?= ($settings['gdpr_position'] ?? '') === 'top' ? 'selected' : '' ?>>Top</option>
                                <option value="left" <?= ($settings['gdpr_position'] ?? '') === 'left' ? 'selected' : '' ?>>Left</option>
                                <option value="right" <?= ($settings['gdpr_position'] ?? '') === 'right' ? 'selected' : '' ?>>Right</option>
                            </select>
                            <div class="hint">Position of the small alert icon.</div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Banner Options</label>
                        <div class="checkbox-group">
                            <label>
                                <input type="checkbox" name="gdpr_high_privacy" value="1" <?= ($settings['gdpr_high_privacy'] ?? 'true') === 'true' ? 'checked' : '' ?>>
                                High Privacy Mode (must click "Accept" to enable services)
                            </label>
                            <label>
                                <input type="checkbox" name="gdpr_show_alert_small" value="1" <?= ($settings['gdpr_show_alert_small'] ?? 'false') === 'true' ? 'checked' : '' ?>>
                                Show Small Alert Icon
                            </label>
                            <label>
                                <input type="checkbox" name="gdpr_accept_all_on_click" value="1" <?= ($settings['gdpr_accept_all_on_click'] ?? 'false') === 'true' ? 'checked' : '' ?>>
                                Accept All on Click
                            </label>
                            <label>
                                <input type="checkbox" name="gdpr_adblocker" value="1" <?= ($settings['gdpr_adblocker'] ?? 'false') === 'true' ? 'checked' : '' ?>>
                                Detect Ad Blocker
                            </label>
                            <label>
                                <input type="checkbox" name="gdpr_handle_browser_dnt" value="1" <?= ($settings['gdpr_handle_browser_dnt'] ?? 'false') === 'true' ? 'checked' : '' ?>>
                                Honor "Do Not Track" Browser Setting
                            </label>
                            <label>
                                <input type="checkbox" name="gdpr_remove_credit" value="1" <?= ($settings['gdpr_remove_credit'] ?? 'false') === 'true' ? 'checked' : '' ?>>
                                Remove Credit Link
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="gdpr_mandatory_text">Banner Description Text</label>
                        <textarea id="gdpr_mandatory_text" name="gdpr_mandatory_text" maxlength="500"><?= htmlspecialchars($settings['gdpr_mandatory_text'] ?? 'This website uses cookies to provide you with the best experience.') ?></textarea>
                        <div class="hint">The main text shown in the cookie banner.</div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="gdpr_mandatory_btn_text">"Accept All" Button Text</label>
                            <input type="text" id="gdpr_mandatory_btn_text" name="gdpr_mandatory_btn_text" value="<?= htmlspecialchars($settings['gdpr_mandatory_btn_text'] ?? 'Accept All') ?>">
                        </div>
                        <div class="form-group">
                            <label for="gdpr_customize_btn_text">"Customize" Button Text</label>
                            <input type="text" id="gdpr_customize_btn_text" name="gdpr_customize_btn_text" value="<?= htmlspecialchars($settings['gdpr_customize_btn_text'] ?? 'Customize') ?>">
                        </div>
                        <div class="form-group">
                            <label for="gdpr_deny_all_btn_text">"Deny All" Button Text</label>
                            <input type="text" id="gdpr_deny_all_btn_text" name="gdpr_deny_all_btn_text" value="<?= htmlspecialchars($settings['gdpr_deny_all_btn_text'] ?? 'Deny All') ?>">
                        </div>
                    </div>
                </div>

                <div class="actions">
                    <button type="submit" class="btn btn-primary">Save Settings</button>
                </div>
            </form>
        </main>
    </div>
</body>
</html>