<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= csrf_meta('csrf-token') ?>
    <meta name="description" content="ChatIgniter is an open-source, self-hosted PHP AI chat application built with CodeIgniter 4, with OpenRouter, Hugging Face, Ollama, and browser-based model options.">
    <script src="<?= base_url('assets/js/http.js') ?>"></script>
    <title>ChatIgniter - Lightweight Open-Source AI Chat</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Highlight.js for Code Highlighting -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/github-dark.min.css">
    <!-- KaTeX for Math & Formula Rendering -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/katex.min.css">

    <style>
        :root {
            --ci-bg-dark: #0f172a;
            --ci-sidebar-bg: #1e293b;
            --ci-chat-bg: #0f172a;
            --ci-card-bg: #1e293b;
            --ci-accent: #6366f1;
            --ci-accent-hover: #4f46e5;
            --ci-border: #334155;
            --ci-text-muted: #94a3b8;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--ci-bg-dark);
            color: #f8fafc;
            height: 100vh;
            overflow: hidden;
        }

        /* App Wrapper */
        .app-container {
            display: flex;
            height: 100vh;
            width: 100vw;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 280px;
            background-color: var(--ci-sidebar-bg);
            border-right: 1px solid var(--ci-border);
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease;
        }

        .sidebar-brand {
            padding: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            border-bottom: 1px solid var(--ci-border);
        }

        .brand-icon {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, #6366f1, #a855f7);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            color: white;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }

        .history-list {
            flex: 1;
            overflow-y: auto;
            padding: 0.75rem;
        }

        .history-item {
            padding: 0.65rem 0.85rem;
            border-radius: 8px;
            color: #cbd5e1;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            cursor: pointer;
            font-size: 0.875rem;
            transition: background 0.2s ease;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .history-item:hover {
            background-color: rgba(255, 255, 255, 0.05);
            color: white;
        }

        .sidebar-footer {
            padding: 1rem;
            border-top: 1px solid var(--ci-border);
        }

        /* Main Chat Area */
        .chat-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            height: 100vh;
            background-color: var(--ci-chat-bg);
        }

        .chat-header {
            padding: 0.9rem 1.5rem;
            border-bottom: 1px solid var(--ci-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            background-color: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(10px);
        }

        .messages-container {
            flex: 1;
            overflow-y: auto;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }

        /* Chat Bubbles */
        .message-row {
            display: flex;
            gap: 1rem;
            max-width: 85%;
        }

        .message-row.user {
            margin-left: auto;
            flex-direction: row-reverse;
        }

        .avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 0.9rem;
        }

        .avatar.user-avatar {
            background: #3b82f6;
            color: white;
        }

        .avatar.bot-avatar {
            background: linear-gradient(135deg, #6366f1, #a855f7);
            color: white;
        }

        .message-content {
            background-color: var(--ci-card-bg);
            padding: 0.9rem 1.2rem;
            border-radius: 14px;
            border: 1px solid var(--ci-border);
            line-height: 1.6;
            font-size: 0.95rem;
            position: relative;
        }

        .message-row.user .message-content {
            background-color: var(--ci-accent);
            border-color: var(--ci-accent);
            color: white;
        }

        .message-actions {
            margin-top: 0.5rem;
            display: flex;
            gap: 0.5rem;
            opacity: 0.7;
        }

        .message-actions button {
            background: transparent;
            border: none;
            color: var(--ci-text-muted);
            font-size: 0.8rem;
            cursor: pointer;
            padding: 2px 6px;
            border-radius: 4px;
        }

        .message-actions button:hover {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
        }

        /* Input Area */
        .input-area {
            padding: 1rem 1.5rem 1.5rem 1.5rem;
            background-color: var(--ci-chat-bg);
        }

        .input-box-wrapper {
            position: relative;
            background-color: var(--ci-card-bg);
            border: 1px solid var(--ci-border);
            border-radius: 16px;
            padding: 0.75rem 1rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .input-box-wrapper:focus-within {
            border-color: var(--ci-accent);
            box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.25);
        }

        textarea.chat-input {
            background: transparent;
            border: none;
            color: white;
            resize: none;
            outline: none;
            width: 100%;
            max-height: 150px;
            font-size: 0.95rem;
        }

        .input-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .btn-send {
            background-color: var(--ci-accent);
            color: white;
            border: none;
            border-radius: 10px;
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .btn-send:hover {
            background-color: var(--ci-accent-hover);
            transform: scale(1.05);
        }

        /* Pulse / Typing Animation */
        .typing-indicator {
            display: flex;
            gap: 4px;
            align-items: center;
            padding: 4px 8px;
        }

        .typing-dot {
            width: 6px;
            height: 6px;
            background: var(--ci-text-muted);
            border-radius: 50%;
            animation: typing 1.4s infinite ease-in-out both;
        }

        .typing-dot:nth-child(1) { animation-delay: -0.32s; }
        .typing-dot:nth-child(2) { animation-delay: -0.16s; }

        @keyframes typing {
            0%, 80%, 100% { transform: scale(0); }
            40% { transform: scale(1); }
        }

        /* Transformers.js Model Setup Banner */
        .tjs-setup-banner {
            background: linear-gradient(135deg, rgba(6,182,212,0.08) 0%, rgba(99,102,241,0.08) 100%);
            border: 1px solid rgba(6,182,212,0.25);
            border-radius: 16px;
            padding: 1.75rem;
            margin: auto;
            max-width: 520px;
            width: 100%;
            animation: bannerFadeIn 0.4s ease;
        }
        @keyframes bannerFadeIn {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .tjs-setup-banner .tjs-icon {
            width: 48px; height: 48px;
            background: linear-gradient(135deg, #06b6d4, #6366f1);
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem; color: white;
            box-shadow: 0 4px 16px rgba(6,182,212,0.3);
        }
        .tjs-setup-banner h5 { font-weight: 700; margin-bottom: 0.25rem; }
        .tjs-setup-banner .tjs-subtitle { color: #94a3b8; font-size: 0.82rem; }
        .tjs-setup-banner .tjs-detail-card {
            background: rgba(15,23,42,0.6);
            border: 1px solid var(--ci-border);
            border-radius: 10px;
            padding: 0.75rem 1rem;
        }
        .tjs-setup-banner .tjs-detail-row {
            display: flex; justify-content: space-between;
            font-size: 0.8rem; padding: 0.15rem 0;
        }
        .tjs-setup-banner .tjs-detail-row .tjs-label { color: #94a3b8; }
        .tjs-setup-banner .tjs-detail-row .tjs-value { color: #e2e8f0; font-weight: 600; }
        .tjs-setup-banner .btn-tjs-install {
            background: linear-gradient(135deg, #06b6d4, #6366f1);
            color: white; border: none;
            border-radius: 10px;
            padding: 0.6rem 1.5rem;
            font-weight: 600; font-size: 0.9rem;
            transition: all 0.25s ease;
            box-shadow: 0 4px 16px rgba(99,102,241,0.25);
        }
        .tjs-setup-banner .btn-tjs-install:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 24px rgba(99,102,241,0.35);
        }
        .tjs-setup-banner .btn-tjs-install:disabled {
            opacity: 0.65; transform: none;
            box-shadow: none; cursor: not-allowed;
        }
        .tjs-setup-banner .tjs-progress-wrap {
            background: rgba(15,23,42,0.6);
            border: 1px solid var(--ci-border);
            border-radius: 10px;
            padding: 0.9rem 1rem;
        }
        .tjs-setup-banner .tjs-file-list {
            max-height: 90px; overflow-y: auto;
            font-size: 0.72rem; color: #94a3b8;
            margin-top: 0.5rem;
        }
        .tjs-setup-banner .tjs-ready-badge {
            background: rgba(16,185,129,0.12);
            border: 1px solid rgba(16,185,129,0.3);
            border-radius: 10px;
            padding: 0.75rem 1rem;
            display: flex; align-items: center; gap: 0.6rem;
        }
        .tjs-setup-banner .tjs-ready-badge .tjs-check {
            width: 32px; height: 32px;
            background: #10b981; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 0.9rem;
        }
        @keyframes tjsPulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        .tjs-pulse { animation: tjsPulse 1.5s ease-in-out infinite; }
    </style>
</head>
<body>

<div class="app-container">
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon"><i class="fa-solid fa-fire-flame-curved"></i></div>
            <div>
                <h6 class="mb-0 fw-bold">ChatIgniter</h6>
                <small class="text-muted" style="font-size: 0.75rem;">Self-hosted AI Chat</small>
            </div>
        </div>

        <div class="p-2">
            <button class="btn btn-outline-light w-100 btn-sm rounded-3 py-2 text-start px-3" onclick="startNewChat()">
                <i class="fa-solid fa-plus me-2"></i> New Chat
            </button>
        </div>

        <div class="history-list" id="historyList">
            <small class="text-uppercase text-muted fw-bold px-2 mb-2 d-block" style="font-size: 0.68rem; letter-spacing: 0.5px;">Recent Chats</small>
            <!-- Chat history populated dynamically -->
        </div>

        <div class="sidebar-footer">
            <?php if ($isLoggedIn): ?>
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2 overflow-hidden me-2">
                        <div class="avatar user-avatar" style="width: 32px; height: 32px; font-size: 0.8rem;">
                            <?= esc(strtoupper(substr($userName, 0, 1))) ?>
                        </div>
                        <div class="text-truncate">
                            <div class="fw-semibold text-truncate" style="font-size: 0.85rem;"><?= htmlspecialchars($userName) ?></div>
                            <small class="text-muted d-block text-truncate" style="font-size: 0.75rem;"><?= htmlspecialchars($userEmail) ?></small>
                        </div>
                    </div>
                    <form action="<?= base_url('auth/logout') ?>" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Logout" aria-label="Logout">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div class="card bg-dark border-secondary p-2 mb-2 text-center" style="font-size: 0.8rem;">
                    <i class="fa-solid fa-gift text-warning mb-1"></i>
                    <span>Guest Mode (<?= (int) $guestQueryLimit ?> Free Queries)</span>
                </div>
                <button class="btn btn-indigo text-white w-100 btn-sm rounded-3 py-2 fw-semibold" style="background-color: var(--ci-accent);" data-bs-toggle="modal" data-bs-target="#authModal">
                    <i class="fa-solid fa-arrow-right-to-bracket me-1"></i> Login / Register
                </button>
            <?php endif; ?>
        </div>
    </aside>

    <!-- Main Chat Content Area -->
    <main class="chat-area">
        <!-- Header -->
        <header class="chat-header">
            <div class="d-flex align-items-center gap-2">
                <select class="form-select form-select-sm bg-dark text-white border-secondary rounded-3" id="providerSelect" style="width: 230px;">
                    <?php foreach ($providers as $key => $name): ?>
                        <option value="<?= $key ?>" <?= $key === $defaultProvider ? 'selected' : '' ?>><?= $name ?></option>
                    <?php endforeach; ?>
                </select>

                <button type="button" id="webSearchToggleBtn" class="btn btn-sm btn-outline-secondary rounded-3 d-flex align-items-center gap-1" onclick="toggleWebSearch()" title="Toggle Web Search RAG for real-time information">
                    <i class="fa-solid fa-globe"></i> Web Search: <span id="webSearchStatusText" class="fw-semibold">AUTO</span>
                </button>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="<?= base_url('chat/export') ?>" class="btn btn-sm btn-outline-light rounded-3" title="Export Chat Transcript">
                    <i class="fa-solid fa-download me-1"></i> Export Chat
                </a>
                <?php if (!empty($isAdmin) && $isAdmin): ?>
                <a href="<?= base_url('admin') ?>" class="btn btn-sm btn-outline-primary rounded-3" title="Admin Dashboard">
                    <i class="fa-solid fa-user-shield me-1"></i> Admin
                </a>
                <?php endif; ?>

                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1" style="font-size: 0.75rem;">
                    <i class="fa-solid fa-circle me-1" style="font-size: 0.5rem;"></i> System Ready
                </span>
            </div>
        </header>

        <!-- Messages Container -->
        <div class="messages-container" id="messagesContainer">
            <!-- Initial Welcome Message -->
            <div class="message-row bot">
                <div class="avatar bot-avatar"><i class="fa-solid fa-robot"></i></div>
                <div class="message-content">
                    <h6 class="fw-bold mb-1">Welcome to ChatIgniter! 🔥</h6>
                    <p class="mb-0 text-secondary" style="font-size: 0.9rem;">
                        Your lightweight, open-source AI platform. Ask me anything, generate code, or explore local LLMs!
                    </p>
                </div>
            </div>
        </div>

        <!-- Input Area -->
        <footer class="input-area">
            <!-- Local AI Download Progress UI (Hidden by Default) -->
            <div id="ai-loading-container" class="mb-3 d-none">
                <small id="ai-status-text" class="text-muted">Initializing local engine...</small>
                <div class="progress mt-1 bg-dark border border-secondary" style="height: 10px;">
                    <div id="ai-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-info" role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>

            <div class="input-box-wrapper">
                <textarea class="chat-input" id="chatInput" rows="1" placeholder="Type your prompt here... (Press Enter to send)" onkeydown="handleKeyDown(event)"></textarea>
                <div class="input-toolbar">
                    <small class="text-muted" style="font-size: 0.75rem;">Powered by CodeIgniter 4 & Bootstrap 5</small>
                    <button class="btn-send" id="sendBtn" onclick="submitPrompt()" title="Send Prompt">
                        <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </div>
            </div>
        </footer>
    </main>
</div>

<!-- Auth Modal (Login / Register) -->
<div class="modal fade" id="authModal" tabindex="-1" aria-labelledby="authModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-slate border-secondary text-white" style="background-color: var(--ci-sidebar-bg);">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold" id="authModalLabel">
                    <i class="fa-solid fa-lock text-indigo me-2" style="color: var(--ci-accent);"></i> Account Required
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3" id="authModalSubtitle">
                    Please log in or create an account to continue after your <?= (int) $guestQueryLimit ?> free guest queries.
                </p>

                <!-- Auth Navigation Tabs -->
                <ul class="nav nav-pills nav-justified mb-3" id="authTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="login-tab" data-bs-toggle="tab" data-bs-target="#login-pane" type="button" role="tab">Login</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="register-tab" data-bs-toggle="tab" data-bs-target="#register-pane" type="button" role="tab">Register</button>
                    </li>
                </ul>

                <div class="tab-content" id="authTabContent">
                    <!-- Login Pane -->
                    <div class="tab-pane fade show active" id="login-pane" role="tabpanel">
                        <form id="loginForm" onsubmit="handleAuthSubmit(event, 'login')">
                            <div class="mb-3">
                                <label class="form-label small">Email Address</label>
                                <input type="email" name="email" class="form-control bg-dark text-white border-secondary" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small">Password</label>
                                <input type="password" name="password" class="form-control bg-dark text-white border-secondary" required>
                            </div>
                            <button type="submit" class="btn text-white w-100 py-2 fw-semibold" style="background-color: var(--ci-accent);">Login</button>
                        </form>
                    </div>

                    <!-- Register Pane -->
                    <div class="tab-pane fade" id="register-pane" role="tabpanel">
                        <form id="registerForm" onsubmit="handleAuthSubmit(event, 'register')">
                            <div class="mb-3">
                                <label class="form-label small">Full Name</label>
                                <input type="text" name="name" class="form-control bg-dark text-white border-secondary" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small">Email Address</label>
                                <input type="email" name="email" class="form-control bg-dark text-white border-secondary" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small">Password</label>
                                <input type="password" name="password" class="form-control bg-dark text-white border-secondary" required>
                            </div>
                            <button type="submit" class="btn text-white w-100 py-2 fw-semibold" style="background-color: var(--ci-accent);">Create Account</button>
                        </form>
                    </div>
                </div>

                <div class="alert alert-danger mt-3 d-none" id="authErrorAlert"></div>
            </div>
        </div>
    </div>
</div>

<!-- Force Password Change Modal -->
<div class="modal fade" id="changePasswordModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-slate border-warning text-white" style="background-color: var(--ci-sidebar-bg);">
            <div class="modal-header border-warning text-warning">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-key me-2"></i> Security Update Required</h5>
            </div>
            <div class="modal-body">
                <p class="text-muted small">First-time login detected. You must change your temporary default password to a strong secured password before proceeding.</p>
                <form id="changePasswordForm" onsubmit="handleChangePasswordSubmit(event)">
                    <div class="mb-3">
                        <label class="form-label small">New Secured Password</label>
                        <input type="password" name="new_password" class="form-control bg-dark text-white border-secondary" required minlength="8" maxlength="72" autocomplete="new-password">
                    </div>
                    <button type="submit" class="btn btn-warning w-100 fw-semibold text-dark">Update Password & Continue</button>
                </form>
                <div class="alert alert-danger mt-3 d-none" id="changePasswordErrorAlert"></div>
            </div>
        </div>
    </div>
</div>

<!-- JS Libraries -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/marked@18.3.0/lib/marked.umd.js"></script>
<script src="https://cdn.jsdelivr.net/npm/dompurify@3.5.0/dist/purify.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/katex.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/contrib/auto-render.min.js"></script>

<?php if (isset($isClientSide) && $isClientSide): ?>
<script type="module">
    import { pipeline, env } from 'https://cdn.jsdelivr.net/npm/@xenova/transformers@2.14.0';
    env.allowLocalModels = false;
    env.useBrowserCache  = true;

    // ── State ──────────────────────────────────────────────────────────────
    // 'unchecked' → 'not_installed' → 'downloading' → 'ready'
    //                                                 OR
    // 'unchecked' → 'cached' → 'loading' → 'ready'
    window.localAIPipeline = null;
    window.tjsModelState   = 'unchecked'; // shared with main script

    // ── Model Catalog (Decoder-Only Text-Generation Models) ──────────────
    const TJS_MODELS = [
        { id: 'Xenova/distilgpt2',                         name: 'DistilGPT-2',        size: '~160 MB',  params: '82M',   desc: 'Recommended for fast testing. Lightweight & ultra-fast.' },
        { id: 'Xenova/gpt2',                               name: 'GPT-2 Standard',     size: '~240 MB',  params: '124M',  desc: 'Classic OpenAI GPT-2 model running entirely in WASM.' },
        { id: 'Xenova/Qwen1.5-0.5B-Chat',                 name: 'Qwen 1.5 0.5B',      size: '~350 MB',  params: '0.5B',  desc: 'Lightweight chat model with great conversational quality.' },
        { id: 'Xenova/TinyLlama-1.1B-Chat-v1.0',          name: 'TinyLlama 1.1B',     size: '~650 MB',  params: '1.1B',  desc: 'Compact Llama variant. High quality conversational chat.' },
        { id: 'onnx-community/Qwen2.5-0.5B-Instruct',    name: 'Qwen 2.5 0.5B',      size: '~350 MB',  params: '0.5B',  desc: 'Multilingual instruct model with fast execution.' },
    ];

    // Which model is currently selected
    const defaultModelId = <?= json_encode($webgpuModel, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    window.tjsSelectedModelId = defaultModelId;
    window.tjsSelectedModel   = TJS_MODELS.find(m => m.id === defaultModelId) || TJS_MODELS[0];

    // ── Cache detection via Cache API ─────────────────────────────────────
    async function isModelCached(modelId) {
        try {
            const cache = await caches.open('transformers-cache');
            const keys  = await cache.keys();
            const id = modelId || window.tjsSelectedModelId;
            const encoded = id.replace('/', '%2F');
            const hits = keys.filter(k => k.url && (k.url.includes(id) || k.url.includes(encoded)));
            return hits.length >= 2;
        } catch (e) {
            return false;
        }
    }

    // Check cache status for all models (used in the model picker)
    async function checkAllModelsCacheStatus() {
        const statuses = {};
        for (const m of TJS_MODELS) {
            statuses[m.id] = await isModelCached(m.id);
        }
        return statuses;
    }

    // ── Show setup banner in chat area ────────────────────────────────────
    window.showTjsSetupBanner = function(state, progressData) {
        const container = document.getElementById('messagesContainer');
        let banner = container.querySelector('.tjs-setup-banner');

        // Fast in-place DOM update when downloading to avoid DOM tearing/flashing
        if (state === 'downloading' && banner && banner.getAttribute('data-state') === 'downloading') {
            const pct       = progressData?.percent ?? 0;
            const file      = progressData?.file ?? '';
            const loaded    = progressData?.loadedMB ?? '0';
            const total     = progressData?.totalMB ?? '?';
            const statusTxt = progressData?.statusText ?? null;

            const progressBar = banner.querySelector('.progress-bar');
            const pctLabel    = banner.querySelector('#tjsPctLabel');
            const fileLabel   = banner.querySelector('#tjsFileLabel');
            const subTitle    = banner.querySelector('#tjsSubTitle');

            if (progressBar) progressBar.style.width = pct + '%';
            if (pctLabel)    pctLabel.textContent = pct + '%';
            if (fileLabel)   fileLabel.textContent = statusTxt || (file ? `Downloading ${file}` : 'Preparing…');
            if (subTitle)    subTitle.textContent = statusTxt ? statusTxt : `This only happens once — ${loaded} MB / ${total} MB`;
            return;
        }

        if (banner) banner.remove();

        let html = '';
        const model = window.tjsSelectedModel;

        if (state === 'not_installed') {
            // Build model option cards
            let modelOptions = TJS_MODELS.map((m, i) => {
                const isSelected = m.id === window.tjsSelectedModelId;
                const cachedBadge = `<span class="tjs-cache-badge" data-model-id="${m.id}" style="font-size:0.65rem;padding:1px 6px;border-radius:4px;margin-left:auto;display:none;background:rgba(16,185,129,0.15);color:#10b981;border:1px solid rgba(16,185,129,0.3);">cached</span>`;
                return `
                <div class="tjs-model-option ${isSelected ? 'tjs-model-selected' : ''}" onclick="window.selectTjsModel('${m.id}')" style="cursor:pointer;padding:0.55rem 0.75rem;border-radius:8px;border:1px solid ${isSelected ? 'rgba(6,182,212,0.5)' : 'var(--ci-border)'};background:${isSelected ? 'rgba(6,182,212,0.08)' : 'transparent'};margin-bottom:0.35rem;transition:all 0.2s;">
                    <div class="d-flex align-items-center gap-2">
                        <span style="width:16px;height:16px;border-radius:50%;border:2px solid ${isSelected ? '#06b6d4' : '#475569'};display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            ${isSelected ? '<span style="width:8px;height:8px;border-radius:50%;background:#06b6d4;"></span>' : ''}
                        </span>
                        <div style="flex:1;min-width:0;">
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-semibold" style="font-size:0.82rem;">${m.name}</span>
                                <span style="font-size:0.68rem;color:#94a3b8;background:rgba(100,116,139,0.15);padding:1px 6px;border-radius:4px;">${m.params}</span>
                                <span style="font-size:0.68rem;color:#06b6d4;">${m.size}</span>
                                ${cachedBadge}
                            </div>
                            <div style="font-size:0.72rem;color:#64748b;margin-top:1px;">${m.desc}</div>
                        </div>
                    </div>
                </div>`;
            }).join('');

            html = `
            <div class="tjs-setup-banner" data-state="not_installed" style="max-width:580px;">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="tjs-icon"><i class="fa-solid fa-microchip"></i></div>
                    <div>
                        <h5 class="mb-0">Install AI Model</h5>
                        <div class="tjs-subtitle">Choose a model to run AI entirely in your browser — no server, no API key</div>
                    </div>
                </div>
                <div class="tjs-detail-card mb-3" style="padding:0.5rem 0.6rem;">
                    <div style="font-size:0.72rem;color:#94a3b8;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:0.35rem;font-weight:600;">Select a Model</div>
                    ${modelOptions}
                </div>
                <div class="tjs-detail-card mb-3">
                    <div class="tjs-detail-row"><span class="tjs-label">Selected</span><span class="tjs-value" id="tjsSelectedName">${model.name} (${model.params})</span></div>
                    <div class="tjs-detail-row"><span class="tjs-label">Download</span><span class="tjs-value" id="tjsSelectedSize">${model.size}</span></div>
                    <div class="tjs-detail-row"><span class="tjs-label">Runtime</span><span class="tjs-value">WebGPU / WASM (client-side)</span></div>
                    <div class="tjs-detail-row"><span class="tjs-label">Storage</span><span class="tjs-value">Browser Cache (persistent)</span></div>
                </div>
                <p class="text-muted mb-3" style="font-size:0.78rem;">The model downloads once and is cached in your browser. Future visits load instantly. No data leaves your device.</p>
                <div class="d-flex align-items-center gap-2">
                    <button class="btn-tjs-install" id="tjsInstallBtn" onclick="window.installTjsModel()">
                        <i class="fa-solid fa-download me-2"></i>Install <span id="tjsInstallBtnName">${model.name}</span> (<span id="tjsInstallBtnSize">${model.size}</span>)
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger rounded-3" onclick="window.deleteTjsModelCache()" title="Delete all browser-cached AI models">
                        <i class="fa-solid fa-trash-can me-1"></i>Clear Saved Models
                    </button>
                </div>
            </div>`;
        } else if (state === 'downloading') {
            const pct  = progressData?.percent ?? 0;
            const file = progressData?.file ?? '';
            const loaded = progressData?.loadedMB ?? '0';
            const total  = progressData?.totalMB ?? '?';
            html = `
            <div class="tjs-setup-banner" data-state="downloading">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="tjs-icon tjs-pulse"><i class="fa-solid fa-cloud-arrow-down"></i></div>
                    <div>
                        <h5 class="mb-0">Downloading ${window.tjsSelectedModel.name}…</h5>
                        <div class="tjs-subtitle" id="tjsSubTitle">This only happens once — ${loaded} MB / ${total} MB</div>
                    </div>
                </div>
                <div class="tjs-progress-wrap">
                    <div class="d-flex justify-content-between mb-1">
                        <small class="text-muted" id="tjsFileLabel">${file ? `Downloading ${file}` : 'Preparing…'}</small>
                        <small class="fw-bold" id="tjsPctLabel" style="color:#06b6d4;">${pct}%</small>
                    </div>
                    <div class="progress bg-dark border border-secondary" style="height:8px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated" style="width:${pct}%; background:linear-gradient(90deg,#06b6d4,#6366f1);"></div>
                    </div>
                    <div class="tjs-file-list" id="tjsFileList"></div>
                </div>
                <p class="text-muted mt-2 mb-0" style="font-size:0.72rem;"><i class="fa-solid fa-lock me-1"></i>All files stay in your browser cache. Nothing is sent to any server.</p>
            </div>`;

        } else if (state === 'loading') {
            html = `
            <div class="tjs-setup-banner" data-state="loading">
                <div class="d-flex align-items-center gap-3">
                    <div class="tjs-icon tjs-pulse"><i class="fa-solid fa-cog fa-spin"></i></div>
                    <div>
                        <h5 class="mb-0">Loading Cached Model…</h5>
                        <div class="tjs-subtitle">Initializing ${window.tjsSelectedModel.name} from browser cache</div>
                    </div>
                </div>
            </div>`;
        } else if (state === 'ready') {
            html = `
            <div class="tjs-setup-banner" data-state="ready">
                <div class="tjs-ready-badge">
                    <div class="tjs-check"><i class="fa-solid fa-check"></i></div>
                    <div>
                        <div class="fw-bold" style="font-size:0.9rem;">Model Ready — ${window.tjsSelectedModel.name}</div>
                        <div style="font-size:0.75rem; color:#94a3b8;">Running locally in your browser via WebGPU/WASM. Start chatting!</div>
                    </div>
                </div>
            </div>`;
            // Auto-hide after 4 seconds
            setTimeout(() => {
                const banner = container.querySelector('.tjs-setup-banner');
                if (banner) { banner.style.transition='opacity 0.5s'; banner.style.opacity='0'; setTimeout(()=>banner.remove(), 500); }
            }, 4000);
        } else if (state === 'error') {
            const msg = progressData?.message ?? 'Unknown error';
            html = `
            <div class="tjs-setup-banner" data-state="error" style="border-color:rgba(239,68,68,0.3);background:linear-gradient(135deg,rgba(239,68,68,0.06),rgba(99,102,241,0.06));">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="tjs-icon" style="background:linear-gradient(135deg,#ef4444,#f97316);"><i class="fa-solid fa-triangle-exclamation"></i></div>
                    <div>
                        <h5 class="mb-0">Installation Failed</h5>
                        <div class="tjs-subtitle">${msg}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn-tjs-install" onclick="window.installTjsModel()">
                        <i class="fa-solid fa-rotate-right me-2"></i>Retry Installation
                    </button>
                </div>
            </div>`;
        }

        if (html) {
            const wrapper = document.createElement('div');
            wrapper.innerHTML = html;
            container.appendChild(wrapper.firstElementChild);
            container.scrollTop = container.scrollHeight;

            // Populate cache badges asynchronously
            if (state === 'not_installed') {
                checkAllModelsCacheStatus().then(statuses => {
                    document.querySelectorAll('.tjs-cache-badge').forEach(badge => {
                        const mid = badge.getAttribute('data-model-id');
                        if (statuses[mid]) badge.style.display = 'inline';
                    });
                });
            }
        }
    };

    // ── Clear all downloaded models from browser cache ───────────────────
    window.deleteTjsModelCache = async function() {
        if (!confirm('Are you sure you want to delete all browser-cached AI models?')) return;
        try {
            if ('caches' in window) {
                await caches.delete('transformers-cache');
            }
            window.localAIPipeline = null;
            window.tjsModelState   = 'not_installed';
            window.showTjsSetupBanner('not_installed');
            alert('All downloaded models have been cleared from your browser storage.');
        } catch (e) {
            console.error('Failed to clear model cache:', e);
            alert('Error clearing model cache: ' + e.message);
        }
    };

    // ── Select a model from the picker ────────────────────────────────────
    window.selectTjsModel = async function(modelId) {
        const model = TJS_MODELS.find(m => m.id === modelId);
        if (!model) return;
        window.tjsSelectedModelId = modelId;
        window.tjsSelectedModel   = model;
        window.localAIPipeline    = null;

        const cached = await isModelCached(modelId);
        if (cached) {
            window.checkTjsModelAndShowBanner();
        } else {
            window.tjsModelState = 'not_installed';
            window.showTjsSetupBanner('not_installed');
        }
    };

    // ── Helper to load pipeline with exact cache matching & 25s timeout ──
    async function loadPipelineWithFallback(modelId, progressCb) {
        const opts = {
            progress_callback: progressCb
        };

        const timeoutPromise = new Promise((_, reject) => {
            setTimeout(() => reject(new Error('ONNX session initialization timed out after 25s. Please select a smaller model like DistilGPT-2 or TinyLlama.')), 25000);
        });

        const loadPromise = (async () => {
            try {
                // Try standard load (matches exact files cached during download)
                return await pipeline('text-generation', modelId, opts);
            } catch (err1) {
                console.warn('Standard pipeline load failed, trying quantized=true:', err1);
                try {
                    return await pipeline('text-generation', modelId, { ...opts, quantized: true });
                } catch (err2) {
                    return await pipeline('text-generation', modelId, { ...opts, quantized: false });
                }
            }
        })();

        return Promise.race([loadPromise, timeoutPromise]);
    }

    // ── Install model (triggered by button click) ────────────────────────
    window.installTjsModel = async function() {
        window.tjsModelState = 'downloading';
        window.showTjsSetupBanner('downloading', { percent: 0, file: 'Preparing…' });
        const downloadedFiles = [];

        try {
            window.localAIPipeline = await loadPipelineWithFallback(
                window.tjsSelectedModelId,
                (info) => {
                    if (info.status === 'progress' || info.status === 'downloading') {
                        const pct = info.total ? Math.round((info.loaded / info.total) * 100) : 0;
                        const loadedMB = (info.loaded / 1024 / 1024).toFixed(1);
                        const totalMB  = info.total ? (info.total / 1024 / 1024).toFixed(1) : '?';
                        window.showTjsSetupBanner('downloading', { percent: pct, file: info.file || '', loadedMB, totalMB });
                        if (info.file && !downloadedFiles.includes(info.file)) {
                            downloadedFiles.push(info.file);
                            const fileList = document.getElementById('tjsFileList');
                            if (fileList) fileList.innerHTML = downloadedFiles.map(f => `<div>✓ ${f}</div>`).join('');
                        }
                    } else if (info.status === 'done' || info.status === 'ready') {
                        window.showTjsSetupBanner('downloading', { 
                            percent: 100, 
                            file: 'Initializing ONNX WebGPU Session…',
                            statusText: '⚡ Compiling ONNX WebGPU pipeline in browser memory…' 
                        });
                    }
                }
            );
            window.tjsModelState = 'ready';
            window.showTjsSetupBanner('ready');
        } catch (e) {
            console.error('Transformers.js installation error:', e);
            window.tjsModelState = 'not_installed';
            window.showTjsSetupBanner('error', { message: e.message || 'Failed to initialize ONNX session in browser.' });
        }
    };

    // ── Check cache & show banner on provider switch ─────────────────────
    window.checkTjsModelAndShowBanner = async function() {
        if (window.localAIPipeline) {
            window.tjsModelState = 'ready';
            window.showTjsSetupBanner('ready');
            return;
        }

        const cached = await isModelCached(window.tjsSelectedModelId);
        if (cached) {
            window.tjsModelState = 'loading';
            window.showTjsSetupBanner('loading');
            try {
                window.localAIPipeline = await loadPipelineWithFallback(
                    window.tjsSelectedModelId,
                    (info) => {
                        if (info.status === 'ready') {
                            window.tjsModelState = 'ready';
                            window.showTjsSetupBanner('ready');
                        }
                    }
                );
                window.tjsModelState = 'ready';
                window.showTjsSetupBanner('ready');
            } catch (e) {
                console.error('Transformers.js cache-load error:', e);
                window.tjsModelState = 'not_installed';
                window.showTjsSetupBanner('not_installed');
            }
        } else {
            window.tjsModelState = 'not_installed';
            window.showTjsSetupBanner('not_installed');
        }
    };

    // Keep backward compat for old call sites
    window.initializeLocalAI = window.checkTjsModelAndShowBanner;
</script>
<?php endif; ?>

<script>
    const rawSiteUrl = '<?= site_url() ?>';
    const baseUrl    = rawSiteUrl.endsWith('/') ? rawSiteUrl : rawSiteUrl + '/';
    const csrfFetch = window.chatIgniterFetch;
    let authModal;
    let currentConversationId = null;
    let isSending = false;

    let webSearchMode = localStorage.getItem('chatigniter_web_search') || 'auto'; // 'auto', 'on', 'off'

    document.addEventListener('DOMContentLoaded', () => {
        authModal = new bootstrap.Modal(document.getElementById('authModal'));
        if (<?= $mustChangePassword ? 'true' : 'false' ?>) {
            new bootstrap.Modal(document.getElementById('changePasswordModal')).show();
        }
        updateWebSearchUI();
        
        // Restore last selected provider from localStorage
        const providerSelect = document.getElementById('providerSelect');
        if (providerSelect) {
            const savedProvider = localStorage.getItem('chatigniter_last_provider');
            if (savedProvider && Array.from(providerSelect.options).some(option => option.value === savedProvider)) {
                providerSelect.value = savedProvider;
            }

            if (providerSelect.value === 'local_js' && typeof checkTjsModelAndShowBanner === 'function') {
                checkTjsModelAndShowBanner();
            }

            providerSelect.addEventListener('change', (e) => {
                const selectedProvider = e.target.value;
                localStorage.setItem('chatigniter_last_provider', selectedProvider);
                startNewChat();
                // When switching TO local_js: check cache and show install/ready banner
                if (selectedProvider === 'local_js' && typeof checkTjsModelAndShowBanner === 'function') {
                    // Small delay so startNewChat() clears the container first
                    setTimeout(() => checkTjsModelAndShowBanner(), 100);
                }
            });
        }

        loadChatHistory();
    });

    function toggleWebSearch() {
        if (webSearchMode === 'auto') webSearchMode = 'on';
        else if (webSearchMode === 'on') webSearchMode = 'off';
        else webSearchMode = 'auto';

        localStorage.setItem('chatigniter_web_search', webSearchMode);
        updateWebSearchUI();
    }

    function updateWebSearchUI() {
        const btn = document.getElementById('webSearchToggleBtn');
        const txt = document.getElementById('webSearchStatusText');
        if (!btn || !txt) return;

        btn.classList.remove('btn-outline-secondary', 'btn-outline-info', 'btn-outline-success');
        if (webSearchMode === 'on') {
            btn.classList.add('btn-outline-success');
            txt.textContent = 'ON';
        } else if (webSearchMode === 'off') {
            btn.classList.add('btn-outline-secondary');
            txt.textContent = 'OFF';
        } else {
            btn.classList.add('btn-outline-info');
            txt.textContent = 'AUTO';
        }
    }

    function shouldSearchWeb(prompt) {
        if (webSearchMode === 'on') return true;
        if (webSearchMode === 'off') return false;

        // Auto mode: check keywords for real-time / factual / current information
        const keywords = /\b(news|latest|today|current|who is|what is|when did|weather|price|score|winner|status|2025|2026|update|release|event|fact|definition)\b/i;
        return keywords.test(prompt);
    }

    async function fetchWebSearchResult(query) {
        try {
            const res = await csrfFetch(`${baseUrl}chat/search`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ query: query })
            });
            const data = await res.json();
            if (data.status === 'success' && data.result && !data.result.includes('No results found')) {
                return data.result;
            }
        } catch (e) {
            console.error('Web search error:', e);
        }
        return null;
    }

    function startNewChat() {
        currentConversationId = null;
        const container = document.getElementById('messagesContainer');
        container.innerHTML = `
            <div class="welcome-banner text-center py-5 my-auto">
                <div class="avatar bot-avatar mx-auto mb-3" style="width: 54px; height: 54px; font-size: 1.4rem;">
                    <i class="fa-solid fa-fire-flame-curved"></i>
                </div>
                <h4 class="fw-bold mb-2">Welcome to ChatIgniter! 🔥</h4>
                <p class="text-muted small max-width-md mx-auto">Your lightweight, open-source AI platform. Ask anything, generate code, or explore local LLMs!</p>
            </div>
        `;
        document.querySelectorAll('.history-item').forEach(el => el.classList.remove('active'));
    }

    function handleKeyDown(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            submitPrompt();
        }
    }

    async function submitPrompt() {
        const input = document.getElementById('chatInput');
        const prompt = input.value.trim();
        const provider = document.getElementById('providerSelect').value;

        if (!prompt || isSending) return;
        isSending = true;
        document.getElementById('sendBtn').disabled = true;

        // Clean initial welcome banner on first prompt
        const container = document.getElementById('messagesContainer');
        if (container.querySelector('.welcome-banner')) {
            container.innerHTML = '';
        }

        // Render User Message
        appendMessage('user', prompt);
        input.value = '';

        // Render Typing Indicator
        const typingId = appendTypingIndicator();

        // ── Web Search RAG Check ──────────────────────────────────────
        let searchContext = null;
        if (shouldSearchWeb(prompt)) {
            const typingEl = document.getElementById(typingId);
            if (typingEl) {
                const contentDiv = typingEl.querySelector('.message-content');
                if (contentDiv) {
                    contentDiv.innerHTML = `<small class="text-info"><i class="fa-solid fa-globe fa-spin me-1"></i> Searching the web for real-time context…</small>`;
                }
            }
            searchContext = await fetchWebSearchResult(prompt);
            // Restore typing dots indicator
            if (typingEl) {
                const contentDiv = typingEl.querySelector('.message-content');
                if (contentDiv) {
                    contentDiv.innerHTML = `
                        <div class="typing-indicator">
                            <div class="typing-dot"></div>
                            <div class="typing-dot"></div>
                            <div class="typing-dot"></div>
                        </div>`;
                }
            }
        }

        try {
            if (provider === 'local_js') {
                // ── Guard: model must be installed & ready ────────────
                if (!window.localAIPipeline) {
                    input.value = prompt;
                    removeTypingIndicator(typingId);
                    if (window.tjsModelState === 'downloading') {
                        appendMessage('bot', '⏳ **Model is still downloading.** Please wait for the installation to complete, then try again.');
                    } else if (window.tjsModelState === 'loading') {
                        appendMessage('bot', '⏳ **Model is loading from cache.** Please wait a moment, then try again.');
                    } else {
                        appendMessage('bot', '🖥️ **Transformers.js model is not installed yet.**\n\nPlease click the **"Install Model"** button above to download the AI model to your browser. It only needs to download once — after that it runs entirely on your device!');
                        if (typeof showTjsSetupBanner === 'function') showTjsSetupBanner('not_installed');
                    }
                    return;
                }

                // Format system prompt with search context if available
                let systemContent = 'You are ChatIgniter AI, a helpful and lightweight assistant.';
                if (searchContext) {
                    systemContent += `\n\nUse the following real-time web search information to answer accurately:\n${searchContext}`;
                }

                const messages = [
                    { role: 'system', content: systemContent },
                    { role: 'user', content: prompt }
                ];

                let formattedPrompt = prompt;
                if (searchContext) {
                    formattedPrompt = `[Search Data]\n${searchContext}\n\n[Question]\n${prompt}\n\n[Answer]\n`;
                }

                // Generate locally via WebGPU/WASM with repetition penalty & sampling
                const genOptions = {
                    max_new_tokens: 128,
                    temperature: 0.7,
                    repetition_penalty: 1.25,
                    do_sample: true,
                    top_k: 40
                };

                let output;
                try {
                    output = await window.localAIPipeline(messages, genOptions);
                } catch (pipeErr) {
                    // Fallback for base completion models (like DistilGPT-2 / GPT-2)
                    output = await window.localAIPipeline(formattedPrompt, genOptions);
                }
                
                removeTypingIndicator(typingId);
                const rawOutput = output[0]?.generated_text;
                let responseText = '';

                if (Array.isArray(rawOutput)) {
                    // Extract assistant reply from message array
                    const botMsg = rawOutput.filter(m => m.role === 'assistant').pop();
                    if (botMsg && botMsg.content) {
                        responseText = botMsg.content.trim();
                    } else {
                        const lastContent = rawOutput.at(-1)?.content || '';
                        responseText = (lastContent !== prompt) ? lastContent.trim() : '';
                    }
                } else if (typeof rawOutput === 'string') {
                    responseText = rawOutput.trim();
                    // Strip out input prompt or formatted prompt prefix if present
                    if (formattedPrompt && responseText.startsWith(formattedPrompt)) {
                        responseText = responseText.slice(formattedPrompt.length).trim();
                    } else if (prompt && responseText.startsWith(prompt)) {
                        responseText = responseText.slice(prompt.length).trim();
                    }
                }

                // Post-process to eliminate any degenerative token loops
                responseText = deduplicateRepetitiveText(responseText);

                if (!responseText) {
                    throw new Error('The browser model returned no response. Try another prompt or model.');
                }
                
                // If searchContext was used, add citation footer badge
                if (searchContext) {
                    responseText += `\n\n---\n<small class="text-muted"><i class="fa-solid fa-globe me-1 text-info"></i> Enhanced with real-time web search data</small>`;
                }
                
                appendMessage('bot', responseText);

                // Async Sync to Database
                const res = await csrfFetch(`${baseUrl}chat/save-turn`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        prompt: prompt, 
                        response: responseText, 
                        provider: 'local_js',
                        conversation_id: currentConversationId 
                    })
                });
                const data = await res.json();
                
                if (data.status === 'auth_required') {
                    input.value = prompt;
                    authModal.show();
                } else if (data.status === 'success') {
                    if (data.data && data.data.conversation_id) {
                        currentConversationId = data.data.conversation_id;
                    }
                    loadChatHistory();
                } else {
                    input.value = prompt;
                    appendMessage('bot', `Response was not saved: ${data.message}`);
                }
            } else {
                // Standard backend API execution
                const res = await csrfFetch(`${baseUrl}chat/send`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        prompt: prompt,
                        provider: provider,
                        conversation_id: currentConversationId
                    })
                });

                const data = await res.json();
                removeTypingIndicator(typingId);

                if (data.status === 'auth_required') {
                    input.value = prompt;
                    authModal.show();
                } else if (data.status === 'password_change_required') {
                    input.value = prompt;
                    new bootstrap.Modal(document.getElementById('changePasswordModal')).show();
                } else if (data.status === 'success') {
                    if (data.data && data.data.conversation_id) {
                        currentConversationId = data.data.conversation_id;
                    }
                    appendMessage('bot', data.data.response);
                    loadChatHistory();
                } else {
                    input.value = prompt;
                    appendMessage('bot', `Error: ${data.message}`);
                }
            }
        } catch (err) {
            removeTypingIndicator(typingId);
            input.value = prompt;
            appendMessage('bot', `Connection error: ${err.message}`);
        } finally {
            isSending = false;
            document.getElementById('sendBtn').disabled = false;
        }
    }

    function renderMath(element) {
        if (window.renderMathInElement) {
            window.renderMathInElement(element, {
                delimiters: [
                    {left: '$$', right: '$$', display: true},
                    {left: '$', right: '$', display: false},
                    {left: '\\(', right: '\\)', display: false},
                    {left: '\\[', right: '\\]', display: true},
                    {left: '[', right: ']', display: true}
                ],
                throwOnError: false
            });
        }
    }

    function appendMessage(role, text) {
        const container = document.getElementById('messagesContainer');
        const row = document.createElement('div');
        row.className = `message-row ${role}`;

        const isUser = role === 'user';
        const iconClass = isUser ? 'fa-user' : 'fa-robot';
        const parsedText = isUser ? escapeHtml(text) : DOMPurify.sanitize(marked.parse(text), { USE_PROFILES: { html: true } });

        row.innerHTML = `
            <div class="avatar ${isUser ? 'user-avatar' : 'bot-avatar'}">
                <i class="fa-solid ${iconClass}"></i>
            </div>
            <div class="message-content">
                <div>${parsedText}</div>
                ${!isUser ? `
                    <div class="message-actions">
                        <button onclick="copyToClipboard(this)"><i class="fa-regular fa-copy me-1"></i>Copy</button>
                    </div>
                ` : ''}
            </div>
        `;

        container.appendChild(row);
        container.scrollTop = container.scrollHeight;

        // Apply syntax highlighting & math formulas rendering
        if (!isUser) {
            row.querySelectorAll('pre code').forEach((el) => {
                hljs.highlightElement(el);
            });
            renderMath(row.querySelector('.message-content'));
        }
    }

    function appendTypingIndicator() {
        const container = document.getElementById('messagesContainer');
        const id = 'typing_' + Date.now();
        const row = document.createElement('div');
        row.className = 'message-row bot';
        row.id = id;

        row.innerHTML = `
            <div class="avatar bot-avatar"><i class="fa-solid fa-robot"></i></div>
            <div class="message-content">
                <div class="typing-indicator">
                    <div class="typing-dot"></div>
                    <div class="typing-dot"></div>
                    <div class="typing-dot"></div>
                </div>
            </div>
        `;

        container.appendChild(row);
        container.scrollTop = container.scrollHeight;
        return id;
    }

    function removeTypingIndicator(id) {
        const el = document.getElementById(id);
        if (el) el.remove();
    }

    async function loadChatHistory() {
        try {
            const res = await fetch(baseUrl + 'chat/history');
            const data = await res.json();

            if (data.status === 'success' && data.conversations.length > 0) {
                const list = document.getElementById('historyList');
                list.innerHTML = `<small class="text-uppercase text-muted fw-bold px-2 mb-2 d-block" style="font-size: 0.68rem; letter-spacing: 0.5px;">Recent Conversations</small>`;

                data.conversations.slice(0, 15).forEach(item => {
                    const div = document.createElement('div');
                    const isActive = currentConversationId === item.conversation_id;
                    div.className = `history-item ${isActive ? 'active' : ''}`;
                    div.title = item.title;
                    div.innerHTML = `<i class="fa-regular fa-message text-muted me-1"></i> <span class="text-truncate">${escapeHtml(item.title)}</span>`;
                    div.onclick = () => loadConversationThread(item.conversation_id, div);
                    list.appendChild(div);
                });
            }
        } catch (e) {
            console.error(e);
        }
    }

    async function loadConversationThread(convId, elementNode) {
        currentConversationId = convId;

        // Highlight active sidebar item
        document.querySelectorAll('.history-item').forEach(el => el.classList.remove('active'));
        if (elementNode) {
            elementNode.classList.add('active');
        }

        const container = document.getElementById('messagesContainer');
        container.innerHTML = '';

        try {
            const res = await fetch(`${baseUrl}chat/thread/${encodeURIComponent(convId)}`);
            const data = await res.json();

            if (data.status === 'success' && data.messages.length > 0) {
                data.messages.forEach(msg => {
                    appendMessage('user', msg.prompt);
                    appendMessage('bot', msg.response);
                    if (msg.provider) {
                        const providerSelect = document.getElementById('providerSelect');
                        if (providerSelect && Array.from(providerSelect.options).some(option => option.value === msg.provider)) {
                            providerSelect.value = msg.provider;
                        }
                    }
                });
            }
        } catch (e) {
            console.error(e);
        }
    }

    async function handleAuthSubmit(event, action) {
        event.preventDefault();
        const form = event.target;
        const formData = new FormData(form);
        const alert = document.getElementById('authErrorAlert');
        alert.classList.add('d-none');

        try {
            const res = await csrfFetch(baseUrl + `auth/${action}`, {
                method: 'POST',
                body: new URLSearchParams(formData)
            });
            const data = await res.json();

            if (data.status === 'success') {
                authModal.hide();
                if (data.must_change_password) {
                    const pwdModal = new bootstrap.Modal(document.getElementById('changePasswordModal'));
                    pwdModal.show();
                } else {
                    window.location.reload();
                }
            } else {
                alert.textContent = data.message;
                alert.classList.remove('d-none');
            }
        } catch (err) {
            alert.textContent = 'An error occurred during authentication.';
            alert.classList.remove('d-none');
        }
    }

    async function handleChangePasswordSubmit(event) {
        event.preventDefault();
        const form = event.target;
        const formData = new FormData(form);
        const alert = document.getElementById('changePasswordErrorAlert');
        alert.classList.add('d-none');

        try {
            const res = await csrfFetch(baseUrl + 'auth/change-password', {
                method: 'POST',
                body: new URLSearchParams(formData)
            });
            const data = await res.json();

            if (data.status === 'success') {
                window.location.reload();
            } else {
                alert.textContent = data.message;
                alert.classList.remove('d-none');
            }
        } catch (e) {
            alert.textContent = 'Failed to update password.';
            alert.classList.remove('d-none');
        }
    }

    function copyToClipboard(btn) {
        const content = btn.closest('.message-content').querySelector('div').innerText;
        navigator.clipboard.writeText(content).then(() => {
            btn.innerHTML = '<i class="fa-solid fa-check me-1"></i>Copied!';
            setTimeout(() => {
                btn.innerHTML = '<i class="fa-regular fa-copy me-1"></i>Copy';
            }, 2000);
        });
    }

    function deduplicateRepetitiveText(text) {
        if (!text || typeof text !== 'string') return text;
        
        // Detect and trim repetitive phrase loops (e.g., "What is php? Answer: What is php? Answer:")
        const loopMatch = text.match(/(.{8,60}?)\1{2,}/s);
        if (loopMatch) {
            const repeatedPhrase = loopMatch[1];
            const firstIdx = text.indexOf(repeatedPhrase);
            return text.slice(0, firstIdx + repeatedPhrase.length).trim();
        }
        
        // Detect line-by-line repetitive loops
        const lines = text.split('\n');
        const uniqueLines = [];
        for (const line of lines) {
            if (uniqueLines.length > 0 && uniqueLines[uniqueLines.length - 1].trim() === line.trim()) {
                continue; // Skip consecutive duplicate lines
            }
            uniqueLines.push(line);
        }
        
        return uniqueLines.join('\n').trim();
    }

    function escapeHtml(text) {
        return text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }
</script>

</body>
</html>
