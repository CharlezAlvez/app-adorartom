<?php
// index.php - Plenitude Louvor (MySQL Repertório + Import PDF + Transposição DOM via <b class="chord">)
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Plenitude Louvor — Detector de Tom & Cifras</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-base: #060606; --bg-surface: #111111; --bg-elevated: #181818;
            --border: rgba(212, 175, 122, 0.14); --border-strong: rgba(212, 175, 122, 0.30);
            --gold-light: #f3dfb9; --gold: #d4af7a; --gold-dark: #9c7946;
            --gold-gradient: linear-gradient(135deg, #f3dfb9 0%, #d4af7a 52%, #a6824e 100%);
            --gold-soft: rgba(212, 175, 122, 0.12); --gold-glow: rgba(212, 175, 122, 0.28);
            --text-main: #ffffff; --text-muted: #a1a1aa; --text-dim: #71717a;
            --radius-lg: 22px; --radius-md: 14px; --radius-sm: 10px;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; -webkit-tap-highlight-color: transparent; }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--bg-base);
            background-image: radial-gradient(circle at 50% -10%, var(--gold-soft) 0%, transparent 50%);
            background-attachment: fixed; color: var(--text-main);
            min-height: 100vh; display: flex; justify-content: center;
        }
        .app-shell {
            width: 100%; max-width: 500px; min-height: 100vh; display: flex; flex-direction: column;
            position: relative; border-left: 1px solid rgba(255,255,255,0.04);
            border-right: 1px solid rgba(255,255,255,0.04); background: rgba(6,6,6,0.72); overflow-x: hidden;
        }
        .drawer-backdrop { position: fixed; inset: 0; background: rgba(0,0,0,0.68); backdrop-filter: blur(4px); z-index: 140; opacity: 0; pointer-events: none; transition: opacity 0.25s ease; }
        .drawer-backdrop.open { opacity: 1; pointer-events: auto; }
        .side-drawer {
            position: fixed; top: 0; left: 0; bottom: 0; width: 82%; max-width: 310px;
            background: #0b0b0b; border-right: 1px solid var(--border-strong); z-index: 150;
            transform: translateX(-105%); transition: transform 0.28s cubic-bezier(0.16, 1, 0.3, 1);
            display: flex; flex-direction: column; box-shadow: 20px 0 50px rgba(0,0,0,0.75);
        }
        .side-drawer.open { transform: translateX(0); }
        .drawer-header { padding: 20px 18px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; }
        .drawer-nav { padding: 14px 12px; display: flex; flex-direction: column; gap: 6px; flex: 1; overflow-y: auto; }
        .drawer-item {
            width: 100%; background: transparent; border: 1px solid transparent; color: var(--text-muted);
            padding: 13px 14px; border-radius: var(--radius-md); display: flex; align-items: center;
            justify-content: space-between; font-size: 0.9rem; font-weight: 600; cursor: pointer; font-family: inherit;
        }
        .drawer-item-left { display: flex; align-items: center; gap: 12px; }
        .drawer-item svg { width: 19px; height: 19px; color: var(--gold); }
        .drawer-item:hover { background: var(--bg-surface); color: var(--text-main); }
        .drawer-item.active { background: var(--gold-soft); border-color: var(--border-strong); color: var(--gold-light); }
        .drawer-count { font-size: 0.72rem; background: var(--bg-elevated); color: var(--gold-light); padding: 2px 8px; border-radius: 999px; border: 1px solid var(--border); }
        .drawer-footer { padding: 14px 18px; border-top: 1px solid var(--border); font-size: 0.72rem; color: var(--text-dim); text-align: center; }

        #screen-welcome {
            position: fixed; inset: 0;
            background: radial-gradient(circle at 50% 28%, var(--gold-soft) 0%, rgba(10,10,10,0.96) 58%), #060606;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            text-align: center; padding: 32px 24px; z-index: 200; transition: opacity 0.4s, transform 0.4s;
        }
        #screen-welcome.hidden { opacity: 0; pointer-events: none; transform: scale(1.03); }
        .welcome-emblem {
            width: 112px; height: 112px; border-radius: 50%; background: radial-gradient(circle, #141414 0%, #070707 100%);
            border: 1px solid var(--border-strong); display: flex; align-items: center; justify-content: center;
            margin-bottom: 26px; box-shadow: 0 0 45px var(--gold-soft); overflow: hidden;
        }
        .welcome-emblem svg { width: 74px; height: 74px; }
        .welcome-emblem img { width: 100%; height: 100%; object-fit: cover; }
        #screen-welcome h1 { font-size: 2.15rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; }
        .welcome-tag { color: var(--gold); font-size: 0.74rem; font-weight: 700; letter-spacing: 0.22em; text-transform: uppercase; margin: 8px 0 20px; }
        #screen-welcome p { color: var(--text-muted); font-size: 0.94rem; line-height: 1.6; max-width: 310px; margin-bottom: 42px; }
        .btn-enter {
            width: 100%; max-width: 310px; background: var(--gold-gradient); color: #090909; border: none;
            padding: 16px 24px; border-radius: 14px; font-size: 0.98rem; font-weight: 700; cursor: pointer; font-family: inherit;
        }
        .welcome-footer { position: absolute; bottom: 26px; font-size: 0.72rem; letter-spacing: 0.08em; text-transform: uppercase; color: var(--text-dim); }

        .view { display: none; flex-direction: column; flex: 1; }
        .view.active { display: flex; animation: fadeIn 0.22s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: translateY(0); } }

        .topbar {
            padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; gap: 10px;
            border-bottom: 1px solid var(--border); background: rgba(8,8,8,0.88); backdrop-filter: blur(14px);
            position: sticky; top: 0; z-index: 20;
        }
        .topbar-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .brand-inline { display: flex; align-items: center; gap: 10px; }
        .brand-mini { width: 34px; height: 34px; border-radius: 50%; background: #0d0d0d; border: 1px solid var(--border-strong); display: flex; align-items: center; justify-content: center; overflow: hidden; flex-shrink: 0; }
        .brand-mini svg { width: 22px; height: 22px; }
        .brand-mini img { width: 100%; height: 100%; object-fit: cover; }
        .brand-text h2 { font-size: 0.96rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; line-height: 1.1; }
        .brand-text span { font-size: 0.62rem; letter-spacing: 0.16em; text-transform: uppercase; color: var(--gold); font-weight: 600; display: block; }

        .status-pill { display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border-radius: 999px; font-size: 0.68rem; font-weight: 700; background: var(--gold-soft); color: var(--gold-light); border: 1px solid var(--border-strong); }
        .status-pill.live { background: rgba(220,38,38,0.16); color: #fca5a5; border-color: rgba(220,38,38,0.42); }
        .status-dot { width: 6px; height: 6px; border-radius: 50%; background: currentColor; }

        .content { padding: 20px; flex: 1; display: flex; flex-direction: column; gap: 16px; }
        .studio-card { background: var(--bg-surface); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 20px; box-shadow: 0 12px 32px rgba(0,0,0,0.45); }
        .tuner-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; }
        .label-xs { font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.14em; color: var(--text-dim); }
        .freq-tag { font-family: 'JetBrains Mono', monospace; font-size: 0.74rem; color: var(--gold); background: rgba(212,175,122,0.07); padding: 3px 9px; border-radius: 6px; border: 1px solid var(--border); }

        .tuner-center { display: flex; flex-direction: column; align-items: center; padding: 6px 0 18px; }
        .key-ring { width: 138px; height: 138px; border-radius: 50%; display: flex; flex-direction: column; align-items: center; justify-content: center; background: radial-gradient(circle, var(--gold-soft) 0%, #090909 72%); border: 1.5px solid var(--border-strong); margin-bottom: 10px; }
        .key-value { font-size: 3.9rem; font-weight: 800; line-height: 1; background: var(--gold-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .key-scale { font-size: 0.74rem; color: var(--text-muted); margin-top: 5px; font-weight: 500; }

        .waveform-wrap { background: #080808; border: 1px solid rgba(255,255,255,0.06); border-radius: var(--radius-md); padding: 10px 12px; }
        .lyrics-line { font-size: 0.82rem; color: var(--text-muted); margin-bottom: 8px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .lyrics-line strong { color: var(--gold-light); font-weight: 600; }
        #waveform { width: 100%; height: 40px; display: block; }

        .mic-section { display: flex; flex-direction: column; align-items: center; padding: 4px 0; gap: 10px; }
        .mic-btn { width: 78px; height: 78px; border-radius: 50%; border: 1px solid rgba(243,223,185,0.45); background: var(--gold-gradient); color: #080808; cursor: pointer; display: flex; align-items: center; justify-content: center; box-shadow: 0 12px 30px -4px var(--gold-glow); }
        .mic-btn svg { width: 30px; height: 30px; }
        .mic-btn.listening { background: linear-gradient(145deg, #ef4444 0%, #b91c1c 100%); color: #fff; animation: pulseMic 1.6s infinite; }
        @keyframes pulseMic { 0% { box-shadow: 0 0 0 0 rgba(239,68,68,0.55); } 70% { box-shadow: 0 0 0 22px rgba(239,68,68,0); } 100% { box-shadow: 0 0 0 0 rgba(239,68,68,0); } }
        .mic-hint { font-size: 0.78rem; color: var(--text-muted); text-align: center; }

        .auto-toggle { display: inline-flex; align-items: center; gap: 8px; background: var(--bg-surface); border: 1px solid var(--border); padding: 6px 12px; border-radius: 999px; font-size: 0.72rem; color: var(--text-muted); cursor: pointer; }
        .auto-toggle input { accent-color: var(--gold); cursor: pointer; }

        .search-box { display: flex; align-items: center; background: var(--bg-surface); border: 1px solid var(--border-strong); border-radius: var(--radius-md); padding: 6px 6px 6px 14px; }
        .search-box:focus-within { border-color: var(--gold); box-shadow: 0 0 0 3px var(--gold-soft); }
        .search-box svg { width: 18px; height: 18px; color: var(--gold); opacity: 0.75; flex-shrink: 0; }
        .search-box input { flex: 1; background: transparent; border: none; color: var(--text-main); font-size: 0.9rem; padding: 8px 10px; outline: none; font-family: inherit; }
        .search-box input::placeholder { color: var(--text-dim); }
        .btn-search { background: var(--gold-gradient); color: #090909; border: none; padding: 10px 16px; border-radius: var(--radius-sm); font-size: 0.82rem; font-weight: 700; cursor: pointer; }

        #lista-resultados, .saved-list { display: flex; flex-direction: column; gap: 10px; padding-bottom: 24px; }
        .result-card { background: var(--bg-surface); border: 1px solid var(--border); border-radius: var(--radius-md); padding: 14px 16px; display: flex; align-items: center; justify-content: space-between; gap: 10px; }
        .result-info { min-width: 0; flex: 1; }
        .result-title { font-size: 0.94rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .result-sub { font-size: 0.76rem; color: var(--text-muted); margin-top: 2px; }
        .result-actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
        .btn-open-cifra { background: var(--gold-soft); color: var(--gold-light); border: 1px solid var(--border-strong); padding: 9px 14px; border-radius: var(--radius-sm); font-size: 0.78rem; font-weight: 700; cursor: pointer; white-space: nowrap; }
        .btn-del-small { background: rgba(220,38,38,0.12); color: #fca5a5; border: 1px solid rgba(220,38,38,0.3); padding: 9px 10px; border-radius: var(--radius-sm); font-size: 0.76rem; cursor: pointer; }
        .empty-state { text-align: center; padding: 22px; color: var(--text-muted); font-size: 0.84rem; background: var(--bg-surface); border: 1px dashed var(--border-strong); border-radius: var(--radius-md); }

        .btn-icon { width: 36px; height: 36px; border-radius: 10px; background: var(--bg-elevated); border: 1px solid var(--border); color: var(--gold-light); display: flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0; }
        .btn-icon svg { width: 18px; height: 18px; }
        .btn-icon.fav-active { background: var(--gold-soft); border-color: var(--gold); color: var(--gold); }

        .cifra-meta { min-width: 0; }
        .cifra-meta h3 { font-size: 0.96rem; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .cifra-meta small { font-size: 0.74rem; color: var(--text-muted); }

        .transpose-wrapper { position: relative; }
        .transpose-panel { display: flex; align-items: center; justify-content: space-between; background: var(--bg-surface); border: 1px solid var(--border); padding: 8px 10px; border-radius: var(--radius-md); }
        .btn-step { background: var(--bg-elevated); color: var(--text-main); border: 1px solid var(--border); padding: 8px 14px; border-radius: var(--radius-sm); font-size: 0.8rem; font-weight: 600; cursor: pointer; }
        .key-badge-lg { display: inline-flex; align-items: center; gap: 6px; background: var(--gold-soft); color: var(--gold-light); border: 1px solid var(--border-strong); padding: 7px 16px; border-radius: 999px; font-size: 0.88rem; font-weight: 700; cursor: pointer; font-family: inherit; }
        .key-badge-lg .chevron { font-size: 0.7rem; opacity: 0.85; transition: transform 0.2s; }
        .key-badge-lg.open .chevron { transform: rotate(180deg); }

        .tone-picker { display: none; margin-top: 10px; background: var(--bg-surface); border: 1px solid var(--border-strong); border-radius: var(--radius-md); padding: 14px; box-shadow: 0 16px 36px rgba(0,0,0,0.65); }
        .tone-picker.open { display: block; }
        .tone-picker-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; font-size: 0.74rem; color: var(--text-muted); }
        .btn-reset-tone { background: none; border: none; color: var(--gold); font-size: 0.74rem; font-weight: 600; cursor: pointer; font-family: inherit; }
        .tone-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
        .tone-option { background: var(--bg-elevated); color: var(--text-main); border: 1px solid var(--border); border-radius: 10px; padding: 10px 6px; font-size: 0.88rem; font-weight: 700; cursor: pointer; font-family: 'JetBrains Mono', monospace; position: relative; }
        .tone-option.active { background: var(--gold-gradient); color: #090909; border-color: transparent; }
        .tone-option.is-original::after { content: '•'; position: absolute; top: 2px; right: 6px; font-size: 0.8rem; color: var(--gold); }
        .tone-option.active.is-original::after { color: #090909; }

        .cifra-sheet {
            background: var(--bg-surface); border: 1px solid var(--border); border-radius: var(--radius-lg);
            padding: 20px 16px; font-family: 'JetBrains Mono', monospace; font-size: 0.88rem; line-height: 1.82;
            white-space: pre-wrap; overflow-x: auto; color: #e4e4e7; margin-bottom: 84px;
        }
        .cifra-sheet b.chord, .cifra-sheet .acorde { color: var(--gold); font-weight: 700; }

        .bottom-dock {
            position: fixed; bottom: 0; left: 50%; transform: translateX(-50%); width: 100%; max-width: 500px;
            background: rgba(8,8,8,0.94); backdrop-filter: blur(16px); border-top: 1px solid var(--border);
            display: grid; grid-template-columns: repeat(4, 1fr); padding: 10px 8px 14px; z-index: 30;
        }
        .dock-btn { background: none; border: none; color: var(--text-muted); display: flex; flex-direction: column; align-items: center; gap: 5px; font-size: 0.68rem; font-weight: 600; cursor: pointer; font-family: inherit; }
        .dock-btn svg { width: 19px; height: 19px; }
        .dock-btn.active { color: var(--gold); }

        .theme-field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 12px; }
        .theme-field label { font-size: 0.76rem; color: var(--text-muted); font-weight: 600; }
        .theme-input, .theme-textarea, .theme-select {
            background: #080808; border: 1px solid var(--border-strong); color: var(--text-main);
            border-radius: var(--radius-sm); padding: 11px 12px; font-size: 0.86rem; outline: none; font-family: inherit; width: 100%;
        }
        .theme-textarea { font-family: 'JetBrains Mono', monospace; min-height: 170px; resize: vertical; line-height: 1.5; }
        .form-row-2 { display: grid; grid-template-columns: 1fr 110px; gap: 10px; }
        .color-row { display: flex; align-items: center; gap: 12px; }
        .color-row input[type="color"] { width: 46px; height: 42px; border: none; background: none; cursor: pointer; }
        .btn-primary-full { width: 100%; background: var(--gold-gradient); color: #090909; border: none; padding: 13px; border-radius: var(--radius-sm); font-size: 0.88rem; font-weight: 700; cursor: pointer; font-family: inherit; }
        .btn-outline-full { width: 100%; background: transparent; color: var(--text-muted); border: 1px solid var(--border-strong); padding: 11px; border-radius: var(--radius-sm); font-size: 0.82rem; font-weight: 600; cursor: pointer; font-family: inherit; margin-top: 8px; }
        .btn-clear-list { background: none; border: none; color: #fca5a5; font-size: 0.76rem; font-weight: 600; cursor: pointer; }
        .btn-top-action { background: var(--gold-gradient); color: #090909; border: none; padding: 8px 12px; border-radius: 9px; font-size: 0.76rem; font-weight: 700; cursor: pointer; }
    </style>
</head>
<body>
<div class="drawer-backdrop" id="drawer-backdrop" onclick="fecharMenu()"></div>
<aside class="side-drawer" id="side-drawer">
    <div class="drawer-header">
        <div class="brand-inline">
            <div class="brand-mini" id="drawer-logo-box"></div>
            <div class="brand-text"><h2 id="drawer-church-name">Plenitude</h2><span>Menu Principal</span></div>
        </div>
        <button class="btn-icon" onclick="fecharMenu()" aria-label="Fechar menu">✕</button>
    </div>
    <nav class="drawer-nav">
        <button class="drawer-item active" id="nav-detector" onclick="navegarMenu('view-detector')"><span class="drawer-item-left"><span>Detector ao Vivo</span></span></button>
        <button class="drawer-item" id="nav-repertorio" onclick="navegarMenu('view-repertorio')"><span class="drawer-item-left"><span>Repertório</span></span><span class="drawer-count" id="count-repertorio">0</span></button>
        <button class="drawer-item" id="nav-favoritos" onclick="navegarMenu('view-favoritos')"><span class="drawer-item-left"><span>Favoritos</span></span><span class="drawer-count" id="count-favoritos">0</span></button>
        <button class="drawer-item" id="nav-historico" onclick="navegarMenu('view-historico')"><span class="drawer-item-left"><span>Histórico</span></span><span class="drawer-count" id="count-historico">0</span></button>
        <button class="drawer-item" id="nav-tema" onclick="navegarMenu('view-tema')"><span class="drawer-item-left"><span>Tema da Igreja</span></span></button>
    </nav>
    <div class="drawer-footer">Plenitude Louvor • Modo Palco</div>
</aside>
<div class="app-shell">
    <section id="screen-welcome">
        <div class="welcome-emblem" id="welcome-logo-box"></div>
        <h1 id="welcome-church-name">PLENITUDE</h1>
        <div class="welcome-tag">Ministério de Louvor</div>
        <p>Descubra o tom ao vivo, gerencie o repertório e transponha cifras na hora.</p>
        <button class="btn-enter" onclick="entrarNoApp()">Entrar no Sistema →</button>
        <div class="welcome-footer">Igreja Renovada Plenitude • @iplenitude</div>
    </section>
    <section id="view-detector" class="view active">
        <header class="topbar">
            <div class="topbar-left">
                <button class="btn-icon" onclick="abrirMenu()">☰</button>
                <div class="brand-inline"><div class="brand-mini" id="topbar-logo-box"></div><div class="brand-text"><h2 id="topbar-church-name">Plenitude</h2><span>Louvor & Cifras</span></div></div>
            </div>
            <span class="status-pill" id="badge-status"><span class="status-dot"></span><span id="badge-text">PRONTO</span></span>
        </header>
        <div class="content">
            <div class="studio-card">
                <div class="tuner-header"><span class="label-xs">Detector de Tom</span><span class="freq-tag" id="freq-display">0 Hz</span></div>
                <div class="tuner-center"><div class="key-ring"><div class="key-value" id="tom-detectado">--</div><div class="key-scale" id="nota-ao-vivo">Aguardando</div></div></div>
                <div class="waveform-wrap"><div class="lyrics-line" id="letra-ouvida">Toque no microfone para ouvir voz ou instrumento</div><canvas id="waveform" width="420" height="40"></canvas></div>
            </div>
            <div class="mic-section">
                <button class="mic-btn" id="btn-mic" onclick="alternarMicrofone()">🎤</button>
                <span class="mic-hint" id="status-mic">Toque para captar o tom e abrir a cifra automaticamente</span>
                <label class="auto-toggle"><input type="checkbox" id="chk-auto-abrir" checked><span>Abrir cifra automaticamente no tom detectado</span></label>
            </div>
            <div class="search-box">
                <input type="text" id="campo-busca" placeholder="Buscar louvor (ex: Ousado Amor)..." onkeydown="if(event.key==='Enter') buscarMusicas()">
                <button class="btn-search" onclick="buscarMusicas()">Buscar</button>
            </div>
            <div id="lista-resultados"></div>
        </div>
    </section>
    <section id="view-repertorio" class="view">
        <header class="topbar">
            <div class="topbar-left"><button class="btn-icon" onclick="abrirMenu()">☰</button><div class="brand-text"><h2>Repertório</h2><span>Banco MySQL</span></div></div>
            <button class="btn-top-action" onclick="alternarFormNovaCifra()">+ Nova Cifra</button>
        </header>
        <div class="content">
            <div class="search-box"><input type="text" id="filtro-repertorio" placeholder="Filtrar músicas cadastradas..." oninput="carregarRepertorio()"></div>
            <div class="studio-card" id="box-nova-cifra" style="display:none;">
                <div class="theme-field"><label for="cad-pdf">Importar de PDF</label><input type="file" id="cad-pdf" class="theme-input" accept=".pdf,application/pdf" onchange="importarPdfCifra(this)"></div>
                <div class="theme-field"><label for="cad-titulo">Nome do Louvor *</label><input type="text" id="cad-titulo" class="theme-input"></div>
                <div class="form-row-2">
                    <div class="theme-field"><label for="cad-artista">Autor / Ministério</label><input type="text" id="cad-artista" class="theme-input"></div>
                    <div class="theme-field"><label for="cad-tom">Tom Original</label><select id="cad-tom" class="theme-select"><option>C</option><option>D</option><option>E</option><option>F</option><option selected>G</option><option>A</option><option>B</option></select></div>
                </div>
                <div class="theme-field"><label for="cad-cifra">Cole a cifra completa *</label><textarea id="cad-cifra" class="theme-textarea"></textarea></div>
                <button class="btn-primary-full" onclick="salvarNovaCifra()">Salvar no Banco</button>
                <button class="btn-outline-full" onclick="alternarFormNovaCifra(false)">Cancelar</button>
            </div>
            <div class="saved-list" id="lista-repertorio"></div>
        </div>
    </section>
    <section id="view-favoritos" class="view"><header class="topbar"><div class="topbar-left"><button class="btn-icon" onclick="abrirMenu()">☰</button><div class="brand-text"><h2>Favoritos</h2></div></div></header><div class="content"><div class="saved-list" id="lista-favoritos"></div></div></section>
    <section id="view-historico" class="view"><header class="topbar"><div class="topbar-left"><button class="btn-icon" onclick="abrirMenu()">☰</button><div class="brand-text"><h2>Histórico</h2></div></div><button class="btn-clear-list" onclick="limparHistorico()">Limpar</button></header><div class="content"><div class="saved-list" id="lista-historico"></div></div></section>
    <section id="view-tema" class="view"><header class="topbar"><div class="topbar-left"><button class="btn-icon" onclick="abrirMenu()">☰</button><div class="brand-text"><h2>Tema da Igreja</h2></div></div></header><div class="content"><div class="studio-card"><div class="theme-field"><label for="input-nome-igreja">Nome</label><input type="text" id="input-nome-igreja" class="theme-input"></div><button class="btn-primary-full" onclick="salvarTemaCustom()">Aplicar</button></div></div></section>
    <section id="view-cifra" class="view">
        <header class="topbar">
            <div class="topbar-left"><button class="btn-icon" onclick="voltarDetector()">←</button><div class="cifra-meta"><h3 id="cifra-titulo">Carregando...</h3><small id="cifra-subtitulo"></small></div></div>
            <button class="btn-icon" id="btn-favoritar" onclick="alternarFavoritoAtual()">★</button>
        </header>
        <div class="content">
            <div class="transpose-wrapper">
                <div class="transpose-panel">
                    <button type="button" class="btn-step" onclick="applyTranspose(-1)">− ½ Tom</button>
                    <button type="button" class="key-badge-lg" id="btn-abrir-tons" onclick="alternarSeletorTom()"><span>Tom: <strong id="cifra-tom-atual">--</strong></span><span class="chevron">▼</span></button>
                    <button type="button" class="btn-step" onclick="applyTranspose(1)">+ ½ Tom</button>
                </div>
                <div class="tone-picker" id="tone-picker"><div class="tone-grid" id="tone-grid"></div></div>
            </div>
            <pre class="cifra-sheet" id="cifra-box">Carregando cifra...</pre>
        </div>
    </section>
</div>
<script>
const SHARP_SCALE = ['C','C#','D','D#','E','F','F#','G','G#','A','A#','B'];
let currentSemitones = 0, tomOriginalMusica = 'C', ehTomMenor = false, cifraAtualMeta = null, tomGlobal = '';
function normalizeNote(n){ return (n||'').replace('m','').trim(); }
function transposeChordText(t,s){ return t.trim().split('/').map(p=>{ const m=p.match(/^([A-G][#b]?)(.*)$/); if(!m)return p; const i=SHARP_SCALE.indexOf(normalizeNote(m[1])); if(i===-1)return p; return SHARP_SCALE[(i+(s%12)+12)%12]+m[2]; }).join('/'); }
function setTransposeSemitones(total){
    const box=document.getElementById('cifra-box'); currentSemitones=total;
    box.querySelectorAll('b.chord,.acorde').forEach(el=>{ if(!el.dataset.originalChord)el.dataset.originalChord=el.textContent.trim(); el.textContent=transposeChordText(el.dataset.originalChord,currentSemitones); });
    const idx=SHARP_SCALE.indexOf(normalizeNote(tomOriginalMusica));
    const tomAtual=(idx!==-1?SHARP_SCALE[(idx+(currentSemitones%12)+12)%12]:tomOriginalMusica)+(ehTomMenor?'m':'');
    tomGlobal=tomAtual; document.getElementById('cifra-tom-atual').textContent=tomAtual;
}
function applyTranspose(d){ setTransposeSemitones(currentSemitones+d); }
function alternarSeletorTom(){ const p=document.getElementById('tone-picker'); p.classList.toggle('open'); }
function abrirMenu(){ document.getElementById('side-drawer').classList.add('open'); document.getElementById('drawer-backdrop').classList.add('open'); }
function fecharMenu(){ document.getElementById('side-drawer').classList.remove('open'); document.getElementById('drawer-backdrop').classList.remove('open'); }
function entrarNoApp(){ document.getElementById('screen-welcome').classList.add('hidden'); }
function mostrarTela(id){ document.querySelectorAll('.view').forEach(v=>v.classList.remove('active')); document.getElementById(id).classList.add('active'); }
function voltarDetector(){ mostrarTela('view-detector'); }
function navegarMenu(id){ fecharMenu(); mostrarTela(id); if(id==='view-repertorio')carregarRepertorio(); }
function alternarFormNovaCifra(f){ const b=document.getElementById('box-nova-cifra'); b.style.display=(typeof f==='boolean'?f:b.style.display==='none')?'block':'none'; }
async function importarPdfCifra(inp){ const file=inp.files&&inp.files[0]; if(!file)return; const fd=new FormData(); fd.append('pdf',file); const r=await fetch('api.php?acao=extrair_pdf',{method:'POST',body:fd}); const d=await r.json(); if(!d.ok){alert(d.erro||'Erro');return;} document.getElementById('cad-titulo').value=d.titulo||''; document.getElementById('cad-artista').value=d.artista||''; document.getElementById('cad-cifra').value=d.cifra||''; inp.value=''; }
async function carregarRepertorio(){ const el=document.getElementById('lista-repertorio'); const r=await fetch('api.php?acao=listar_repertorio'); const d=await r.json(); if(!d.ok){el.innerHTML=`<div class="empty-state">${d.erro}</div>`;return;} el.innerHTML=''; d.itens.forEach(it=>{ const c=document.createElement('div'); c.className='result-card'; c.innerHTML=`<div class="result-info"><div class="result-title"></div><div class="result-sub"></div></div><button class="btn-open-cifra">Cifra</button>`; c.querySelector('.result-title').textContent=it.titulo; c.querySelector('.result-sub').textContent=it.artista; c.querySelector('.btn-open-cifra').onclick=()=>abrirCifra('local:'+it.id,it.titulo,it.artista,''); el.appendChild(c); }); }
async function salvarNovaCifra(){ const titulo=document.getElementById('cad-titulo').value.trim(), artista=document.getElementById('cad-artista').value.trim(), tom_original=document.getElementById('cad-tom').value, cifra=document.getElementById('cad-cifra').value.trim(); const r=await fetch('api.php?acao=salvar_cifra',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({titulo,artista,tom_original,cifra})}); const d=await r.json(); if(d.ok){alternarFormNovaCifra(false);carregarRepertorio();}else alert(d.erro); }
async function buscarMusicas(){ const q=document.getElementById('campo-busca').value.trim(); if(!q)return; const l=document.getElementById('lista-resultados'); l.innerHTML='<div class="empty-state">Buscando cifra...</div>'; const r=await fetch(`api.php?acao=buscar_musicas&q=${encodeURIComponent(q)}`); const d=await r.json(); l.innerHTML=''; if(!d.resultados||!d.resultados.length){l.innerHTML='<div class="empty-state">Nenhuma cifra encontrada.</div>';return;} d.resultados.forEach(it=>{ const c=document.createElement('div'); c.className='result-card'; c.innerHTML=`<div class="result-info"><div class="result-title"></div><div class="result-sub"></div></div><button class="btn-open-cifra">Cifra</button>`; c.querySelector('.result-title').textContent=it.titulo; c.querySelector('.result-sub').textContent=it.artista; c.querySelector('.btn-open-cifra').onclick=()=>abrirCifra(it.url,it.titulo,it.artista,''); l.appendChild(c); }); }
async function abrirCifra(url,titulo,artista){ mostrarTela('view-cifra'); document.getElementById('cifra-titulo').innerText=titulo; document.getElementById('cifra-subtitulo').innerText=artista; const box=document.getElementById('cifra-box'); box.textContent='Carregando cifra...'; const r=await fetch(`api.php?acao=carregar_cifra&url=${encodeURIComponent(url)}`); const d=await r.json(); if(!d.ok){box.textContent=d.erro;return;} box.innerHTML=d.cifra_html; tomOriginalMusica=d.tom_original||'C'; ehTomMenor=tomOriginalMusica.endsWith('m'); setTransposeSemitones(0); }
function alternarMicrofone(){ alert('Use via localhost no PC ou HTTPS para o microfone.'); }
function salvarTemaCustom(){ alert('Tema salvo.'); }
function alternarFavoritoAtual(){}
function limparHistorico(){}
</script>
</body>
</html>
