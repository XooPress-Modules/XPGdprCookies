<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GDPR Services - Admin</title>
    <link rel="icon" type="image/x-icon" href="/images/xp-favicon.ico">
    <link rel="stylesheet" href="/css/xoopress.css">
    <style>
        .actions { margin-bottom: 16px; }
        .btn { display: inline-block; padding: 8px 16px; border-radius: 4px; text-decoration: none; font-size: .9rem; cursor: pointer; border: none; }
        .btn-primary { background: #0073aa; color: #fff; }
        .btn-primary:hover { background: #005a87; }
        .btn-secondary { background: #43a047; color: #fff; }
        .btn-delete { background: #e53935; color: #fff; }
        .btn-delete:hover { background: #c62828; }
        .btn-edit { background: #ffb300; color: #fff; }
        .btn-edit:hover { background: #ff8f00; }
        .message { padding: 12px; border-radius: 6px; margin-bottom: 16px; }
        .message-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }
        .message-error { background: #ffebee; color: #c62828; border: 1px solid #ffcdd2; }
        .message-warning { background: #fff8e1; color: #f57f17; border: 1px solid #ffecb3; }
        .admin-table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; }
        .admin-table th, .admin-table td { padding: 10px 14px; text-align: left; border-bottom: 1px solid #e0e0e0; }
        .admin-table th { background: #f5f5f5; font-weight: 600; font-size: .85rem; color: #666; }
        .admin-table tr:hover { background: #fafafa; }
        .status-badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: .75rem; font-weight: 600; }
        .status-enabled { background: #e8f5e9; color: #2e7d32; }
        .status-disabled { background: #ffebee; color: #c62828; }
        .status-required { background: #e3f2fd; color: #1565c0; }
        .type-badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: .75rem; font-weight: 600; background: #f3e5f5; color: #7b1fa2; }
        .service-card { background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; padding: 16px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; }
        .service-card .service-info { flex: 1; }
        .service-card .service-info h3 { margin: 0 0 4px; font-size: 1rem; }
        .service-card .service-info .meta { font-size: .8rem; color: #888; }
        .service-card .service-actions { display: flex; gap: 8px; }
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center; }
        .modal-overlay.active { display: flex; }
        .modal-content { background: #fff; border-radius: 8px; padding: 24px; max-width: 600px; width: 90%; max-height: 80vh; overflow-y: auto; }
        .modal-content h2 { margin: 0 0 16px; }
        .modal-close { float: right; cursor: pointer; font-size: 1.4rem; color: #888; background: none; border: none; }
        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 4px; color: #444; font-size: .9rem; }
        .form-group .hint { font-size: .8rem; color: #888; margin-top: 2px; }
        .form-group input[type="text"], .form-group select, .form-group textarea { width: 100%; padding: 8px 12px; border: 1px solid #ccc; border-radius: 4px; font-size: .9rem; box-sizing: border-box; }
        .form-group textarea { min-height: 60px; }
        .form-group input[type="checkbox"] { margin-right: 6px; }
        .form-row { display: flex; flex-wrap: wrap; gap: 12px; }
        .form-row .form-group { flex: 1; min-width: 180px; }
        .service-type-header { font-size: 1.1rem; font-weight: 700; color: #333; margin: 24px 0 12px; padding-bottom: 4px; border-bottom: 2px solid #7b1fa2; }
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
                <h1>GDPR Services</h1>
                <div class="actions">
                    <a href="#" class="btn btn-primary" onclick="document.getElementById('addServiceModal').classList.add('active'); return false;">+ Add Service</a>
                    <a href="/admin/xpgdprcookies" class="btn btn-secondary">Settings</a>
                </div>
            </header>

            <?php if (!empty($message)): ?>
            <div class="message message-<?= htmlspecialchars($messageType ?? 'info') ?>"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <?php if (empty($services)): ?>
            <div style="text-align:center;color:#999;padding:40px;background:#fff;border-radius:8px;border:1px solid #e0e0e0;">
                No services configured yet. <a href="#" onclick="document.getElementById('addServiceModal').classList.add('active'); return false;">Add your first service</a>.
            </div>
            <?php else: ?>

            <?php foreach ($groupedByType as $type => $typeServices): ?>
            <h3 class="service-type-header"><?= htmlspecialchars($serviceTypes[$type] ?? ucfirst($type)) ?></h3>

            <?php foreach ($typeServices as $service): ?>
            <div class="service-card">
                <div class="service-info">
                    <h3>
                        <?= htmlspecialchars($service['name']) ?>
                        <span class="type-badge"><?= htmlspecialchars($serviceTypes[$service['type']] ?? $service['type']) ?></span>
                    </h3>
                    <div class="meta">
                        Key: <code><?= htmlspecialchars($service['service_key']) ?></code>
                        &middot; Sort: <?= (int)$service['sort_order'] ?>
                        <?php if (!empty($service['description'])): ?>
                        &middot; <?= htmlspecialchars(mb_substr($service['description'], 0, 100)) ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="service-actions">
                    <span class="status-badge <?= $service['is_enabled'] ? 'status-enabled' : 'status-disabled' ?>">
                        <?= $service['is_enabled'] ? 'Enabled' : 'Disabled' ?>
                    </span>
                    <?php if (!empty($service['is_required'])): ?>
                    <span class="status-badge status-required">Required</span>
                    <?php endif; ?>
                    <a href="#" class="btn btn-edit btn-sm" onclick="editService(<?= (int)$service['id'] ?>); return false;">Edit</a>
                    <a href="/admin/xpgdprcookies/services/delete/<?= (int)$service['id'] ?>" class="btn btn-delete btn-sm" onclick="return confirm('Delete this service?')">Delete</a>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>

    <!-- Add/Edit Service Modal -->
    <div class="modal-overlay" id="addServiceModal">
        <div class="modal-content">
            <button class="modal-close" onclick="this.closest('.modal-overlay').classList.remove('active');">&times;</button>
            <h2 id="modalTitle">Add Service</h2>

            <form id="serviceForm" method="POST" action="/admin/xpgdprcookies/services/save">
                <input type="hidden" name="id" id="service_id" value="">

                <div class="form-row">
                    <div class="form-group">
                        <label for="service_name">Service Name *</label>
                        <input type="text" id="service_name" name="name" required>
                        <div class="hint">Display name for the service (e.g. "Google Analytics").</div>
                    </div>
                    <div class="form-group">
                        <label for="service_key">Service Key *</label>
                        <select id="service_key" name="service_key" required>
                            <option value="">-- Select or type --</option>
                            <?php foreach ($availableKeys as $key => $label): ?>
                            <?php $disabled = in_array($key, $existingKeys ?? []) ? 'disabled' : ''; ?>
                            <option value="<?= htmlspecialchars($key) ?>" <?= $disabled ?>><?= htmlspecialchars($label) ?> <?= $disabled ? '(already added)' : '' ?></option>
                            <?php endforeach; ?>
                            <option value="custom">Custom (type below)</option>
                        </select>
                        <div class="hint">Tarte au Citron service identifier.</div>
                    </div>
                </div>

                <div class="form-group" id="custom_key_group" style="display:none;">
                    <label for="custom_key">Custom Key</label>
                    <input type="text" id="custom_key" name="custom_key" placeholder="e.g. mycustomservice">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="service_label">Label</label>
                        <input type="text" id="service_label" name="label">
                        <div class="hint">Display label shown to users (defaults to service name).</div>
                    </div>
                    <div class="form-group">
                        <label for="service_type">Type *</label>
                        <select id="service_type" name="type" required>
                            <?php foreach ($serviceTypes as $typeKey => $typeLabel): ?>
                            <option value="<?= htmlspecialchars($typeKey) ?>"><?= htmlspecialchars($typeLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="service_description">Description</label>
                    <textarea id="service_description" name="description" maxlength="500"></textarea>
                    <div class="hint">Brief description of what this service does.</div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="service_script_url">Script URL</label>
                        <input type="text" id="service_script_url" name="script_url" placeholder="https://">
                        <div class="hint">External script URL to load when enabled (optional).</div>
                    </div>
                    <div class="form-group">
                        <label for="service_sort_order">Sort Order</label>
                        <input type="number" id="service_sort_order" name="sort_order" value="0" min="0">
                    </div>
                </div>

                <div class="form-group">
                    <label for="service_script_params">Script Parameters (JSON)</label>
                    <textarea id="service_script_params" name="script_params" rows="2" placeholder='{}'></textarea>
                    <div class="hint">Optional JSON configuration for the service.</div>
                </div>

                <div style="display:flex;gap:16px;align-items:center;margin-bottom:14px;">
                    <label>
                        <input type="checkbox" name="is_enabled" value="1" checked>
                        Enabled
                    </label>
                    <label>
                        <input type="checkbox" name="is_required" value="1">
                        Required (cannot be denied)
                    </label>
                </div>

                <div class="actions">
                    <button type="submit" class="btn btn-primary">Save Service</button>
                    <button type="button" class="btn" style="background:#ccc;color:#333;" onclick="document.getElementById('addServiceModal').classList.remove('active');">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    // Handle custom service key
    document.getElementById('service_key').addEventListener('change', function() {
        var customGroup = document.getElementById('custom_key_group');
        if (this.value === 'custom') {
            customGroup.style.display = 'block';
        } else {
            customGroup.style.display = 'none';
        }
    });

    // Form submission handler for custom key
    document.getElementById('serviceForm').addEventListener('submit', function(e) {
        var keySelect = document.getElementById('service_key');
        var customKeyInput = document.getElementById('custom_key');
        if (keySelect.value === 'custom' && customKeyInput.value.trim()) {
            // Add a hidden input with the custom key value
            var hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'service_key';
            hidden.value = customKeyInput.value.trim();
            this.appendChild(hidden);
        }
    });

    // Edit service function - prefills the form
    var servicesData = <?= json_encode($services) ?>;

    function editService(id) {
        var service = servicesData.find(function(s) { return s.id == id; });
        if (!service) return;

        document.getElementById('modalTitle').textContent = 'Edit Service';
        document.getElementById('service_id').value = service.id;
        document.getElementById('service_name').value = service.name;
        document.getElementById('service_label').value = service.label || '';
        document.getElementById('service_type').value = service.type;
        document.getElementById('service_description').value = service.description || '';
        document.getElementById('service_script_url').value = service.script_url || '';
        document.getElementById('service_sort_order').value = service.sort_order || 0;
        document.getElementById('service_script_params').value = service.script_params || '';

        document.querySelector('input[name="is_enabled"]').checked = service.is_enabled == 1;
        document.querySelector('input[name="is_required"]').checked = service.is_required == 1;

        // Set the key select
        var keySelect = document.getElementById('service_key');
        var keyOption = keySelect.querySelector('option[value="' + service.service_key + '"]');
        if (keyOption && !keyOption.disabled) {
            keySelect.value = service.service_key;
            document.getElementById('custom_key_group').style.display = 'none';
        } else {
            keySelect.value = 'custom';
            document.getElementById('custom_key_group').style.display = 'block';
            document.getElementById('custom_key').value = service.service_key;
        }

        document.getElementById('addServiceModal').classList.add('active');
    }

    // Reset modal when closed
    document.getElementById('addServiceModal').addEventListener('click', function(e) {
        if (e.target === this) {
            this.classList.remove('active');
        }
    });

    // Reset form when modal is opened for new service
    document.querySelector('[onclick*="addServiceModal"]').addEventListener('click', function() {
        setTimeout(function() {
            if (document.getElementById('service_id').value === '' ) {
                document.getElementById('modalTitle').textContent = 'Add Service';
                document.getElementById('serviceForm').reset();
                document.getElementById('custom_key_group').style.display = 'none';
            }
        }, 50);
    });
    </script>
</body>
</html>