<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= csrf_meta('csrf-token') ?>
    <meta name="robots" content="noindex, nofollow">
    <script src="<?= base_url('assets/js/http.js') ?>"></script>
    <title>ChatIgniter - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { background-color: #0f172a; color: #f8fafc; font-family: system-ui, sans-serif; }
        .card-stat { background: #1e293b; border: 1px solid #334155; border-radius: 12px; }
        .table-custom { background: #1e293b; border-color: #334155; }
    </style>
</head>
<body class="p-4">

<div class="container-fluid max-width-xl">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-indigo p-2 rounded-3 text-white" style="background: linear-gradient(135deg, #6366f1, #a855f7);">
                <i class="fa-solid fa-gauge-high fs-4"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">ChatIgniter Admin Panel</h4>
                <small class="text-muted">System Overview & Diagnostics</small>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?php if ($userRole === 'superadmin'): ?>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createAdminModal">
                    <i class="fa-solid fa-user-plus me-1"></i> Add New Admin
                </button>
            <?php endif; ?>
            <a href="<?= base_url() ?>" class="btn btn-outline-light btn-sm"><i class="fa-solid fa-arrow-left me-1"></i> Back to Chat</a>
        </div>
    </div>

    <!-- Admin Navigation Tabs -->
    <ul class="nav nav-tabs border-secondary mb-4" id="adminTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active text-white" id="dashboard-tab" data-bs-toggle="tab" data-bs-target="#dashboard-pane" type="button" role="tab"><i class="fa-solid fa-chart-line me-1"></i> Dashboard Overview</button>
        </li>
        <?php if ($userRole === 'superadmin'): ?>
        <li class="nav-item" role="presentation">
            <button class="nav-link text-white" id="settings-tab" data-bs-toggle="tab" data-bs-target="#settings-pane" type="button" role="tab"><i class="fa-solid fa-sliders me-1"></i> LLM Provider Settings</button>
        </li>
        <?php endif; ?>
    </ul>

    <div class="tab-content" id="adminTabContent">
        <!-- Dashboard Overview Tab -->
        <div class="tab-pane fade show active" id="dashboard-pane" role="tabpanel">
            <!-- Stat Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card-stat p-3">
                        <div class="text-muted small text-uppercase fw-semibold mb-1">Total Registered Users</div>
                        <div class="fs-2 fw-bold text-indigo"><?= $totalUsers ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card-stat p-3">
                        <div class="text-muted small text-uppercase fw-semibold mb-1">Total Prompts Processed</div>
                        <div class="fs-2 fw-bold text-success"><?= $totalChats ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card-stat p-3">
                        <div class="text-muted small text-uppercase fw-semibold mb-1">Guest Sessions</div>
                        <div class="fs-2 fw-bold text-warning"><?= $totalGuests ?></div>
                    </div>
                </div>
            </div>

    <!-- Provider Status Card -->
    <div class="card-stat p-3 mb-4">
        <h6 class="fw-bold mb-3"><i class="fa-solid fa-circle-nodes me-2" style="color:#a855f7;"></i>Provider Status</h6>
        <div class="row g-2">
            <?php
            $ps = $providerStatus ?? [];
            $badges = [
                ['icon' => 'fa-brain',        'color' => '#6366f1', 'label' => '🧠 WebIQ API / Demo', 'ok' => $ps['webiq_php']   ?? true,  'detail' => 'Offline demo available'],
                ['icon' => 'fa-bolt',         'color' => '#f59e0b', 'label' => '⚡ WebIQ Metal',       'ok' => $ps['metal_full']  ?? false, 'detail' => $ps['metal_device'] ?? ($ps['metal_macos'] ?? false ? ($ps['metal_ffi'] ?? false ? 'Model missing — run php spark webiq:download-model' : 'Enable ffi.enable=1 in php.ini') : 'macOS required')],
                ['icon' => 'fa-globe',        'color' => '#10b981', 'label' => '🌐 OpenRouter',        'ok' => $ps['openrouter']  ?? false, 'detail' => ($ps['openrouter'] ?? false) ? 'API key configured' : 'Add API key in settings'],
                ['icon' => 'fa-robot',        'color' => '#3b82f6', 'label' => '🤗 HuggingFace',       'ok' => $ps['huggingface'] ?? false, 'detail' => ($ps['huggingface'] ?? false) ? 'API key configured' : 'Add API key in settings'],
                ['icon' => 'fa-server',       'color' => '#8b5cf6', 'label' => '🦙 Ollama Local',      'ok' => $ps['ollama']      ?? false, 'detail' => ($ps['ollama'] ?? false) ? 'Running at localhost:11434' : 'Not running'],
                ['icon' => 'fa-microchip',    'color' => '#06b6d4', 'label' => '🖥️ Transformers.js',  'ok' => true,                       'detail' => 'Client-side WebGPU/WASM'],
            ];
            foreach ($badges as $b):
                $bg  = $b['ok'] ? 'rgba(16,185,129,0.12)' : 'rgba(100,116,139,0.15)';
                $dot = $b['ok'] ? '#10b981' : '#475569';
            ?>
            <div class="col-md-4 col-sm-6">
                <div class="d-flex align-items-start gap-2 p-2 rounded-2" style="background:<?= $bg ?>; border:1px solid <?= $b['ok'] ? 'rgba(16,185,129,0.3)' : 'rgba(100,116,139,0.2)' ?>;">
                    <span style="color:<?= $dot ?>; margin-top:3px;"><i class="fa-solid fa-circle" style="font-size:8px;"></i></span>
                    <div>
                        <div class="fw-semibold" style="font-size:0.82rem;"><?= $b['label'] ?></div>
                        <div class="text-muted" style="font-size:0.72rem;"><?= htmlspecialchars($b['detail']) ?></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Tables -->
    <div class="row g-4">
        <!-- Recent Users -->
        <div class="col-md-6">
            <div class="card-stat p-3">
                <h6 class="fw-bold mb-3"><i class="fa-solid fa-users text-indigo me-2"></i> Recent Registered Users</h6>
                <div class="table-responsive">
                    <table class="table table-dark table-hover mb-0" style="font-size: 0.85rem;">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Joined</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentUsers as $user): ?>
                                <tr>
                                    <td><?= $user['id'] ?></td>
                                    <td><?= htmlspecialchars($user['name']) ?></td>
                                    <td><?= htmlspecialchars($user['email']) ?></td>
                                    <td><?= $user['created_at'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recentUsers)): ?>
                                <tr><td colspan="4" class="text-muted text-center py-3">No registered users yet</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Recent Chats -->
        <div class="col-md-6">
            <div class="card-stat p-3">
                <h6 class="fw-bold mb-3"><i class="fa-solid fa-comments text-success me-2"></i> Recent Prompts Log</h6>
                <div class="table-responsive">
                    <table class="table table-dark table-hover mb-0" style="font-size: 0.85rem;">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Provider</th>
                                <th>Prompt</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentChats as $chat): ?>
                                <tr>
                                    <td><?= $chat['id'] ?></td>
                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($chat['provider']) ?></span></td>
                                    <td class="text-truncate" style="max-width: 200px;"><?= htmlspecialchars($chat['prompt']) ?></td>
                                    <td><?= $chat['created_at'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recentChats)): ?>
                                <tr><td colspan="4" class="text-muted text-center py-3">No prompts recorded yet</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($userRole === 'superadmin'): ?>
<!-- LLM Settings Tab Pane -->
<div class="tab-pane fade" id="settings-pane" role="tabpanel">
    <div class="card-stat p-4 max-width-lg">
        <h5 class="fw-bold mb-3"><i class="fa-solid fa-sliders text-indigo me-2"></i> System & Provider Configuration</h5>
        <p class="text-muted small mb-4">Manage LLM API keys, models, and provider selection. Settings are saved in the application database and take precedence over environment defaults.</p>

        <form id="settingsForm" onsubmit="handleSaveSettings(event)">
            <!-- General Settings -->
            <div class="card bg-dark border-secondary p-3 mb-4">
                <h6 class="fw-bold text-indigo mb-3"><i class="fa-solid fa-gear me-1"></i> Core Application Settings</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small">Default Provider</label>
                        <select name="default_provider" class="form-select bg-dark text-white border-secondary">
                            <option value="webiq"      <?= $defaultProvider === 'webiq'       ? 'selected' : '' ?>>🧠 WebIQ API / Offline Demo</option>
                            <option value="webiq_metal"<?= $defaultProvider === 'webiq_metal' ? 'selected' : '' ?>>⚡ WebIQ Metal (Apple Silicon)</option>
                            <option value="local_js"   <?= $defaultProvider === 'local_js'    ? 'selected' : '' ?>>🖥️ Transformers.js (Browser WASM)</option>
                            <option value="openrouter" <?= $defaultProvider === 'openrouter'  ? 'selected' : '' ?>>🌐 OpenRouter</option>
                            <option value="huggingface"<?= $defaultProvider === 'huggingface' ? 'selected' : '' ?>>🤗 HuggingFace</option>
                            <option value="ollama"     <?= $defaultProvider === 'ollama'      ? 'selected' : '' ?>>🦙 Ollama Local</option>
                            <option value="native_php" <?= $defaultProvider === 'native_php'  ? 'selected' : '' ?>>🐘 Native PHP GGUF Demo</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Guest Free Query Limit</label>
                        <input type="number" name="guest_query_limit" class="form-control bg-dark text-white border-secondary" value="<?= $guestQueryLimit ?>" min="0" required>
                    </div>
                </div>
            </div>

            <!-- WebIQ Engine Settings -->
            <div class="card bg-dark border-secondary p-3 mb-4" style="border-color:#6366f1!important;">
                <h6 class="fw-bold mb-3" style="color:#a855f7;"><i class="fa-solid fa-brain me-1"></i> WebIQ Engine Settings</h6>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small">Max Tokens</label>
                        <input type="number" name="webiq_max_tokens" class="form-control bg-dark text-white border-secondary" value="<?= htmlspecialchars($webiqMaxTokens ?? '512') ?>" min="64" max="4096">
                        <small class="text-muted">Max tokens per response (default: 512)</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">Temperature</label>
                        <input type="number" name="webiq_temperature" class="form-control bg-dark text-white border-secondary" value="<?= htmlspecialchars($webiqTemperature ?? '0.7') ?>" min="0" max="2" step="0.1">
                        <small class="text-muted">0.0 = deterministic, 1.0 = creative</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">ReAct Agent</label>
                        <select name="webiq_agent_enabled" class="form-select bg-dark text-white border-secondary">
                            <option value="1" <?= ($webiqAgentEnabled ?? '1') === '1' ? 'selected' : '' ?>>✅ Enabled (tools + reasoning)</option>
                            <option value="0" <?= ($webiqAgentEnabled ?? '1') === '0' ? 'selected' : '' ?>>❌ Disabled (direct API only)</option>
                        </select>
                        <small class="text-muted">Enables Thought/Action/Observation loop with calculator, search, datetime tools</small>
                    </div>
                    <div class="col-12">
                        <label class="form-label small">WebIQ Metal — Custom GGUF Model Path</label>
                        <input type="text" name="webiq_metal_model_path" class="form-control bg-dark text-white border-secondary" value="<?= htmlspecialchars($webiqModelPath ?? '') ?>" placeholder="Leave blank for auto-detect (models/Llama-3.2-1B-Instruct-Q8_0.gguf)">
                        <small class="text-muted">Download with: <code>php spark webiq:download-model</code> (1.32 GB, Llama 3.2 1B Q8)</small>
                    </div>
                </div>
            </div>


            <!-- WebGPU Transformers.js Client-Side AI Settings -->
            <div class="card bg-dark border-secondary p-3 mb-4">
                <h6 class="fw-bold text-info mb-3"><i class="fa-solid fa-bolt me-1"></i> Browser AI (Transformers.js) Settings</h6>
                <div class="mb-3">
                    <label class="form-label small">WebGPU Model Tag (HuggingFace ONNX Repository)</label>
                    <input type="text" name="webgpu_model" id="webgpuModelInput" class="form-control bg-dark text-white border-secondary" value="<?= htmlspecialchars($webgpuModel ?? 'onnx-community/Qwen2.5-0.5B-Instruct') ?>" required>
                    <small class="text-muted">Requires a Transformers.js 2.x-compatible model and sufficient browser memory. Uses WASM; GPU acceleration is not guaranteed.</small>
                </div>
                <div class="border border-secondary rounded p-3 bg-slate">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div>
                            <span class="fw-semibold text-white small"><i class="fa-solid fa-cloud-arrow-down me-1 text-info"></i> Pre-Load & Cache WebGPU Model Assets</span>
                            <small class="text-muted d-block">Test download & pre-cache model files in your browser cache/IndexedDB.</small>
                        </div>
                        <button type="button" class="btn btn-outline-info btn-sm fw-semibold" onclick="preloadWebGPUModel()">
                            <i class="fa-solid fa-download me-1"></i> Test & Cache Model
                        </button>
                    </div>
                    <div id="webgpu-preload-status" class="small text-muted d-none">
                        <span id="webgpu-status-msg">Initializing Transformers.js engine...</span>
                        <div class="progress mt-2 bg-dark border border-secondary" style="height: 12px;">
                            <div id="webgpu-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-info" style="width: 0%">0%</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Native PHP LLM Settings -->

            <div class="card bg-dark border-secondary p-3 mb-4">
                <h6 class="fw-bold text-success mb-3"><i class="fa-solid fa-microchip me-1"></i> Native PHP GGUF Demo Settings</h6>
                <div>
                    <label class="form-label small">GGUF Model File Name (stored in <code>writable/models/</code>)</label>
                    <input type="text" name="native_php_model" class="form-control bg-dark text-white border-secondary" value="<?= htmlspecialchars($nativePhpModel) ?>" required>
                    <small class="text-muted">This path parses GGUF metadata and returns demo text, not trained-model inference. A download does not enable full generation.</small>
                </div>
            </div>


            <!-- OpenRouter Settings -->
            <div class="card bg-dark border-secondary p-3 mb-4">
                <h6 class="fw-bold text-warning mb-3"><i class="fa-solid fa-cloud me-1"></i> OpenRouter Cloud Settings</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small">OpenRouter API Key</label>
                        <input type="password" name="openrouter_api_key" class="form-control bg-dark text-white border-secondary" value="<?= htmlspecialchars($openRouterApiKey) ?>" placeholder="sk-or-v1-...">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">OpenRouter Model ID</label>
                        <input type="text" name="openrouter_model" class="form-control bg-dark text-white border-secondary" value="<?= htmlspecialchars($openRouterModel) ?>" required>
                    </div>
                </div>
            </div>

            <!-- HuggingFace Settings -->
            <div class="card bg-dark border-secondary p-3 mb-4">
                <h6 class="fw-bold text-info mb-3"><i class="fa-solid fa-brain me-1"></i> HuggingFace Cloud Settings</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small">HuggingFace API Token</label>
                        <input type="password" name="huggingface_api_key" class="form-control bg-dark text-white border-secondary" value="<?= htmlspecialchars($huggingFaceApiKey) ?>" placeholder="hf_...">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">HuggingFace Model Tag</label>
                        <input type="text" name="huggingface_model" class="form-control bg-dark text-white border-secondary" value="<?= htmlspecialchars($huggingFaceModel) ?>" required>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary px-4 fw-semibold"><i class="fa-solid fa-floppy-disk me-1"></i> Save Configuration</button>
        </form>

        <div class="alert alert-danger mt-3 d-none" id="settingsErrorAlert"></div>
        <div class="alert alert-success mt-3 d-none" id="settingsSuccessAlert"></div>
    </div>
</div>
<?php endif; ?>
</div>
</div>

<!-- Create Admin Modal -->
<div class="modal fade" id="createAdminModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-shield me-2 text-primary"></i> Add New Administrator</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="createAdminForm" onsubmit="handleCreateAdmin(event)">
                    <div class="mb-3">
                        <label class="form-label small">Admin Full Name</label>
                        <input type="text" name="name" class="form-control bg-dark text-white border-secondary" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Admin Email Address</label>
                        <input type="email" name="email" class="form-control bg-dark text-white border-secondary" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Temporary Password</label>
                        <input type="password" name="password" class="form-control bg-dark text-white border-secondary" required>
                        <small class="text-muted">The user will be forced to change this password on their first login.</small>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-semibold">Create Admin Account</button>
                </form>
                <div class="alert alert-danger mt-3 d-none" id="adminErrorAlert"></div>
                <div class="alert alert-success mt-3 d-none" id="adminSuccessAlert"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const csrfFetch = window.chatIgniterFetch;

    async function handleCreateAdmin(event) {
        event.preventDefault();
        const form = event.target;
        const alertErr = document.getElementById('adminErrorAlert');
        const alertSucc = document.getElementById('adminSuccessAlert');
        alertErr.classList.add('d-none');
        alertSucc.classList.add('d-none');

        try {
            const res = await csrfFetch('<?= base_url('admin/create-admin') ?>', {
                method: 'POST',
                body: new URLSearchParams(new FormData(form))
            });
            const data = await res.json();

            if (data.status === 'success') {
                alertSucc.textContent = data.message;
                alertSucc.classList.remove('d-none');
                form.reset();
                setTimeout(() => window.location.reload(), 1500);
            } else {
                alertErr.textContent = data.message;
                alertErr.classList.remove('d-none');
            }
        } catch (e) {
            alertErr.textContent = 'Error processing request.';
            alertErr.classList.remove('d-none');
        }
    }

    async function handleSaveSettings(event) {
        event.preventDefault();
        const form = event.target;
        const alertErr = document.getElementById('settingsErrorAlert');
        const alertSucc = document.getElementById('settingsSuccessAlert');
        alertErr.classList.add('d-none');
        alertSucc.classList.add('d-none');

        try {
            const res = await csrfFetch('<?= base_url('admin/settings') ?>', {
                method: 'POST',
                body: new URLSearchParams(new FormData(form))
            });
            const data = await res.json();

            if (data.status === 'success') {
                alertSucc.textContent = data.message;
                alertSucc.classList.remove('d-none');
            } else {
                alertErr.textContent = data.message;
                alertErr.classList.remove('d-none');
            }
        } catch (e) {
            alertErr.textContent = 'Failed to save settings.';
            alertErr.classList.remove('d-none');
        }
    }
</script>
<script type="module">
    import { pipeline } from 'https://cdn.jsdelivr.net/npm/@xenova/transformers@2.14.0';

    window.preloadWebGPUModel = async function() {
        const modelTag = document.getElementById('webgpuModelInput').value.trim() || 'Xenova/SmolLM2-135M-Instruct';
        const statusBox = document.getElementById('webgpu-preload-status');
        const statusMsg = document.getElementById('webgpu-status-msg');
        const progressBar = document.getElementById('webgpu-progress-bar');

        statusBox.classList.remove('d-none');
        statusMsg.textContent = `Connecting to HuggingFace Hub for model: ${modelTag}...`;
        progressBar.style.width = '0%';
        progressBar.textContent = '0%';

        try {
            const pipe = await pipeline('text-generation', modelTag, {
                progress_callback: (info) => {
                    if (info.status === 'downloading') {
                        let percent = Math.round((info.loaded / info.total) * 100);
                        progressBar.style.width = percent + '%';
                        progressBar.textContent = percent + '%';
                        statusMsg.textContent = `Downloading file: ${info.file} (${percent}%)`;
                    } else if (info.status === 'done') {
                        progressBar.style.width = '100%';
                        progressBar.textContent = '100%';
                        statusMsg.textContent = `File downloaded: ${info.file}`;
                    }
                }
            });

            progressBar.classList.replace('bg-info', 'bg-success');
            progressBar.classList.remove('progress-bar-animated');
            statusMsg.textContent = `✅ WebGPU Model (${modelTag}) downloaded & cached in browser successfully!`;
        } catch (err) {
            progressBar.classList.replace('bg-info', 'bg-danger');
            statusMsg.textContent = `❌ Error downloading WebGPU model: ${err.message}`;
            console.error('WebGPU pre-load error:', err);
        }
    };
</script>
</body>
</html>

