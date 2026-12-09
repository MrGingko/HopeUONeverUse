<?php
declare(strict_types=1);

/*
 * ─────────────────────────────────────────────────────────────
 *  GHOSTNET // BLACKSITE — STYLE 01
 *  Demo credentials
 *  ├─ Operator ID : ghost
 *  └─ Access key  : neonrider2077
 *
 *  This is a front-end demo. Credentials are intentionally
 *  hardcoded; do not use this authentication approach in
 *  production.
 * ─────────────────────────────────────────────────────────────
 */

date_default_timezone_set('Asia/Shanghai');

const P1_USER        = 'ghost';
const P1_PASS        = 'neonrider2077';
const P1_MAX_ATTEMPTS = 5;
const P1_LOCK_SECONDS = 30;

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store, max-age=0');

function p1e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['p1_csrf'])) {
    $_SESSION['p1_csrf'] = bin2hex(random_bytes(24));
}
$csrf = (string) $_SESSION['p1_csrf'];

$isAuthed = isset($_SESSION['p1_auth']) && is_array($_SESSION['p1_auth']);
$auth     = $isAuthed ? $_SESSION['p1_auth'] : [];
$csrfOk   = isset($_POST['csrf']) && is_string($_POST['csrf'])
    && hash_equals($csrf, $_POST['csrf']);

// ── Logout ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'logout') {
    if ($isAuthed && $csrfOk) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
        }
        session_destroy();
    }
    header('Location: index1.php');
    exit;
}

$attempts     = (int) ($_SESSION['p1_attempts'] ?? 0);
$lockUntil    = (int) ($_SESSION['p1_lock_until'] ?? 0);
$lockRemaining = max(0, $lockUntil - time());
if ($lockUntil > 0 && $lockRemaining === 0) {
    unset($_SESSION['p1_lock_until']);
    $_SESSION['p1_attempts'] = 0;
    $attempts = 0;
}

$errorTitle = '';
$errorMsg   = '';
$errorCode  = '';
$fieldUser  = $isAuthed ? (string) ($auth['user'] ?? P1_USER) : '';

// ── Login ────────────────────────────────────────────────────
if (!$isAuthed && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $fieldUser = trim((string) ($_POST['username'] ?? ''));
    $password  = (string) ($_POST['password'] ?? '');

    if ($lockRemaining > 0) {
        $errorCode  = '423';
        $errorTitle = 'TERMINAL LOCKED';
        $errorMsg   = 'Intrusion countermeasures are armed. Try again in a moment.';
    } elseif (!$csrfOk) {
        $errorCode  = 'CSRF';
        $errorTitle = 'SESSION TOKEN REJECTED';
        $errorMsg   = 'The handshake expired. Reload the terminal and try again.';
    } elseif ($fieldUser === '' || $password === '') {
        $errorCode  = '422';
        $errorTitle = 'INCOMPLETE HANDSHAKE';
        $errorMsg   = 'Both an operator ID and an access key are required.';
    } elseif (hash_equals(P1_USER, $fieldUser) && hash_equals(P1_PASS, $password)) {
        $_SESSION['p1_attempts'] = 0;
        unset($_SESSION['p1_lock_until']);
        session_regenerate_id(true);
        $_SESSION['p1_auth'] = [
            'user'     => P1_USER,
            'at'       => time(),
            'session'  => 'NX-' . strtoupper(bin2hex(random_bytes(3))),
            'clearance' => 'OMEGA-03',
        ];
        header('Location: index1.php');
        exit;
    } else {
        $attempts++;
        $_SESSION['p1_attempts'] = $attempts;
        $errorCode  = '401';
        $errorTitle = 'CREDENTIALS REJECTED';

        if ($attempts >= P1_MAX_ATTEMPTS) {
            $lockUntil = time() + P1_LOCK_SECONDS;
            $_SESSION['p1_lock_until'] = $lockUntil;
            $lockRemaining = P1_LOCK_SECONDS;
            $errorCode  = '423';
            $errorTitle = 'TERMINAL LOCKED';
            $errorMsg   = 'Too many failed handshakes. Countermeasures engaged.';
        } else {
            $left = P1_MAX_ATTEMPTS - $attempts;
            $errorMsg = 'Access denied. ' . $left . ' attempt' . ($left === 1 ? '' : 's') . ' remaining before lockout.';
        }
    }
}

if ($lockRemaining > 0 && $errorTitle === '') {
    $errorCode  = '423';
    $errorTitle = 'TERMINAL LOCKED';
    $errorMsg   = 'Intrusion countermeasures are armed. Try again in a moment.';
}

if ($errorCode !== '' && !$isAuthed) {
    http_response_code(is_numeric($errorCode) ? (int) $errorCode : 400);
}

$sessionTime = $isAuthed
    ? date('d M Y · H:i', (int) ($auth['at'] ?? time()))
    : '';
$sessionUser = $isAuthed ? (string) ($auth['user'] ?? P1_USER) : '';
$sessionCode = $isAuthed ? (string) ($auth['session'] ?? 'NX-000000') : '';
$clearance   = $isAuthed ? (string) ($auth['clearance'] ?? 'OMEGA-03') : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#04090c">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAzMiAzMiI+PHJlY3Qgd2lkdGg9IjMyIiBoZWlnaHQ9IjMyIiBmaWxsPSIjMDUwYjEwIi8+PHBhdGggZD0iTTE2IDRsMTAgNnYxMmwtMTAgNi0xMC02VjEweiIgZmlsbD0ibm9uZSIgc3Ryb2tlPSIjNzRmZmU2IiBzdHJva2Utd2lkdGg9IjEuNSIvPjxwYXRoIGQ9Ik0xNiAxMXYxME0xMSAxNmgxMCIgc3Ryb2tlPSIjNzRmZmU2Ii8+PC9zdmc+">
    <title>GHOSTNET // BLACKSITE — Secure Access</title>
    <meta name="description" content="An encrypted access terminal for the GHOSTNET blacksite.">
    <link rel="preload" href="assets/fonts/chakra-petch-700.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="assets/fonts/ibm-plex-mono-400.woff2" as="font" type="font/woff2" crossorigin>
    <style>
        @font-face {
            font-family: 'Chakra Petch';
            src: url('assets/fonts/chakra-petch-700.woff2') format('woff2');
            font-weight: 700;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: 'IBM Plex Mono';
            src: url('assets/fonts/ibm-plex-mono-400.woff2') format('woff2');
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: 'IBM Plex Mono';
            src: url('assets/fonts/ibm-plex-mono-600.woff2') format('woff2');
            font-weight: 600;
            font-style: normal;
            font-display: swap;
        }

        :root {
            --void: #04090c;
            --void-soft: #071116;
            --panel: rgba(7, 17, 22, .88);
            --mint: #74ffe6;
            --mint-hot: #22f6d2;
            --magenta: #ff3d8b;
            --amber: #ffbd78;
            --text: #e8fbff;
            --muted: #7e9da6;
            --dim: #536f77;
            --line: rgba(116, 255, 230, .16);
            --line-soft: rgba(116, 255, 230, .08);
            --display: 'Chakra Petch', 'Bahnschrift', 'Arial Narrow', sans-serif;
            --mono: 'IBM Plex Mono', 'Cascadia Mono', 'Consolas', monospace;
        }

        * { box-sizing: border-box; }

        html {
            background: var(--void);
            scrollbar-color: #1c3e3b var(--void);
            scrollbar-width: thin;
        }
        ::-webkit-scrollbar { width: 9px; height: 9px; }
        ::-webkit-scrollbar-track { background: #03080b; }
        ::-webkit-scrollbar-thumb {
            background: #183633;
            border: 2px solid #03080b;
            border-radius: 9px;
        }
        ::-webkit-scrollbar-thumb:hover { background: #25504a; }

        body {
            margin: 0;
            min-width: 320px;
            min-height: 100vh;
            min-height: 100svh;
            color: var(--text);
            background:
                radial-gradient(ellipse 55% 48% at 82% 16%, rgba(21, 255, 216, .09), transparent 70%),
                radial-gradient(ellipse 38% 44% at 14% 82%, rgba(255, 61, 139, .065), transparent 72%),
                linear-gradient(160deg, #050b10 0%, #04090c 48%, #03070a 100%);
            font-family: var(--mono);
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        body::after {
            content: "";
            position: fixed;
            inset: 0;
            z-index: 50;
            pointer-events: none;
            background: repeating-linear-gradient(
                to bottom,
                transparent 0,
                transparent 3px,
                rgba(0, 0, 0, .16) 3px,
                rgba(0, 0, 0, .16) 4px
            );
            opacity: .3;
            mix-blend-mode: multiply;
        }

        ::selection { color: #03110f; background: var(--mint); }

        a { color: inherit; }
        button, input { font: inherit; }
        button { color: inherit; }

        .skip-link {
            position: fixed;
            top: 10px;
            left: 10px;
            z-index: 100;
            padding: 10px 14px;
            color: var(--void);
            background: var(--mint);
            font: 600 12px/1 var(--mono);
            text-decoration: none;
            opacity: 0;
            pointer-events: none;
            transform: translateY(-160%);
            transition: transform .2s ease, opacity .2s ease;
        }
        .skip-link:focus {
            opacity: 1;
            pointer-events: auto;
            transform: translateY(0);
        }

        #matrix {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            pointer-events: none;
            opacity: .34;
        }

        .ambient-grid {
            position: fixed;
            left: -20%;
            right: -20%;
            bottom: -18vh;
            height: 70vh;
            z-index: 0;
            pointer-events: none;
            background-image:
                linear-gradient(rgba(83, 255, 224, .11) 1px, transparent 1px),
                linear-gradient(90deg, rgba(83, 255, 224, .11) 1px, transparent 1px);
            background-size: 70px 52px;
            transform: perspective(520px) rotateX(64deg);
            transform-origin: center bottom;
            -webkit-mask-image: linear-gradient(to top, #000 0%, rgba(0,0,0,.7) 30%, transparent 85%);
            mask-image: linear-gradient(to top, #000 0%, rgba(0,0,0,.7) 30%, transparent 85%);
            animation: grid-drift 16s linear infinite;
            opacity: .62;
        }

        .glow-orb {
            position: fixed;
            z-index: 0;
            pointer-events: none;
            border-radius: 50%;
            filter: blur(20px);
        }
        .glow-orb--mint {
            width: 38vw;
            height: 38vw;
            right: -12vw;
            top: -18vw;
            background: radial-gradient(circle, rgba(25,255,214,.08) 0%, rgba(25,255,214,.025) 42%, transparent 68%);
        }
        .glow-orb--magenta {
            width: 30vw;
            height: 30vw;
            left: -14vw;
            bottom: -12vw;
            background: radial-gradient(circle, rgba(255,61,139,.06), transparent 67%);
        }

        .noise {
            position: fixed;
            inset: 0;
            z-index: 49;
            pointer-events: none;
            opacity: .035;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 180 180' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='.7'/%3E%3C/svg%3E");
        }

        .cursor-glow {
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1;
            width: 520px;
            height: 520px;
            pointer-events: none;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(72, 255, 226, .055) 0%, transparent 67%);
            transform: translate3d(-50%, -50%, 0);
            will-change: transform;
            opacity: 0;
            transition: opacity .6s ease;
        }
        body.has-pointer .cursor-glow { opacity: 1; }

        .frame {
            position: relative;
            z-index: 3;
            width: min(1420px, calc(100% - 88px));
            min-height: 100vh;
            min-height: 100svh;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            min-height: 88px;
            border-bottom: 1px solid var(--line);
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 14px;
            text-decoration: none;
            min-width: 0;
        }

        .brand__mark {
            width: 36px;
            height: 40px;
            flex: 0 0 auto;
            filter: drop-shadow(0 0 10px rgba(34, 246, 210, .25));
        }

        .brand__name {
            display: block;
            font-family: var(--display);
            font-size: 17px;
            font-weight: 700;
            letter-spacing: .2em;
            line-height: 1;
            white-space: nowrap;
        }
        .brand__name em {
            color: var(--mint);
            font-style: normal;
        }

        .brand__sub {
            display: block;
            margin-top: 5px;
            color: var(--muted);
            font-size: 8px;
            letter-spacing: .25em;
            line-height: 1;
            white-space: nowrap;
        }

        .topbar__meta {
            display: flex;
            align-items: center;
            gap: 26px;
            white-space: nowrap;
        }

        .net-status {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            color: var(--muted);
            font-size: 9px;
            letter-spacing: .16em;
        }
        .status-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--mint-hot);
            box-shadow: 0 0 0 4px rgba(34, 246, 210, .08), 0 0 12px rgba(34, 246, 210, .8);
            animation: blink-soft 2.8s ease-in-out infinite;
        }

        .top-clock {
            display: grid;
            grid-template-columns: auto auto;
            align-items: baseline;
            gap: 8px;
            padding-left: 26px;
            border-left: 1px solid var(--line);
        }
        .top-clock strong {
            font-size: 12px;
            font-weight: 400;
            letter-spacing: .12em;
            font-variant-numeric: tabular-nums;
        }
        .top-clock small {
            color: var(--dim);
            font-size: 8px;
            letter-spacing: .12em;
        }

        .mode-link {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            min-height: 38px;
            padding: 0 0 0 18px;
            border-left: 1px solid var(--line);
            color: var(--muted);
            font-size: 9px;
            letter-spacing: .13em;
            text-decoration: none;
            transition: color .2s ease;
        }
        .mode-link b {
            color: var(--text);
            font-weight: 600;
            letter-spacing: .08em;
        }
        .mode-link svg { transition: transform .25s ease; }
        .mode-link:hover { color: var(--mint); }
        .mode-link:hover svg { transform: translate(3px, -3px); }

        .stage {
            flex: 1;
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(390px, .72fr);
            align-items: center;
            gap: clamp(48px, 7vw, 124px);
            padding: clamp(42px, 7vh, 82px) 0;
        }

        .hero { position: relative; }

        .hero__ghost-index {
            position: absolute;
            top: -9%;
            left: -3.5%;
            z-index: -1;
            font-family: var(--display);
            font-size: clamp(160px, 22vw, 350px);
            font-weight: 700;
            line-height: .7;
            color: transparent;
            -webkit-text-stroke: 1px rgba(116, 255, 230, .055);
            user-select: none;
            pointer-events: none;
        }

        .kicker {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 25px;
            color: var(--mint);
            font-size: 9px;
            font-weight: 600;
            letter-spacing: .24em;
            text-transform: uppercase;
        }
        .kicker::after {
            content: "";
            width: 42px;
            height: 1px;
            background: linear-gradient(90deg, var(--mint), transparent);
        }
        .kicker__blink {
            width: 6px;
            height: 11px;
            background: var(--mint);
            animation: blink-hard 1.15s steps(1) infinite;
        }

        .hero-title {
            margin: 0;
            font-family: var(--display);
            font-size: clamp(60px, 6.35vw, 102px);
            font-weight: 700;
            line-height: .86;
            letter-spacing: -.045em;
            text-transform: uppercase;
        }
        .hero-title > span { display: block; }
        .hero-title .indent { margin-left: .38em; }
        .hero-title .title-dot { display: inline; }

        .outline-text {
            color: transparent;
            -webkit-text-stroke: 1.2px rgba(116, 255, 230, .88);
            filter: drop-shadow(0 0 16px rgba(34, 246, 210, .1));
        }
        @supports not (-webkit-text-stroke: 1px #fff) {
            .outline-text { color: var(--mint); }
        }

        .title-glitch {
            position: relative;
            width: max-content;
            max-width: 100%;
        }
        .title-glitch::before,
        .title-glitch::after {
            content: attr(data-text);
            position: absolute;
            inset: 0;
            opacity: 0;
            pointer-events: none;
            -webkit-text-stroke: 0;
            color: var(--mint);
            clip-path: inset(28% 0 55% 0);
        }
        .title-glitch::before {
            animation: title-cut-a 8.5s steps(1) infinite;
            text-shadow: 3px 0 var(--magenta);
        }
        .title-glitch::after {
            animation: title-cut-b 8.5s steps(1) infinite;
            text-shadow: -3px 0 rgba(34, 246, 210, .8);
            clip-path: inset(68% 0 12% 0);
        }

        .title-dot { color: var(--mint); }

        .hero-copy {
            max-width: 490px;
            margin: 28px 0 0;
            padding-left: 17px;
            border-left: 1px solid rgba(116, 255, 230, .36);
            color: #93aeb5;
            font-size: 12px;
            line-height: 1.9;
            letter-spacing: .015em;
        }
        .hero-copy strong {
            color: #d7edf0;
            font-weight: 400;
        }

        .signal-monitor {
            max-width: 540px;
            margin-top: clamp(28px, 4.7vh, 48px);
            border-top: 1px solid var(--line);
            border-bottom: 1px solid var(--line);
            padding: 13px 0 12px;
        }
        .signal-monitor__head,
        .signal-monitor__foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            color: var(--dim);
            font-size: 8px;
            letter-spacing: .15em;
        }
        .mono-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--muted);
        }
        .mono-label i {
            width: 4px;
            height: 4px;
            border-radius: 50%;
            background: var(--mint);
            box-shadow: 0 0 8px var(--mint);
            animation: blink-soft 2s ease-in-out infinite;
        }
        .signal-monitor__foot { margin-top: 8px; }
        .signal-monitor__foot .ok { color: rgba(116, 255, 230, .72); }

        .waveform {
            position: relative;
            height: 61px;
            margin: 8px 0 10px;
            overflow: hidden;
            background-image:
                linear-gradient(rgba(116, 255, 230, .07) 1px, transparent 1px),
                linear-gradient(90deg, rgba(116, 255, 230, .07) 1px, transparent 1px);
            background-size: 100% 20px, 55px 100%;
            -webkit-mask-image: linear-gradient(90deg, transparent, #000 6%, #000 92%, transparent);
            mask-image: linear-gradient(90deg, transparent, #000 6%, #000 92%, transparent);
        }
        .waveform svg {
            display: block;
            width: 100%;
            height: 100%;
            overflow: visible;
        }
        .waveform .wave-line {
            fill: none;
            stroke: var(--mint-hot);
            stroke-width: 1.25;
            vector-effect: non-scaling-stroke;
            filter: drop-shadow(0 0 5px rgba(34, 246, 210, .6));
        }
        .waveform .wave-ghost {
            fill: none;
            stroke: rgba(255, 61, 139, .35);
            stroke-width: 1;
            vector-effect: non-scaling-stroke;
            transform: translateY(5px);
        }
        .waveform__scan {
            position: absolute;
            top: 0;
            bottom: 0;
            left: 0;
            width: 1px;
            background: linear-gradient(to bottom, transparent, var(--mint), transparent);
            opacity: .7;
            box-shadow: 0 0 16px rgba(34, 246, 210, .8);
            animation: wave-scan 5s linear infinite;
        }
        .waveform__value {
            position: absolute;
            right: 3px;
            bottom: 1px;
            color: #b7efeb;
            font-size: 14px;
            letter-spacing: -.04em;
            font-variant-numeric: tabular-nums;
            text-shadow: 0 0 12px rgba(34, 246, 210, .35);
        }
        .waveform__value small {
            margin-left: 2px;
            color: var(--dim);
            font-size: 8px;
        }

        .readout {
            display: flex;
            max-width: 540px;
            margin: 19px 0 0;
            padding: 0;
            list-style: none;
        }
        .readout li {
            flex: 1;
            padding-left: 15px;
            border-left: 1px solid var(--line);
        }
        .readout li:first-child { padding-left: 0; border-left: 0; }
        .readout span {
            display: block;
            margin-bottom: 6px;
            color: var(--dim);
            font-size: 7px;
            letter-spacing: .17em;
        }
        .readout b {
            color: #b8d5d9;
            font-size: 11px;
            font-weight: 400;
            letter-spacing: .07em;
        }
        .readout b small {
            margin-left: 3px;
            color: var(--dim);
            font-size: 7px;
        }

        /* ── Terminal card ─────────────────────────────────────── */
        .terminal {
            position: relative;
            isolation: isolate;
            border: 1px solid rgba(116, 255, 230, .24);
            background:
                linear-gradient(145deg, rgba(13, 30, 36, .92) 0%, rgba(5, 13, 18, .94) 57%, rgba(7, 14, 19, .9) 100%);
            box-shadow:
                0 34px 90px rgba(0, 0, 0, .55),
                0 0 0 1px rgba(0, 0, 0, .35),
                inset 0 1px 0 rgba(255, 255, 255, .035),
                inset 0 0 70px rgba(34, 246, 210, .023);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
        }
        .terminal::before {
            content: "";
            position: absolute;
            inset: 7px;
            z-index: -1;
            border: 1px solid rgba(116, 255, 230, .055);
            pointer-events: none;
        }
        .terminal::after {
            content: "";
            position: absolute;
            top: -1px;
            right: 44px;
            width: 58px;
            height: 1px;
            background: var(--mint);
            box-shadow: 0 0 14px rgba(34, 246, 210, .7);
        }

        .corner {
            position: absolute;
            z-index: 2;
            width: 13px;
            height: 13px;
            pointer-events: none;
        }
        .corner--tl { top: -1px; left: -1px; border-top: 2px solid var(--mint); border-left: 2px solid var(--mint); }
        .corner--tr { top: -1px; right: -1px; border-top: 2px solid var(--mint); border-right: 2px solid var(--mint); }
        .corner--bl { bottom: -1px; left: -1px; border-bottom: 2px solid var(--mint); border-left: 2px solid var(--mint); }
        .corner--br { bottom: -1px; right: -1px; border-bottom: 2px solid var(--mint); border-right: 2px solid var(--mint); }

        .terminal__bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            height: 44px;
            padding: 0 18px;
            border-bottom: 1px solid var(--line);
            background: rgba(255, 255, 255, .015);
        }
        .window-dots {
            display: flex;
            align-items: center;
            gap: 5px;
            flex: 0 0 auto;
        }
        .window-dots i {
            width: 5px;
            height: 5px;
            border: 1px solid rgba(116, 255, 230, .42);
            border-radius: 50%;
        }
        .window-dots i:first-child { background: var(--mint); border-color: var(--mint); box-shadow: 0 0 7px rgba(34, 246, 210, .55); }
        .terminal__path {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
            color: var(--muted);
            font-size: 9px;
            letter-spacing: .04em;
        }
        .terminal__path svg { flex: 0 0 auto; opacity: .65; }
        .terminal__path span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .terminal__chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex: 0 0 auto;
            color: var(--mint);
            font-size: 7px;
            letter-spacing: .14em;
        }
        .terminal__chip::before {
            content: "";
            width: 4px;
            height: 4px;
            border-radius: 50%;
            background: currentColor;
            box-shadow: 0 0 7px currentColor;
        }

        .terminal__body {
            position: relative;
            padding: 30px 30px 26px;
        }
        .terminal__watermark {
            position: absolute;
            right: 15px;
            bottom: 22px;
            z-index: -1;
            color: transparent;
            -webkit-text-stroke: 1px rgba(116, 255, 230, .055);
            font-family: var(--display);
            font-size: 128px;
            font-weight: 700;
            line-height: .7;
            user-select: none;
        }

        .terminal__eyebrow {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            color: var(--dim);
            font-size: 7px;
            letter-spacing: .16em;
        }
        .terminal__eyebrow .accent { color: var(--mint); }

        .terminal-title {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            margin: 12px 0 7px;
            font-family: var(--display);
            font-size: 27px;
            font-weight: 700;
            line-height: 1;
            letter-spacing: .015em;
            text-transform: uppercase;
        }
        .terminal-title span {
            color: var(--dim);
            font-family: var(--mono);
            font-size: 7px;
            font-weight: 400;
            letter-spacing: .08em;
            white-space: nowrap;
        }
        .terminal-sub {
            margin: 0;
            color: #7e9aa2;
            font-size: 10px;
            line-height: 1.7;
        }

        .bootlog {
            display: grid;
            gap: 6px;
            margin: 20px 0 0;
            padding: 12px 13px;
            border: 1px solid var(--line-soft);
            background: rgba(0, 0, 0, .17);
            font-size: 8px;
            line-height: 1.45;
        }
        .bootlog p {
            display: flex;
            align-items: center;
            gap: 7px;
            margin: 0;
            color: #66828a;
            opacity: 0;
            animation: boot-in .5s ease forwards;
        }
        .bootlog p:nth-child(1) { animation-delay: .2s; }
        .bootlog p:nth-child(2) { animation-delay: .42s; }
        .bootlog p:nth-child(3) { animation-delay: .64s; }
        .bootlog p > span:first-child { color: rgba(116, 255, 230, .58); }
        .bootlog .dots {
            flex: 1;
            height: 1px;
            background-image: linear-gradient(90deg, rgba(116, 255, 230, .18) 30%, transparent 30%);
            background-size: 6px 1px;
        }
        .ok-badge { color: rgba(116, 255, 230, .82); }
        .bootlog .awaiting { color: #8da7ad; }
        .bootlog .await-mark {
            display: inline-block;
            width: 5px;
            height: 9px;
            margin-left: 1px;
            background: var(--mint);
            vertical-align: -1px;
            animation: blink-hard 1s steps(1) infinite;
        }

        .rule {
            display: flex;
            align-items: center;
            gap: 11px;
            margin: 20px 0;
            color: var(--dim);
            font-size: 7px;
            letter-spacing: .15em;
            white-space: nowrap;
        }
        .rule::before,
        .rule::after {
            content: "";
            height: 1px;
            flex: 1;
            background: var(--line);
        }
        .rule::before { background: linear-gradient(90deg, transparent, var(--line)); }
        .rule::after { background: linear-gradient(90deg, var(--line), transparent); }

        .auth-alert {
            position: relative;
            display: grid;
            grid-template-columns: 23px 1fr;
            gap: 10px;
            align-items: start;
            margin: 0 0 18px;
            padding: 11px 12px;
            border: 1px solid rgba(255, 61, 139, .38);
            background: linear-gradient(90deg, rgba(255, 61, 139, .12), rgba(255, 61, 139, .025));
            color: #ffc0d7;
            font-size: 9px;
            line-height: 1.6;
        }
        .auth-alert::before {
            content: "";
            position: absolute;
            left: -1px;
            top: -1px;
            bottom: -1px;
            width: 2px;
            background: var(--magenta);
            box-shadow: 0 0 11px rgba(255, 61, 139, .65);
        }
        .auth-alert__icon {
            display: grid;
            place-items: center;
            width: 22px;
            height: 22px;
            border: 1px solid rgba(255, 61, 139, .53);
            color: var(--magenta);
            font-size: 12px;
            font-weight: 600;
        }
        .auth-alert strong {
            display: block;
            margin-bottom: 2px;
            color: #ffd7e5;
            font-size: 9px;
            font-weight: 600;
            letter-spacing: .11em;
        }
        .auth-alert span { color: #dba2b6; }
        .auth-alert code {
            color: var(--magenta);
            font: inherit;
            letter-spacing: .08em;
        }
        .auth-alert .lock-count {
            color: var(--amber);
            font-variant-numeric: tabular-nums;
        }

        .field { margin-bottom: 16px; }
        .field__meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 7px;
        }
        .field__meta label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #9fb9be;
            font-size: 8px;
            font-weight: 600;
            letter-spacing: .18em;
            cursor: pointer;
        }
        .field__index {
            color: var(--mint);
            font-size: 7px;
            letter-spacing: .06em;
        }
        .field__hint {
            color: var(--dim);
            font-size: 7px;
            letter-spacing: .12em;
        }

        .input-shell {
            position: relative;
            display: flex;
            align-items: center;
            min-height: 48px;
            border: 1px solid rgba(116, 255, 230, .15);
            background: rgba(0, 0, 0, .23);
            transition: border-color .2s ease, background .2s ease, box-shadow .2s ease;
        }
        .input-shell::before,
        .input-shell::after {
            content: "";
            position: absolute;
            width: 5px;
            height: 5px;
            opacity: 0;
            transition: opacity .2s ease;
            pointer-events: none;
        }
        .input-shell::before {
            top: -1px;
            left: -1px;
            border-top: 1px solid var(--mint);
            border-left: 1px solid var(--mint);
            opacity: 1;
        }
        .input-shell::after {
            right: -1px;
            bottom: -1px;
            border-right: 1px solid var(--mint);
            border-bottom: 1px solid var(--mint);
            opacity: 1;
        }
        .input-shell:focus-within {
            border-color: rgba(116, 255, 230, .54);
            background: rgba(0, 0, 0, .33);
            box-shadow: 0 0 0 3px rgba(34, 246, 210, .035), inset 0 0 30px rgba(34, 246, 210, .03);
        }
        .input-shell.is-invalid { border-color: rgba(255, 61, 139, .35); }
        .input-shell__glyph {
            flex: 0 0 auto;
            padding: 0 10px 0 13px;
            color: rgba(116, 255, 230, .53);
            font-size: 10px;
            user-select: none;
        }
        .input-shell input {
            width: 100%;
            min-width: 0;
            height: 46px;
            padding: 0 12px 0 0;
            border: 0;
            outline: 0;
            background: transparent;
            color: #e9feff;
            font-family: var(--mono);
            font-size: 12px;
            letter-spacing: .04em;
            caret-color: var(--mint);
        }
        .input-shell input::placeholder {
            color: #4c646b;
            font-size: 10px;
            letter-spacing: .03em;
            opacity: 1;
        }
        .input-shell input:disabled {
            cursor: not-allowed;
            opacity: .55;
        }
        .input-shell input:-webkit-autofill,
        .input-shell input:-webkit-autofill:hover,
        .input-shell input:-webkit-autofill:focus {
            -webkit-text-fill-color: var(--text);
            -webkit-box-shadow: 0 0 0 1000px #091317 inset;
            transition: background-color 5000s ease-in-out 0s;
        }
        .key-hint {
            flex: 0 0 auto;
            margin-right: 11px;
            padding: 3px 5px;
            border: 1px solid rgba(116, 255, 230, .12);
            color: #58747b;
            font-size: 6px;
            letter-spacing: .1em;
            user-select: none;
        }

        .reveal-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex: 0 0 auto;
            margin-right: 9px;
            padding: 7px 6px;
            border: 0;
            background: transparent;
            color: #6f8b92;
            font-size: 7px;
            letter-spacing: .1em;
            cursor: pointer;
            transition: color .2s ease;
        }
        .reveal-btn:hover,
        .reveal-btn:focus-visible { color: var(--mint); outline: none; }
        .reveal-btn svg { width: 14px; height: 14px; }
        .reveal-btn .eye-off { display: none; }
        .reveal-btn[aria-pressed="true"] .eye-on { display: none; }
        .reveal-btn[aria-pressed="true"] .eye-off { display: block; }

        .form-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            min-height: 16px;
            margin: -2px 0 15px;
            color: var(--dim);
            font-size: 7px;
            letter-spacing: .1em;
        }
        .caps-warning {
            display: none;
            align-items: center;
            gap: 5px;
            color: var(--amber);
        }
        .caps-warning.is-active { display: inline-flex; }
        .form-meta__secure {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-left: auto;
        }
        .form-meta__secure svg { opacity: .65; }

        .submit-btn {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            width: 100%;
            min-height: 52px;
            padding: 0 19px 0 20px;
            border: 1px solid var(--mint);
            background: var(--mint);
            color: #04100e;
            cursor: pointer;
            overflow: hidden;
            text-align: left;
            transition: background .22s ease, color .22s ease, box-shadow .22s ease, transform .15s ease;
            clip-path: polygon(0 0, calc(100% - 13px) 0, 100% 13px, 100% 100%, 0 100%);
        }
        .submit-btn::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(105deg, transparent 20%, rgba(255, 255, 255, .45) 48%, transparent 66%);
            transform: translateX(-120%);
            transition: transform .55s ease;
        }
        .submit-btn:hover:not(:disabled)::before { transform: translateX(120%); }
        .submit-btn:hover:not(:disabled) {
            background: var(--mint-hot);
            box-shadow: 0 0 26px rgba(34, 246, 210, .24);
        }
        .submit-btn:active:not(:disabled) { transform: translateY(1px); }
        .submit-btn:focus-visible { outline: 2px solid var(--text); outline-offset: 3px; }
        .submit-btn:disabled {
            border-color: rgba(116, 255, 230, .14);
            background: rgba(116, 255, 230, .07);
            color: #638077;
            cursor: not-allowed;
            box-shadow: none;
        }
        .submit-btn__label {
            display: flex;
            flex-direction: column;
            gap: 3px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .12em;
        }
        .submit-btn__label small {
            font-size: 6px;
            font-weight: 400;
            letter-spacing: .17em;
            opacity: .58;
        }
        .submit-btn__arrow {
            display: grid;
            place-items: center;
            width: 28px;
            height: 28px;
            border: 1px solid rgba(4, 16, 14, .24);
            flex: 0 0 auto;
            transition: transform .22s ease;
        }
        .submit-btn:hover:not(:disabled) .submit-btn__arrow { transform: translateX(3px); }
        .submit-btn:disabled .submit-btn__arrow { border-color: rgba(116, 255, 230, .12); }

        .terminal-footnote {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin: 16px 0 0;
            color: #526b72;
            font-size: 7px;
            line-height: 1.6;
            letter-spacing: .04em;
        }
        .terminal-footnote svg { flex: 0 0 auto; margin-top: 1px; opacity: .5; }
        .terminal-footnote b { color: #829aa0; font-weight: 400; }

        .footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            min-height: 58px;
            border-top: 1px solid var(--line);
            color: #4d656c;
            font-size: 8px;
            letter-spacing: .12em;
        }
        .footer__sig {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            color: #6a858c;
        }
        .footer__sig i {
            display: inline-block;
            width: 17px;
            height: 1px;
            background: var(--line);
        }
        .footer__mid { color: #41575d; letter-spacing: .18em; }
        .footer kbd {
            padding: 1px 4px;
            border: 1px solid rgba(116, 255, 230, .16);
            border-radius: 1px;
            color: #6d8b91;
            font: inherit;
            font-size: 7px;
        }

        .side-rail {
            position: fixed;
            z-index: 4;
            top: 50%;
            right: 18px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 13px;
            color: #344b51;
            font-size: 7px;
            letter-spacing: .15em;
            writing-mode: vertical-rl;
            transform: translateY(-50%);
        }
        .side-rail span:nth-child(2) {
            width: 1px;
            height: 42px;
            background: var(--line);
        }

        /* ── Success view ──────────────────────────────────────── */
        .stage--granted { position: relative; }
        .granted-halo {
            position: absolute;
            z-index: -1;
            top: 50%;
            left: 23%;
            width: min(50vw, 620px);
            aspect-ratio: 1;
            transform: translate(-50%, -50%);
            border-radius: 50%;
            border: 1px solid rgba(116, 255, 230, .08);
            background: radial-gradient(circle, rgba(34, 246, 210, .075), transparent 62%);
            pointer-events: none;
        }
        .granted-halo::before,
        .granted-halo::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            inset: 12%;
            border: 1px dashed rgba(116, 255, 230, .12);
            animation: orbit 34s linear infinite;
        }
        .granted-halo::after {
            inset: 25%;
            border-style: solid;
            border-color: rgba(255, 61, 139, .12);
            animation-direction: reverse;
            animation-duration: 24s;
        }

        .granted__kicker {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 24px;
            padding: 8px 11px;
            border: 1px solid rgba(116, 255, 230, .28);
            background: rgba(34, 246, 210, .055);
            color: var(--mint);
            font-size: 8px;
            letter-spacing: .19em;
        }
        .granted__kicker::before {
            content: "✓";
            display: grid;
            place-items: center;
            width: 13px;
            height: 13px;
            background: var(--mint);
            color: var(--void);
            font-size: 9px;
        }

        .granted-title {
            margin: 0;
            font-family: var(--display);
            font-size: clamp(72px, 8.5vw, 134px);
            line-height: .81;
            letter-spacing: -.045em;
            text-transform: uppercase;
        }
        .granted-title span { display: block; }
        .granted-title .title-dot { display: inline; }
        .granted-title .outline-text { -webkit-text-stroke-width: 1.4px; }

        .granted-copy {
            max-width: 430px;
            margin: 30px 0 0;
            padding-left: 17px;
            border-left: 1px solid rgba(116, 255, 230, .36);
            color: #8ea8ae;
            font-size: 12px;
            line-height: 1.9;
        }
        .granted-copy strong { color: var(--mint); font-weight: 400; }

        .granted-meta {
            display: flex;
            align-items: center;
            gap: 22px;
            margin-top: 31px;
            color: var(--dim);
            font-size: 7px;
            letter-spacing: .14em;
        }
        .granted-meta span { display: inline-flex; align-items: center; gap: 7px; }
        .granted-meta i {
            width: 4px;
            height: 4px;
            border-radius: 50%;
            background: var(--mint);
        }

        .dossier { max-width: 440px; width: 100%; justify-self: end; }
        .dossier .terminal__body { padding: 24px 25px 22px; }
        .dossier__status {
            display: flex;
            align-items: center;
            gap: 13px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--line);
        }
        .dossier__check {
            display: grid;
            place-items: center;
            width: 44px;
            height: 44px;
            flex: 0 0 auto;
            border: 1px solid rgba(116, 255, 230, .42);
            border-radius: 50%;
            color: var(--mint);
            box-shadow: 0 0 22px rgba(34, 246, 210, .08), inset 0 0 17px rgba(34, 246, 210, .06);
        }
        .dossier__status small {
            display: block;
            margin-bottom: 4px;
            color: var(--dim);
            font-size: 7px;
            letter-spacing: .15em;
        }
        .dossier__status strong {
            display: block;
            font-family: var(--display);
            font-size: 21px;
            letter-spacing: .06em;
        }
        .live-chip {
            margin-left: auto;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: var(--mint);
            font-size: 7px;
            letter-spacing: .12em;
        }
        .live-chip::before {
            content: "";
            width: 4px;
            height: 4px;
            border-radius: 50%;
            background: currentColor;
            box-shadow: 0 0 8px currentColor;
            animation: blink-soft 2s ease-in-out infinite;
        }

        .dossier__rows {
            display: grid;
            gap: 0;
            margin: 0;
            padding: 13px 0 11px;
        }
        .dossier__row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            padding: 9px 0;
            border-bottom: 1px solid rgba(116, 255, 230, .065);
        }
        .dossier__row:last-child { border-bottom: 0; }
        .dossier__row dt {
            color: #5c767d;
            font-size: 7px;
            letter-spacing: .14em;
        }
        .dossier__row dd {
            margin: 0;
            color: #c3dde0;
            font-size: 9px;
            letter-spacing: .05em;
            text-align: right;
        }
        .dossier__row dd.accent { color: var(--mint); }

        .dossier__cmd {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 6px 0 17px;
            padding: 10px 11px;
            border: 1px solid rgba(116, 255, 230, .09);
            background: rgba(0, 0, 0, .24);
            color: #759097;
            font-size: 8px;
            white-space: nowrap;
            overflow: hidden;
        }
        .dossier__cmd .prompt { color: var(--mint); }
        .dossier__cmd .cmd { overflow: hidden; text-overflow: ellipsis; }
        .cmd-cursor {
            display: inline-block;
            width: 5px;
            height: 10px;
            background: var(--mint);
            animation: blink-hard 1.1s steps(1) infinite;
        }

        .logout-form { margin: 0; }
        .logout-btn {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            min-height: 45px;
            padding: 0 14px 0 15px;
            border: 1px solid rgba(255, 61, 139, .25);
            background: rgba(255, 61, 139, .04);
            color: #d79aaf;
            font-size: 9px;
            letter-spacing: .13em;
            cursor: pointer;
            transition: color .2s ease, border-color .2s ease, background .2s ease;
        }
        .logout-btn:hover {
            border-color: rgba(255, 61, 139, .55);
            background: rgba(255, 61, 139, .09);
            color: #ffd9e5;
        }
        .logout-btn:focus-visible { outline: 1px solid var(--magenta); outline-offset: 3px; }
        .logout-btn svg { opacity: .55; }

        .dossier__note {
            margin: 14px 0 0;
            color: #4e676e;
            font-size: 7px;
            line-height: 1.7;
            letter-spacing: .04em;
        }

        .fade-up {
            opacity: 0;
            animation: fade-up .8s cubic-bezier(.2,.75,.3,1) forwards;
        }
        .delay-1 { animation-delay: .12s; }
        .delay-2 { animation-delay: .24s; }
        .delay-3 { animation-delay: .38s; }
        .delay-4 { animation-delay: .52s; }

        @keyframes grid-drift {
            from { background-position: 0 0, 0 0; }
            to { background-position: 0 52px, 70px 0; }
        }
        @keyframes blink-soft {
            0%, 100% { opacity: 1; }
            50% { opacity: .3; }
        }
        @keyframes blink-hard {
            0%, 48% { opacity: 1; }
            49%, 100% { opacity: 0; }
        }
        @keyframes boot-in {
            from { opacity: 0; transform: translateY(3px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes title-cut-a {
            0%, 92%, 100% { opacity: 0; transform: translate(0, 0); }
            92.6% { opacity: .5; transform: translate(-3px, 1px); }
            93.4% { opacity: 0; }
            95.1% { opacity: .38; transform: translate(2px, -1px); }
            95.8% { opacity: 0; }
        }
        @keyframes title-cut-b {
            0%, 91%, 100% { opacity: 0; transform: translate(0, 0); }
            91.6% { opacity: .38; transform: translate(3px, 1px); }
            92.2% { opacity: 0; }
            94.3% { opacity: .3; transform: translate(-2px, 0); }
            94.8% { opacity: 0; }
        }
        @keyframes wave-scan {
            from { left: -1%; opacity: 0; }
            8%, 82% { opacity: .7; }
            to { left: 101%; opacity: 0; }
        }
        @keyframes orbit {
            to { transform: rotate(360deg); }
        }
        @keyframes fade-up {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ── Responsive ────────────────────────────────────────── */
        @media (max-width: 1180px) {
            .frame { width: min(1420px, calc(100% - 54px)); }
            .stage { grid-template-columns: minmax(0, 1.08fr) minmax(370px, .78fr); gap: 44px; }
            .net-status { display: none; }
            .hero-title { font-size: clamp(58px, 6.5vw, 88px); }
        }

        @media (max-width: 980px) {
            .frame { width: min(760px, calc(100% - 44px)); }
            .topbar { min-height: 72px; }
            .topbar__meta { gap: 16px; }
            .top-clock { display: none; }
            .mode-link { padding-left: 0; border-left: 0; }
            .stage {
                grid-template-columns: 1fr;
                gap: 40px;
                align-items: start;
                padding: 42px 0 48px;
            }
            .hero-title { font-size: clamp(58px, 11vw, 92px); }
            .hero-copy { max-width: 530px; font-size: 11px; }
            .signal-monitor, .readout { max-width: 100%; }
            .terminal { width: 100%; max-width: 560px; justify-self: center; }
            .terminal__body { padding: 29px 29px 25px; }
            .hero__ghost-index { left: -1%; font-size: 240px; }
            .stage--granted { gap: 48px; }
            .granted-title { font-size: clamp(70px, 15vw, 122px); }
            .dossier { justify-self: start; max-width: 560px; }
            .granted-halo { left: 40%; width: 85vw; }
            .footer { min-height: 62px; }
            .side-rail { display: none; }
            .cursor-glow { display: none; }
        }

        @media (max-width: 680px) {
            .frame { width: calc(100% - 32px); }
            .topbar { min-height: 64px; gap: 12px; }
            .brand { gap: 10px; }
            .brand__mark { width: 29px; height: 33px; }
            .brand__name { font-size: 13px; letter-spacing: .15em; }
            .brand__sub { font-size: 6px; letter-spacing: .17em; }
            .mode-link { gap: 7px; font-size: 7px; }
            .mode-link span { display: none; }
            .mode-link b { font-size: 8px; }
            .mode-link svg { width: 12px; height: 12px; }
            .stage { gap: 31px; padding: 31px 0 38px; }
            .hero__ghost-index { display: none; }
            .kicker { margin-bottom: 18px; font-size: 8px; letter-spacing: .17em; }
            .kicker::after { width: 25px; }
            .hero-title { font-size: clamp(48px, 14.2vw, 76px); line-height: .9; }
            .hero-copy { margin-top: 21px; padding-left: 13px; font-size: 10px; line-height: 1.85; }
            .signal-monitor,
            .readout { display: none; }
            .signal-monitor__head > span:last-child { display: none; }
            .waveform { height: 48px; }
            .readout { margin-top: 16px; }
            .readout b { font-size: 9px; }
            .readout li { padding-left: 11px; }
            .terminal__bar { padding: 0 13px; height: 40px; }
            .terminal__path { font-size: 8px; }
            .terminal__chip { font-size: 6px; }
            .terminal__body { padding: 23px 19px 20px; }
            .terminal-title { font-size: 23px; margin-top: 10px; }
            .terminal-title span { font-size: 6px; }
            .bootlog { margin-top: 16px; padding: 10px; font-size: 7px; }
            .rule { margin: 16px 0; }
            .field { margin-bottom: 14px; }
            .input-shell { min-height: 46px; }
            .input-shell input { height: 44px; font-size: 11px; }
            .submit-btn { min-height: 50px; }
            .footer { min-height: 51px; gap: 8px; font-size: 6px; letter-spacing: .07em; }
            .footer__mid { display: none; }
            .granted-title { font-size: clamp(58px, 18vw, 100px); }
            .granted-copy { margin-top: 23px; font-size: 10px; }
            .granted-meta { flex-wrap: wrap; gap: 12px; margin-top: 22px; font-size: 6px; }
            .dossier .terminal__body { padding: 20px 18px; }
            .dossier__status strong { font-size: 18px; }
            .granted__kicker { font-size: 7px; margin-bottom: 19px; }
            .dossier__cmd { font-size: 7px; }
        }

        @media (max-height: 820px) and (min-width: 981px) {
            .stage { padding: 28px 0; }
            .topbar { min-height: 72px; }
            .footer { min-height: 50px; }
            .signal-monitor { margin-top: 25px; }
            .hero-copy { margin-top: 22px; }
            .terminal__body { padding: 24px 27px 21px; }
            .bootlog { margin-top: 15px; padding: 10px 12px; }
            .rule { margin: 15px 0; }
            .terminal-title { margin-top: 9px; }
            .field { margin-bottom: 13px; }
            .terminal-footnote { margin-top: 13px; }
            .hero-title { font-size: clamp(58px, 5.8vw, 88px); }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: .001ms !important;
                animation-iteration-count: 1 !important;
                scroll-behavior: auto !important;
                transition-duration: .001ms !important;
            }
            .bootlog p, .fade-up { opacity: 1; }
            .waveform__scan { display: none; }
        }
    </style>
</head>
<body class="<?= $isAuthed ? 'is-authed' : 'is-locked' ?>" data-mode="index1">
    <a class="skip-link" href="#access-panel">Skip to access terminal</a>
    <canvas id="matrix" aria-hidden="true"></canvas>
    <div class="ambient-grid" aria-hidden="true"></div>
    <div class="glow-orb glow-orb--mint" aria-hidden="true"></div>
    <div class="glow-orb glow-orb--magenta" aria-hidden="true"></div>
    <div class="cursor-glow" id="cursorGlow" aria-hidden="true"></div>
    <div class="noise" aria-hidden="true"></div>

    <div class="frame">
        <header class="topbar">
            <a class="brand" href="index1.php" aria-label="GHOSTNET BLACKSITE home">
                <svg class="brand__mark" viewBox="0 0 36 40" fill="none" aria-hidden="true">
                    <path d="M18 1 L34 10 V30 L18 39 L2 30 V10 Z" stroke="currentColor" stroke-opacity=".55"/>
                    <path d="M18 7 L28.5 13 V26 L18 32 L7.5 26 V13 Z" fill="rgba(34,246,210,.08)" stroke="#74ffe6"/>
                    <path d="M13 20 H23 M18 15 V25" stroke="#74ffe6" stroke-width="1.2"/>
                </svg>
                <span>
                    <span class="brand__name">GHOST<em>NET</em></span>
                    <span class="brand__sub">BLACKSITE // SECURE SYSTEMS</span>
                </span>
            </a>

            <div class="topbar__meta">
                <span class="net-status"><i class="status-dot"></i> NETWORK OPERATIONAL</span>
                <span class="top-clock">
                    <strong data-clock>00:00:00</strong>
                    <small>UTC+08</small>
                </span>
                <a class="mode-link" href="index2.php" aria-label="Switch to Helix interface, style 02">
                    <span>STYLE</span>
                    <b>02 / HELIX</b>
                    <svg width="13" height="13" viewBox="0 0 13 13" fill="none" aria-hidden="true">
                        <path d="M3 10L10 3M10 3H4.5M10 3V8.5" stroke="currentColor" stroke-width="1.1"/>
                    </svg>
                </a>
            </div>
        </header>

        <?php if ($isAuthed): ?>
        <main class="stage stage--granted">
            <div class="granted-halo" aria-hidden="true"></div>
            <section class="granted" aria-labelledby="granted-title">
                <div class="granted__kicker fade-up">Authentication complete · session active</div>
                <h1 class="granted-title fade-up delay-1" id="granted-title">
                    <span>ACCESS</span>
                    <span class="outline-text">GRANTED<span class="title-dot">.</span></span>
                </h1>
                <p class="granted-copy fade-up delay-2">
                    The grid accepted your signal. Welcome back, operator
                    <strong>@<?= p1e($sessionUser) ?></strong>. Your clearance is live and
                    the perimeter has been lowered.
                </p>
                <div class="granted-meta fade-up delay-3">
                    <span><i></i> ZERO-TRUST CHANNEL</span>
                    <span><i></i> TRACE DISABLED</span>
                    <span><i></i> NODE 07</span>
                </div>
            </section>

            <section class="terminal dossier fade-up delay-2" id="access-panel" aria-label="Active session details">
                <span class="corner corner--tl" aria-hidden="true"></span>
                <span class="corner corner--tr" aria-hidden="true"></span>
                <span class="corner corner--bl" aria-hidden="true"></span>
                <span class="corner corner--br" aria-hidden="true"></span>
                <div class="terminal__bar">
                    <span class="window-dots" aria-hidden="true"><i></i><i></i><i></i></span>
                    <span class="terminal__path">
                        <svg width="10" height="11" viewBox="0 0 10 11" fill="none" aria-hidden="true"><rect x="1" y="4.5" width="8" height="6" stroke="currentColor"/><path d="M3 4.5V3a2 2 0 0 1 4 0v1.5" stroke="currentColor"/></svg>
                        <span>~/session/dossier</span>
                    </span>
                    <span class="terminal__chip">ACTIVE</span>
                </div>
                <div class="terminal__body">
                    <div class="dossier__status">
                        <span class="dossier__check">
                            <svg width="19" height="19" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10.5l4 4L16 5.5" stroke="currentColor" stroke-width="1.4"/></svg>
                        </span>
                        <span>
                            <small>AUTHENTICATION</small>
                            <strong>IDENTITY VERIFIED</strong>
                        </span>
                        <span class="live-chip">LIVE</span>
                    </div>

                    <dl class="dossier__rows">
                        <div class="dossier__row"><dt>OPERATOR</dt><dd class="accent">@<?= p1e($sessionUser) ?></dd></div>
                        <div class="dossier__row"><dt>CLEARANCE</dt><dd><?= p1e($clearance) ?></dd></div>
                        <div class="dossier__row"><dt>SESSION</dt><dd><?= p1e($sessionCode) ?></dd></div>
                        <div class="dossier__row"><dt>INGRESS</dt><dd><?= p1e($sessionTime) ?> CST</dd></div>
                        <div class="dossier__row"><dt>CIPHER</dt><dd>QUANTUM-AES / 512</dd></div>
                        <div class="dossier__row"><dt>STATUS</dt><dd class="accent">PERIMETER LOWERED</dd></div>
                    </dl>

                    <div class="dossier__cmd" aria-hidden="true">
                        <span class="prompt">ghost@blacksite:~$</span>
                        <span class="cmd">identity --verify</span>
                        <span class="cmd-cursor"></span>
                    </div>

                    <form class="logout-form" method="post" action="index1.php">
                        <input type="hidden" name="csrf" value="<?= p1e($csrf) ?>">
                        <input type="hidden" name="action" value="logout">
                        <button class="logout-btn" type="submit">
                            TERMINATE SESSION
                            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true">
                                <path d="M5 2H2.5v10H5M8.5 4.5L11 7l-2.5 2.5M11 7H5.2" stroke="currentColor" stroke-width="1.1"/>
                            </svg>
                        </button>
                    </form>
                    <p class="dossier__note">ALL TRANSMISSIONS ARE ENCRYPTED END-TO-END. THIS TERMINAL LEAVES NO TRACE.</p>
                </div>
            </section>
        </main>
        <?php else: ?>
        <main class="stage">
            <section class="hero" aria-labelledby="hero-title">
                <div class="hero__ghost-index" aria-hidden="true">07</div>
                <div class="kicker"><span class="kicker__blink" aria-hidden="true"></span> Restricted access · Node 07</div>
                <h1 class="hero-title" id="hero-title">
                    <span>ENTER THE</span>
                    <span class="indent title-glitch outline-text" data-text="BLACKSITE.">BLACKSITE<span class="title-dot">.</span></span>
                </h1>
                <p class="hero-copy">
                    You are at the edge of the visible network. Beyond this line,
                    signals travel without names and nothing is <strong>quite what it seems.</strong>
                    Present your credentials to step inside.
                </p>

                <div class="signal-monitor" aria-hidden="true">
                    <div class="signal-monitor__head">
                        <span class="mono-label"><i></i> SIGNAL TRACE / LIVE</span>
                        <span>CH-09 // 48.2 kHz</span>
                    </div>
                    <div class="waveform">
                        <svg viewBox="0 0 560 64" preserveAspectRatio="none">
                            <path class="wave-ghost" d="M0 37 L30 37 L34 34 L38 37 L62 37 L66 31 L70 37 L104 37 L108 40 L112 37 L148 37 L153 28 L158 37 L190 37 L194 33 L198 37 L230 37 L235 45 L240 37 L272 37 L278 18 L284 37 L316 37 L320 32 L324 37 L352 37 L357 48 L362 37 L396 37 L401 24 L406 37 L438 37 L442 35 L446 37 L480 37 L486 42 L492 37 L524 37 L528 30 L532 37 L560 37"/>
                            <path class="wave-line" d="M0 35 L28 35 L32 31 L36 35 L57 35 L62 40 L67 35 L93 35 L98 27 L103 35 L132 35 L138 35 L143 22 L148 35 L181 35 L186 39 L191 35 L224 35 L229 28 L234 35 L265 35 L270 17 L275 35 L304 35 L309 41 L314 35 L347 35 L352 32 L357 35 L389 35 L394 25 L399 35 L432 35 L437 38 L442 35 L475 35 L480 44 L485 35 L518 35 L523 30 L528 35 L560 35"/>
                        </svg>
                        <span class="waveform__scan"></span>
                        <span class="waveform__value">98.2<small>%</small></span>
                    </div>
                    <div class="signal-monitor__foot">
                        <span>31.2304° N / 121.4737° E</span>
                        <span class="ok">LINK STABLE</span>
                    </div>
                </div>

                <ul class="readout" aria-label="Network readout">
                    <li><span>LATENCY</span><b>12.4<small>MS</small></b></li>
                    <li><span>ENCRYPTION</span><b>512<small>BIT</small></b></li>
                    <li><span>ACTIVE NODES</span><b>1,204</b></li>
                </ul>
            </section>

            <section class="terminal" id="access-panel" aria-labelledby="terminal-title">
                <span class="corner corner--tl" aria-hidden="true"></span>
                <span class="corner corner--tr" aria-hidden="true"></span>
                <span class="corner corner--bl" aria-hidden="true"></span>
                <span class="corner corner--br" aria-hidden="true"></span>
                <div class="terminal__bar">
                    <span class="window-dots" aria-hidden="true"><i></i><i></i><i></i></span>
                    <span class="terminal__path">
                        <svg width="10" height="11" viewBox="0 0 10 11" fill="none" aria-hidden="true"><rect x="1" y="4.5" width="8" height="6" stroke="currentColor"/><path d="M3 4.5V3a2 2 0 0 1 4 0v1.5" stroke="currentColor"/></svg>
                        <span>~/auth/session_07</span>
                    </span>
                    <span class="terminal__chip">ENCRYPTED</span>
                </div>

                <div class="terminal__body">
                    <div class="terminal__watermark" aria-hidden="true">07</div>
                    <div class="terminal__eyebrow">
                        <span><span class="accent">//</span> IDENTITY CHECK</span>
                        <span>NODE // 0x7F</span>
                    </div>
                    <h2 class="terminal-title" id="terminal-title">
                        AUTHORIZE
                        <span>SECURE CONSOLE</span>
                    </h2>
                    <p class="terminal-sub">One identity. One key. No second chances.</p>

                    <div class="bootlog" aria-label="Secure channel diagnostics">
                        <p><span>01</span> OPENING SECURE SOCKET <span class="dots"></span> <span class="ok-badge">[ OK ]</span></p>
                        <p><span>02</span> NODE SIGNATURE VERIFIED <span class="dots"></span> <span class="ok-badge">[ OK ]</span></p>
                        <p class="awaiting"><span>03</span> AWAITING OPERATOR <span class="await-mark" aria-hidden="true"></span></p>
                    </div>

                    <?php if ($errorTitle !== ''): ?>
                    <div class="auth-alert" role="alert" aria-live="assertive">
                        <span class="auth-alert__icon" aria-hidden="true">!</span>
                        <span>
                            <strong><?= p1e($errorTitle) ?> <code>// <?= p1e($errorCode) ?></code></strong>
                            <span><?= p1e($errorMsg) ?></span>
                            <?php if ($lockRemaining > 0): ?>
                                <span> Retry window: <span class="lock-count" data-countdown><?= (int) $lockRemaining ?>s</span></span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <?php endif; ?>

                    <div class="rule" aria-hidden="true">CREDENTIAL UPLINK</div>

                    <form method="post" action="index1.php" novalidate>
                        <input type="hidden" name="csrf" value="<?= p1e($csrf) ?>">

                        <div class="field">
                            <div class="field__meta">
                                <label for="operator-id"><span class="field__index">[01]</span> OPERATOR ID</label>
                                <span class="field__hint">REQUIRED</span>
                            </div>
                            <div class="input-shell<?= ($errorCode !== '' && $fieldUser === '') ? ' is-invalid' : '' ?>">
                                <span class="input-shell__glyph" aria-hidden="true">&gt;_</span>
                                <input
                                    id="operator-id"
                                    name="username"
                                    type="text"
                                    value="<?= p1e($fieldUser) ?>"
                                    placeholder="enter.operator.id"
                                    autocomplete="username"
                                    autocapitalize="none"
                                    spellcheck="false"
                                    maxlength="64"
                                    required
                                    aria-invalid="<?= ($errorCode === '401' || $errorCode === '422') ? 'true' : 'false' ?>"
                                    <?= $lockRemaining > 0 ? 'disabled' : '' ?>
                                    <?= $fieldUser === '' && $lockRemaining === 0 ? 'data-autofocus="true"' : '' ?>
                                >
                                <span class="key-hint" aria-hidden="true">IDENT</span>
                            </div>
                        </div>

                        <div class="field">
                            <div class="field__meta">
                                <label for="access-key"><span class="field__index">[02]</span> ACCESS KEY</label>
                                <span class="field__hint">CASE SENSITIVE</span>
                            </div>
                            <div class="input-shell<?= ($errorCode === '401' || $errorCode === '422') ? ' is-invalid' : '' ?>">
                                <span class="input-shell__glyph" aria-hidden="true">&gt;_</span>
                                <input
                                    id="access-key"
                                    name="password"
                                    type="password"
                                    placeholder="••••••••••••"
                                    autocomplete="current-password"
                                    maxlength="128"
                                    required
                                    aria-invalid="<?= ($errorCode === '401' || $errorCode === '422') ? 'true' : 'false' ?>"
                                    <?= $lockRemaining > 0 ? 'disabled' : '' ?>
                                    <?= $fieldUser !== '' && $lockRemaining === 0 ? 'data-autofocus="true"' : '' ?>
                                >
                                <button class="reveal-btn" type="button" aria-pressed="false" aria-label="Show access key">
                                    <svg class="eye-on" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M1.5 8s2.2-4 6.5-4 6.5 4 6.5 4-2.2 4-6.5 4S1.5 8 1.5 8Z" stroke="currentColor"/><circle cx="8" cy="8" r="1.8" stroke="currentColor"/></svg>
                                    <svg class="eye-off" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M1.5 8s2.2-4 6.5-4 6.5 4 6.5 4-2.2 4-6.5 4S1.5 8 1.5 8Z" stroke="currentColor"/><circle cx="8" cy="8" r="1.8" stroke="currentColor"/><path d="M2 14 14 2" stroke="currentColor"/></svg>
                                    <span>SHOW</span>
                                </button>
                            </div>
                        </div>

                        <div class="form-meta">
                            <span class="caps-warning" id="capsWarning" aria-live="polite">
                                <svg width="10" height="10" viewBox="0 0 10 10" fill="none" aria-hidden="true"><path d="M5 1 1 7h8L5 1Z" stroke="currentColor"/><path d="M5 4v1.6M5 7.4v.4" stroke="currentColor"/></svg>
                                CAPS LOCK ACTIVE
                            </span>
                            <span class="form-meta__secure">
                                <svg width="9" height="10" viewBox="0 0 9 10" fill="none" aria-hidden="true"><rect x=".5" y="4.5" width="8" height="5" stroke="currentColor"/><path d="M2 4.5V3a2.5 2.5 0 0 1 5 0v1.5" stroke="currentColor"/></svg>
                                AES-512 / ZERO-TRUST
                            </span>
                        </div>

                        <button class="submit-btn" type="submit" <?= $lockRemaining > 0 ? 'disabled' : '' ?>>
                            <span class="submit-btn__label">
                                ESTABLISH UPLINK
                                <small>AUTHENTICATE // EXECUTE</small>
                            </span>
                            <span class="submit-btn__arrow" aria-hidden="true">
                                <svg width="17" height="14" viewBox="0 0 17 14" fill="none"><path d="M1 7h14M10 2l5 5-5 5" stroke="currentColor" stroke-width="1.2"/></svg>
                            </span>
                        </button>
                    </form>

                    <p class="terminal-footnote">
                        <svg width="10" height="12" viewBox="0 0 10 12" fill="none" aria-hidden="true"><path d="M1 5h8v6H1V5Z" stroke="currentColor"/><path d="M2.5 5V3.5a2.5 2.5 0 0 1 5 0V5" stroke="currentColor"/></svg>
                        <span><b>End-to-end encrypted.</b> Session metadata is wiped on exit. Unauthorized access is logged and traced.</span>
                    </p>
                </div>
            </section>
        </main>
        <?php endif; ?>

        <footer class="footer">
            <span class="footer__sig"><i></i> © <?= date('Y') ?> GHOSTNET SYSTEMS</span>
            <span class="footer__mid">NO LOGS · NO TRACE · NO EXCUSES</span>
            <span><kbd>TAB</kbd> NAVIGATE &nbsp; <kbd>ENTER</kbd> EXECUTE</span>
        </footer>
    </div>

    <div class="side-rail" aria-hidden="true">
        <span>31.2304° N — 121.4737° E</span>
        <span></span>
        <span>BUILD 2.7.1 / 2026</span>
    </div>

    <script>
        (() => {
            'use strict';

            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const $ = (selector, root = document) => root.querySelector(selector);
            const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

            // Live clock — Asia/Shanghai
            const clock = $('[data-clock]');
            const clockFormatter = new Intl.DateTimeFormat('en-GB', {
                timeZone: 'Asia/Shanghai',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            });
            const paintClock = () => {
                if (clock) clock.textContent = clockFormatter.format(new Date());
            };
            paintClock();
            window.setInterval(paintClock, 1000);

            // Focus the first field on desktop only — never force a mobile scroll jump.
            const autoFocusTarget = $('[data-autofocus]');
            if (autoFocusTarget && window.matchMedia('(min-width: 981px) and (hover: hover) and (pointer: fine)').matches) {
                window.setTimeout(() => {
                    if (document.activeElement === document.body) {
                        autoFocusTarget.focus({ preventScroll: true });
                    }
                }, 220);
            }

            // Pointer glow
            if (!reduceMotion && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
                const glow = $('#cursorGlow');
                let pointerX = window.innerWidth * .78;
                let pointerY = window.innerHeight * .28;
                let queued = false;

                document.addEventListener('pointermove', (event) => {
                    pointerX = event.clientX;
                    pointerY = event.clientY;
                    document.body.classList.add('has-pointer');
                    if (!queued) {
                        queued = true;
                        window.requestAnimationFrame(() => {
                            if (glow) glow.style.transform = `translate3d(${pointerX - 260}px, ${pointerY - 260}px, 0)`;
                            queued = false;
                        });
                    }
                }, { passive: true });
            }

            // Password visibility
            const passwordInput = $('#access-key');
            const revealButton = $('.reveal-btn');
            if (passwordInput && revealButton) {
                revealButton.addEventListener('click', () => {
                    const isShown = passwordInput.type === 'text';
                    passwordInput.type = isShown ? 'password' : 'text';
                    revealButton.setAttribute('aria-pressed', String(!isShown));
                    revealButton.setAttribute('aria-label', isShown ? 'Show access key' : 'Hide access key');
                    const label = $('span', revealButton);
                    if (label) label.textContent = isShown ? 'SHOW' : 'HIDE';
                    passwordInput.focus({ preventScroll: true });
                });
            }

            // Caps lock awareness
            const capsWarning = $('#capsWarning');
            const setCaps = (event) => {
                if (!capsWarning) return;
                const on = typeof event.getModifierState === 'function' && event.getModifierState('CapsLock');
                capsWarning.classList.toggle('is-active', Boolean(on));
            };
            if (passwordInput) {
                passwordInput.addEventListener('keydown', setCaps);
                passwordInput.addEventListener('keyup', setCaps);
                passwordInput.addEventListener('blur', () => capsWarning && capsWarning.classList.remove('is-active'));
            }

            // Countdown for the lockout window
            const countdown = $('[data-countdown]');
            if (countdown) {
                let seconds = parseInt(countdown.textContent, 10) || 0;
                const timer = window.setInterval(() => {
                    seconds -= 1;
                    if (seconds <= 0) {
                        window.clearInterval(timer);
                        countdown.textContent = '0s';
                        window.setTimeout(() => window.location.reload(), 450);
                        return;
                    }
                    countdown.textContent = seconds + 's';
                }, 1000);
            }

            // Small shake on rejected credentials
            const terminal = $('.terminal');
            if (terminal && <?= $errorCode === '401' || $errorCode === '422' ? 'true' : 'false' ?>) {
                terminal.animate(
                    [
                        { transform: 'translateX(0)' },
                        { transform: 'translateX(-4px)' },
                        { transform: 'translateX(4px)' },
                        { transform: 'translateX(-2px)' },
                        { transform: 'translateX(0)' }
                    ],
                    { duration: 300, easing: 'ease-out' }
                );
            }

            // Matrix rain — intentionally sparse
            const canvas = $('#matrix');
            if (canvas && !reduceMotion) {
                const context = canvas.getContext('2d');
                const glyphs = '01<>/\\[]{}#+*=';
                let columns = 0;
                let drops = [];
                let fontsize = 13;
                let width = 0;
                let height = 0;
                let lastDraw = 0;
                let frame = 0;

                const resize = () => {
                    const ratio = Math.min(window.devicePixelRatio || 1, 1.5);
                    width = window.innerWidth;
                    height = window.innerHeight;
                    canvas.width = Math.floor(width * ratio);
                    canvas.height = Math.floor(height * ratio);
                    canvas.style.width = width + 'px';
                    canvas.style.height = height + 'px';
                    context.setTransform(ratio, 0, 0, ratio, 0, 0);
                    fontsize = width < 700 ? 12 : 14;
                    columns = Math.ceil(width / (fontsize * 1.65));
                    drops = Array.from({ length: columns }, () => Math.random() * -40);
                    context.font = `400 ${fontsize}px "IBM Plex Mono", monospace`;
                    context.textAlign = 'center';
                };

                const draw = (time) => {
                    frame = window.requestAnimationFrame(draw);
                    if (time - lastDraw < 75 || document.hidden) return;
                    lastDraw = time;

                    context.fillStyle = 'rgba(4, 9, 12, .12)';
                    context.fillRect(0, 0, width, height);

                    for (let i = 0; i < columns; i++) {
                        const char = glyphs[Math.floor(Math.random() * glyphs.length)];
                        const x = i * fontsize * 1.65 + fontsize;
                        const y = drops[i] * fontsize;
                        const alpha = Math.random() * .07 + .025;
                        context.fillStyle = `rgba(74, 255, 220, ${alpha})`;
                        context.fillText(char, x, y);

                        if (Math.random() > .982) {
                            context.fillStyle = 'rgba(180, 255, 242, .2)';
                            context.fillText(char, x, y);
                        }

                        if (y > height && Math.random() > .972) drops[i] = 0;
                        drops[i] += .55;
                    }
                };

                resize();
                window.addEventListener('resize', resize, { passive: true });
                frame = window.requestAnimationFrame(draw);

                document.addEventListener('visibilitychange', () => {
                    if (document.hidden) window.cancelAnimationFrame(frame);
                    else frame = window.requestAnimationFrame(draw);
                });
            }
        })();
    </script>
</body>
</html>
