<?php
declare(strict_types=1);

/*
 * ─────────────────────────────────────────────────────────────
 *  HELIX // IDENTITY PROTOCOL — STYLE 02
 *  Demo credentials
 *  ├─ Operator handle : helix
 *  └─ Passphrase      : acidvault02
 *
 *  This is a front-end demo. Credentials are intentionally
 *  hardcoded; do not use this authentication approach in
 *  production.
 * ─────────────────────────────────────────────────────────────
 */

date_default_timezone_set('Asia/Shanghai');

const P2_USER         = 'helix';
const P2_PASS         = 'acidvault02';
const P2_MAX_ATTEMPTS = 5;
const P2_LOCK_SECONDS = 30;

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

function p2e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['p2_csrf'])) {
    $_SESSION['p2_csrf'] = bin2hex(random_bytes(24));
}
$csrf = (string) $_SESSION['p2_csrf'];

$isAuthed = isset($_SESSION['p2_auth']) && is_array($_SESSION['p2_auth']);
$auth     = $isAuthed ? $_SESSION['p2_auth'] : [];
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
    header('Location: index2.php');
    exit;
}

$attempts      = (int) ($_SESSION['p2_attempts'] ?? 0);
$lockUntil     = (int) ($_SESSION['p2_lock_until'] ?? 0);
$lockRemaining = max(0, $lockUntil - time());
if ($lockUntil > 0 && $lockRemaining === 0) {
    unset($_SESSION['p2_lock_until']);
    $_SESSION['p2_attempts'] = 0;
    $attempts = 0;
}

$errorTitle = '';
$errorMsg   = '';
$errorCode  = '';
$fieldUser  = $isAuthed ? (string) ($auth['user'] ?? P2_USER) : '';

// ── Login ────────────────────────────────────────────────────
if (!$isAuthed && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $fieldUser = trim((string) ($_POST['username'] ?? ''));
    $password  = (string) ($_POST['password'] ?? '');

    if ($lockRemaining > 0) {
        $errorCode  = '423';
        $errorTitle = 'VAULT SEALED';
        $errorMsg   = 'Too many failed attempts. The countermeasure is cooling down.';
    } elseif (!$csrfOk) {
        $errorCode  = '400';
        $errorTitle = 'HANDSHAKE EXPIRED';
        $errorMsg   = 'The challenge token is no longer valid. Reload and try again.';
    } elseif ($fieldUser === '' || $password === '') {
        $errorCode  = '422';
        $errorTitle = 'FIELDS LEFT OPEN';
        $errorMsg   = 'An operator handle and passphrase are both required.';
    } elseif (hash_equals(P2_USER, $fieldUser) && hash_equals(P2_PASS, $password)) {
        $_SESSION['p2_attempts'] = 0;
        unset($_SESSION['p2_lock_until']);
        session_regenerate_id(true);
        $_SESSION['p2_auth'] = [
            'user'      => P2_USER,
            'at'        => time(),
            'session'   => 'HX-' . strtoupper(bin2hex(random_bytes(3))),
            'clearance' => 'LEVEL 04',
        ];
        header('Location: index2.php');
        exit;
    } else {
        $attempts++;
        $_SESSION['p2_attempts'] = $attempts;
        $errorCode  = '401';
        $errorTitle = 'IDENTITY REJECTED';
        $errorMsg   = 'The lattice does not recognise that signal.';

        if ($attempts >= P2_MAX_ATTEMPTS) {
            $lockUntil = time() + P2_LOCK_SECONDS;
            $_SESSION['p2_lock_until'] = $lockUntil;
            $lockRemaining = P2_LOCK_SECONDS;
            $errorCode  = '423';
            $errorTitle = 'VAULT SEALED';
            $errorMsg   = 'Five failed signals. Access has been frozen.';
        } else {
            $left = P2_MAX_ATTEMPTS - $attempts;
            $errorMsg .= ' ' . $left . ' attempt' . ($left === 1 ? '' : 's') . ' left before the vault seals.';
        }
    }
}

if ($lockRemaining > 0 && $errorTitle === '') {
    $errorCode  = '423';
    $errorTitle = 'VAULT SEALED';
    $errorMsg   = 'Too many failed attempts. The countermeasure is cooling down.';
}

if ($errorCode !== '' && !$isAuthed) {
    http_response_code((int) $errorCode);
}

$sessionTime = $isAuthed
    ? date('d M Y · H:i', (int) ($auth['at'] ?? time()))
    : '';
$sessionUser = $isAuthed ? (string) ($auth['user'] ?? P2_USER) : '';
$sessionCode = $isAuthed ? (string) ($auth['session'] ?? 'HX-000000') : '';
$clearance   = $isAuthed ? (string) ($auth['clearance'] ?? 'LEVEL 04') : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#e8e5d9">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAzMiAzMiI+PHJlY3Qgd2lkdGg9IjMyIiBoZWlnaHQ9IjMyIiBmaWxsPSIjY2NmZjFkIi8+PHBhdGggZD0iTTE2IDV2MjJNNSAxNmgyMk04LjMgOC4zbDE1LjQgMTUuNE0yMy43IDguM0w4LjMgMjMuNyIgc3Ryb2tlPSIjMGEwYTA5IiBzdHJva2Utd2lkdGg9IjEuNiIvPjxjaXJjbGUgY3g9IjE2IiBjeT0iMTYiIHI9IjQiIGZpbGw9Im5vbmUiIHN0cm9rZT0iIzBhMGEwOSIgc3Ryb2tlLXdpZHRoPSIxLjYiLz48L3N2Zz4=">
    <title>HELIX // Identity Protocol — Secure Entry</title>
    <meta name="description" content="Decrypt your identity at the HELIX closed-loop access terminal.">
    <link rel="preload" href="assets/fonts/archivo-black-400.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="assets/fonts/space-mono-400.woff2" as="font" type="font/woff2" crossorigin>
    <style>
        @font-face {
            font-family: 'Archivo Black';
            src: url('assets/fonts/archivo-black-400.woff2') format('woff2');
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: 'Space Mono';
            src: url('assets/fonts/space-mono-400.woff2') format('woff2');
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: 'Space Mono';
            src: url('assets/fonts/space-mono-700.woff2') format('woff2');
            font-weight: 700;
            font-style: normal;
            font-display: swap;
        }

        :root {
            --paper: #e8e5d9;
            --paper-hi: #f3f0e5;
            --ink: #0a0a09;
            --ink-soft: #151513;
            --acid: #ccff1d;
            --acid-deep: #aee800;
            --signal: #ff5a36;
            --muted: #6c6a60;
            --line: rgba(10, 10, 9, .19);
            --line-strong: rgba(10, 10, 9, .52);
            --line-light: rgba(232, 229, 217, .17);
            --display: 'Archivo Black', 'Arial Black', Impact, sans-serif;
            --mono: 'Space Mono', 'Cascadia Mono', 'Consolas', monospace;
        }

        * { box-sizing: border-box; }

        html {
            background: var(--ink);
            scrollbar-color: var(--acid) var(--ink);
            scrollbar-width: thin;
        }
        ::-webkit-scrollbar { width: 9px; height: 9px; }
        ::-webkit-scrollbar-track { background: var(--ink); }
        ::-webkit-scrollbar-thumb {
            background: var(--acid);
            border: 2px solid var(--ink);
        }

        body {
            margin: 0;
            min-width: 320px;
            min-height: 100vh;
            min-height: 100svh;
            color: var(--ink);
            background: var(--paper);
            font-family: var(--mono);
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        ::selection { color: var(--acid); background: var(--ink); }

        a { color: inherit; }
        button, input { font: inherit; }
        button { color: inherit; }
        svg { display: block; }

        .skip-link {
            position: fixed;
            top: 10px;
            left: 10px;
            z-index: 200;
            padding: 11px 15px;
            color: var(--acid);
            background: var(--ink);
            border: 1px solid var(--acid);
            font-size: 10px;
            letter-spacing: .08em;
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

        .grain {
            position: fixed;
            inset: 0;
            z-index: 100;
            pointer-events: none;
            opacity: .045;
            mix-blend-mode: multiply;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='g'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.82' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23g)' opacity='.8'/%3E%3C/svg%3E");
        }

        .site {
            position: relative;
            z-index: 1;
            min-height: 100vh;
            min-height: 100svh;
            display: flex;
            flex-direction: column;
        }

        /* ── Header ───────────────────────────────────────────── */
        .topbar {
            position: relative;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            min-height: 78px;
            padding: 0 clamp(20px, 3.4vw, 54px);
            border-bottom: 1px solid var(--ink);
            background: rgba(232, 229, 217, .84);
            backdrop-filter: blur(9px);
            -webkit-backdrop-filter: blur(9px);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 13px;
            min-width: 0;
            text-decoration: none;
        }
        .brand__mark {
            display: grid;
            place-items: center;
            width: 40px;
            height: 40px;
            flex: 0 0 auto;
            color: var(--acid);
            background: var(--ink);
            transition: transform .5s cubic-bezier(.2,.8,.2,1), background .2s ease;
        }
        .brand:hover .brand__mark { transform: rotate(90deg); background: #181816; }
        .brand__word {
            font-family: var(--display);
            font-size: 23px;
            font-weight: 400;
            line-height: .8;
            letter-spacing: -.035em;
        }
        .brand__word sup {
            position: relative;
            top: -.65em;
            margin-left: 2px;
            font-family: var(--mono);
            font-size: 7px;
            font-weight: 400;
            letter-spacing: 0;
        }
        .brand__descriptor {
            margin-left: 4px;
            padding-left: 15px;
            border-left: 1px solid var(--line);
            color: var(--muted);
            font-size: 7px;
            line-height: 1.6;
            letter-spacing: .11em;
            text-transform: uppercase;
        }

        .topbar__meta {
            display: flex;
            align-items: center;
            gap: clamp(16px, 2.7vw, 34px);
            min-width: 0;
        }
        .system-status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #4f4d45;
            font-size: 7px;
            letter-spacing: .14em;
            white-space: nowrap;
        }
        .system-status i {
            width: 7px;
            height: 7px;
            background: var(--acid);
            border: 1px solid var(--ink);
            box-shadow: 0 0 0 2px rgba(204, 255, 29, .22);
            animation: pulse-square 3s ease-in-out infinite;
        }

        .top-clock {
            display: flex;
            align-items: baseline;
            gap: 8px;
            white-space: nowrap;
        }
        .top-clock strong {
            font-size: 10px;
            font-weight: 400;
            letter-spacing: .08em;
            font-variant-numeric: tabular-nums;
        }
        .top-clock small {
            color: var(--muted);
            font-size: 6px;
            letter-spacing: .1em;
        }

        .switch-link {
            display: inline-flex;
            align-items: center;
            gap: 11px;
            min-height: 35px;
            padding: 0 12px;
            border: 1px solid var(--ink);
            color: var(--ink);
            font-size: 7px;
            font-weight: 700;
            letter-spacing: .1em;
            text-decoration: none;
            white-space: nowrap;
            transition: color .2s ease, background .2s ease;
        }
        .switch-link svg { transition: transform .25s ease; }
        .switch-link:hover { color: var(--acid); background: var(--ink); }
        .switch-link:hover svg { transform: translate(2px, -2px); }
        .switch-link:focus-visible { outline: 2px solid var(--ink); outline-offset: 3px; }

        /* ── Main layout ──────────────────────────────────────── */
        .layout {
            flex: 1;
            display: grid;
            grid-template-columns: minmax(0, 1fr) clamp(440px, 34vw, 580px);
            min-height: 0;
        }

        .editorial {
            position: relative;
            isolation: isolate;
            display: flex;
            flex-direction: column;
            min-width: 0;
            padding: clamp(20px, 2.7vh, 32px) clamp(22px, 4.4vw, 70px) clamp(17px, 2.4vh, 28px);
            overflow: hidden;
            background:
                radial-gradient(ellipse at 12% 18%, rgba(255, 255, 255, .35), transparent 45%),
                var(--paper);
            transition: background .6s ease;
        }
        .editorial::before {
            content: "";
            position: absolute;
            inset: 0;
            z-index: -1;
            pointer-events: none;
            background-image:
                linear-gradient(90deg, rgba(10, 10, 9, .045) 1px, transparent 1px),
                linear-gradient(rgba(10, 10, 9, .03) 1px, transparent 1px);
            background-size: 25% 100%, 100% 64px;
            -webkit-mask-image: linear-gradient(to bottom, rgba(0,0,0,.8), transparent 92%);
            mask-image: linear-gradient(to bottom, rgba(0,0,0,.8), transparent 92%);
        }
        .editorial::after {
            content: "02";
            position: absolute;
            right: -1.8vw;
            bottom: -10%;
            z-index: -1;
            color: transparent;
            -webkit-text-stroke: 1px rgba(10, 10, 9, .075);
            font-family: var(--display);
            font-size: clamp(250px, 30vw, 520px);
            line-height: .8;
            letter-spacing: -.1em;
            pointer-events: none;
            user-select: none;
        }

        .editorial__meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--line);
            color: #5d5b52;
            font-size: 7px;
            letter-spacing: .14em;
            line-height: 1.5;
            text-transform: uppercase;
        }
        .editorial__meta span:nth-child(2) {
            color: var(--ink);
            font-weight: 700;
        }
        .meta-codes {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .meta-codes i {
            display: inline-block;
            width: 5px;
            height: 5px;
            background: var(--ink);
            border-radius: 50%;
        }

        .hero {
            position: relative;
            display: grid;
            grid-template-columns: minmax(0, 1fr) clamp(138px, 14vw, 218px);
            gap: clamp(14px, 2.4vw, 34px);
            align-items: start;
            padding-top: clamp(25px, 4.8vh, 53px);
        }
        .hero__eyebrow {
            display: flex;
            align-items: center;
            gap: 9px;
            margin: 0 0 clamp(14px, 2.2vh, 22px);
            color: #56544b;
            font-size: 7px;
            font-weight: 700;
            letter-spacing: .14em;
            line-height: 1.5;
            text-transform: uppercase;
        }
        .hero__eyebrow::before {
            content: "";
            width: 9px;
            height: 9px;
            flex: 0 0 auto;
            border: 1px solid var(--ink);
            border-radius: 50%;
            background: var(--acid);
            box-shadow: inset 0 0 0 2px var(--paper);
        }
        .hero__eyebrow em {
            color: var(--ink);
            font-style: normal;
            white-space: nowrap;
        }

        .mega {
            margin: 0;
            font-family: var(--display);
            font-size: clamp(62px, 7vw, 128px);
            font-weight: 400;
            line-height: .79;
            letter-spacing: -.072em;
            text-transform: uppercase;
            text-wrap: balance;
        }
        .mega span { display: block; }
        .mega .outline {
            color: transparent;
            -webkit-text-stroke: 2px var(--ink);
            letter-spacing: -.06em;
        }
        @supports not (-webkit-text-stroke: 1px #000) {
            .mega .outline { color: var(--ink); }
        }
        .mega .highlight {
            position: relative;
            display: inline-block;
            margin-top: .06em;
            padding: .01em .09em .035em .025em;
            background: var(--acid);
            box-shadow: .07em .07em 0 var(--ink);
            letter-spacing: -.075em;
            z-index: 1;
        }
        .mega sup {
            position: relative;
            top: -1.6em;
            margin-left: .05em;
            font-family: var(--mono);
            font-size: 9px;
            font-weight: 400;
            letter-spacing: 0;
            vertical-align: baseline;
        }

        .hero__sub {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-top: 17px;
            color: #68665b;
            font-size: 7px;
            letter-spacing: .12em;
            text-transform: uppercase;
        }
        .hero__sub::before {
            content: "";
            width: 23px;
            height: 1px;
            background: var(--ink);
        }

        .bio-badge {
            position: relative;
            display: grid;
            place-items: center;
            width: 100%;
            max-width: 218px;
            aspect-ratio: 1;
            margin-top: clamp(6px, 2.7vh, 28px);
            border: 1px solid var(--ink);
            border-radius: 50%;
            background: var(--acid);
            box-shadow: 7px 7px 0 rgba(10, 10, 9, .92);
            transition: transform .35s ease;
            transform: translate3d(0, 0, 0);
            will-change: transform;
        }
        .bio-badge::before {
            content: "";
            position: absolute;
            inset: 7px;
            border: 1px dashed rgba(10, 10, 9, .4);
            border-radius: 50%;
            animation: badge-spin 46s linear infinite reverse;
        }
        .bio-badge__rotor {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            animation: badge-spin 27s linear infinite;
        }
        .bio-badge__rotor text {
            fill: var(--ink);
            font-family: var(--mono);
            font-size: 7.3px;
            letter-spacing: 1.25px;
            text-transform: uppercase;
        }
        .bio-badge__core {
            position: relative;
            display: grid;
            place-items: center;
            width: 53%;
            aspect-ratio: 1;
            border-radius: 50%;
            color: var(--acid);
            background: var(--ink);
            box-shadow: 0 0 0 5px rgba(10, 10, 9, .1);
            overflow: hidden;
        }
        .bio-badge__core::after {
            content: "";
            position: absolute;
            left: 12%;
            right: 12%;
            top: 17%;
            height: 1px;
            background: rgba(204, 255, 29, .65);
            box-shadow: 0 0 8px rgba(204, 255, 29, .5);
            animation: bio-scan 3.6s cubic-bezier(.45,0,.55,1) infinite;
        }
        .bio-badge__core svg { width: 56%; height: auto; }
        .bio-badge__tag {
            position: absolute;
            bottom: -9px;
            left: 50%;
            z-index: 2;
            padding: 5px 8px;
            color: var(--paper);
            background: var(--ink);
            font-size: 5.5px;
            font-weight: 700;
            letter-spacing: .09em;
            line-height: 1;
            white-space: nowrap;
            transform: translateX(-50%) rotate(-3deg);
        }
        .bio-badge__tag b { color: var(--acid); font-weight: 400; }
        .bio-cross {
            position: absolute;
            width: 7px;
            height: 7px;
            color: var(--ink);
        }
        .bio-cross::before,
        .bio-cross::after {
            content: "";
            position: absolute;
            background: currentColor;
        }
        .bio-cross::before { top: 3px; left: 0; width: 7px; height: 1px; }
        .bio-cross::after { top: 0; left: 3px; width: 1px; height: 7px; }
        .bio-cross--a { top: -12px; left: 48%; }
        .bio-cross--b { bottom: 13%; left: -12px; }
        .bio-cross--c { top: 25%; right: -12px; }

        .manifesto {
            display: grid;
            grid-template-columns: 68px minmax(0, 1fr);
            gap: clamp(14px, 2vw, 28px);
            align-items: start;
            margin-top: clamp(26px, 4.6vh, 48px);
            padding-top: clamp(16px, 2.3vh, 23px);
            border-top: 1px solid var(--ink);
        }
        .manifesto__index {
            color: #5c5a51;
            font-size: 7px;
            line-height: 1.8;
            letter-spacing: .06em;
        }
        .manifesto__body p {
            max-width: 550px;
            margin: 0;
            color: #4f4d45;
            font-size: 10px;
            line-height: 1.85;
            letter-spacing: -.01em;
        }
        .manifesto__body p strong {
            color: var(--ink);
            font-weight: 700;
        }
        .manifesto__tags {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 15px;
        }
        .manifesto__tags span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 7px;
            border: 1px solid rgba(10, 10, 9, .28);
            color: #514f46;
            font-size: 6px;
            font-weight: 700;
            letter-spacing: .1em;
            line-height: 1;
            text-transform: uppercase;
        }
        .manifesto__tags span::before {
            content: "";
            width: 3px;
            height: 3px;
            background: var(--ink);
        }

        .editorial__bottom {
            position: relative;
            z-index: 1;
            margin-top: auto;
            padding-top: clamp(22px, 4vh, 42px);
        }
        .ticker {
            display: flex;
            align-items: center;
            height: 30px;
            margin: 0 calc(clamp(22px, 4.4vw, 70px) * -1);
            overflow: hidden;
            color: var(--ink);
            border-top: 1px solid var(--ink);
            border-bottom: 1px solid var(--ink);
            background: rgba(255, 255, 255, .13);
        }
        .ticker__track {
            display: flex;
            width: max-content;
            flex: 0 0 auto;
            animation: ticker-slide 28s linear infinite;
            will-change: transform;
        }
        .ticker__group {
            display: flex;
            align-items: center;
            flex: 0 0 auto;
        }
        .ticker__group span {
            display: inline-flex;
            align-items: center;
            gap: 16px;
            padding-left: 16px;
            font-size: 6.5px;
            font-weight: 700;
            letter-spacing: .14em;
            white-space: nowrap;
            text-transform: uppercase;
        }
        .ticker__group i {
            width: 4px;
            height: 4px;
            flex: 0 0 auto;
            background: var(--ink);
            border-radius: 50%;
        }

        .editorial__footline {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 22px;
            padding-top: 13px;
            color: #67655b;
            font-size: 6px;
            letter-spacing: .11em;
            line-height: 1.7;
            text-transform: uppercase;
        }
        .footline-left {
            display: flex;
            align-items: flex-end;
            gap: 12px;
        }
        .barcode {
            width: 88px;
            height: 20px;
            flex: 0 0 auto;
            background: repeating-linear-gradient(
                90deg,
                var(--ink) 0 1px,
                transparent 1px 3px,
                var(--ink) 3px 5px,
                transparent 5px 8px,
                var(--ink) 8px 9px,
                transparent 9px 12px
            );
            opacity: .85;
        }
        .footline-right {
            display: flex;
            align-items: center;
            gap: 14px;
            text-align: right;
        }
        .footline-right span:last-child { color: var(--ink); font-weight: 700; }

        /* ── Auth column ──────────────────────────────────────── */
        .auth-column {
            position: relative;
            isolation: isolate;
            display: flex;
            min-width: 0;
            padding: clamp(28px, 4.6vh, 54px) clamp(28px, 3.4vw, 55px);
            color: var(--paper);
            background:
                radial-gradient(ellipse at 110% 5%, rgba(204, 255, 29, .11), transparent 35%),
                radial-gradient(ellipse at -10% 100%, rgba(204, 255, 29, .055), transparent 40%),
                var(--ink);
            border-left: 1px solid var(--ink);
            overflow: hidden;
        }
        .auth-column::before {
            content: "";
            position: absolute;
            inset: 0;
            z-index: -1;
            pointer-events: none;
            background-image:
                linear-gradient(rgba(232, 229, 217, .035) 1px, transparent 1px),
                linear-gradient(90deg, rgba(232, 229, 217, .027) 1px, transparent 1px);
            background-size: 100% 58px, 58px 100%;
            -webkit-mask-image: linear-gradient(to bottom, #000, transparent 85%);
            mask-image: linear-gradient(to bottom, #000, transparent 85%);
        }
        .auth-watermark {
            position: absolute;
            top: -3%;
            right: -5%;
            z-index: -1;
            color: transparent;
            -webkit-text-stroke: 1px rgba(232, 229, 217, .055);
            font-family: var(--display);
            font-size: clamp(210px, 23vw, 380px);
            line-height: .8;
            letter-spacing: -.12em;
            pointer-events: none;
            user-select: none;
        }
        .auth-column::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            top: -2px;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(204, 255, 29, .85), transparent);
            animation: panel-scan 9s linear infinite;
            pointer-events: none;
            opacity: .45;
        }

        .auth-panel {
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            width: 100%;
            max-width: 468px;
            margin: auto;
        }

        .panel-topline {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--line-light);
            color: #8d8a7e;
            font-size: 6.5px;
            letter-spacing: .13em;
            line-height: 1.5;
            text-transform: uppercase;
        }
        .panel-topline .channel {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: var(--acid);
        }
        .channel::before {
            content: "";
            width: 4px;
            height: 4px;
            border-radius: 50%;
            background: var(--acid);
            box-shadow: 0 0 8px rgba(204, 255, 29, .8);
            animation: pulse-dot 2.6s ease-in-out infinite;
        }

        .steps {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            margin: clamp(20px, 3.2vh, 34px) 0 clamp(25px, 4vh, 43px);
        }
        .step {
            display: flex;
            align-items: center;
            gap: 8px;
            padding-top: 8px;
            border-top: 1px solid rgba(232, 229, 217, .18);
            color: #6f6c61;
            font-size: 6.5px;
            letter-spacing: .1em;
            line-height: 1.4;
            text-transform: uppercase;
        }
        .step b {
            color: #878478;
            font-weight: 400;
        }
        .step.is-active {
            color: var(--paper);
            border-top-color: var(--acid);
        }
        .step.is-active b { color: var(--acid); }
        .step.is-complete { color: #aeb89a; border-top-color: rgba(204, 255, 29, .3); }
        .step.is-complete b { color: var(--acid); }

        .panel-kicker {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0 0 13px;
            color: var(--acid);
            font-size: 7px;
            font-weight: 700;
            letter-spacing: .13em;
            line-height: 1.5;
            text-transform: uppercase;
        }
        .panel-kicker::before {
            content: "";
            width: 16px;
            height: 1px;
            background: var(--acid);
        }

        .panel-heading {
            margin: 0;
            font-family: var(--display);
            font-size: clamp(43px, 3.8vw, 58px);
            font-weight: 400;
            line-height: .87;
            letter-spacing: -.055em;
            text-transform: uppercase;
        }
        .panel-heading .dot,
        .success-panel-heading .dot { color: var(--acid); }

        .panel-copy {
            max-width: 350px;
            margin: 17px 0 0;
            color: #979487;
            font-size: 8.5px;
            line-height: 1.9;
            letter-spacing: .005em;
        }

        .auth-alert {
            position: relative;
            display: grid;
            grid-template-columns: 22px 1fr;
            gap: 10px;
            align-items: start;
            margin: clamp(19px, 3vh, 29px) 0 0;
            padding: 11px 13px 11px 11px;
            border: 1px solid rgba(255, 90, 54, .48);
            border-left: 3px solid var(--signal);
            color: #f1c4b7;
            background: rgba(255, 90, 54, .09);
            font-size: 8px;
            line-height: 1.65;
        }
        .auth-alert__icon {
            display: grid;
            place-items: center;
            width: 20px;
            height: 20px;
            border: 1px solid rgba(255, 90, 54, .6);
            color: var(--signal);
            font-size: 10px;
            font-weight: 700;
        }
        .auth-alert strong {
            display: block;
            margin-bottom: 2px;
            color: #ffd9cf;
            font-size: 7px;
            font-weight: 700;
            letter-spacing: .11em;
        }
        .auth-alert code { color: var(--signal); font: inherit; }
        .auth-alert span span { color: #c9a197; }
        .auth-alert .lock-count {
            color: var(--acid);
            font-variant-numeric: tabular-nums;
        }

        .auth-form { margin-top: clamp(23px, 3.6vh, 36px); }
        .p2-field { margin-top: 23px; }
        .p2-field:first-child { margin-top: 0; }
        .p2-field__head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            min-height: 15px;
            margin-bottom: 1px;
        }
        .p2-field__head label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #c0bdb0;
            font-size: 8px;
            font-weight: 700;
            letter-spacing: .11em;
            line-height: 1.5;
            text-transform: uppercase;
            cursor: pointer;
        }
        .p2-field__num { color: var(--acid); font-size: 6px; font-weight: 400; letter-spacing: .04em; }
        .p2-field__hint {
            color: #6e6b60;
            font-size: 5.5px;
            letter-spacing: .09em;
            white-space: nowrap;
            text-transform: uppercase;
        }
        .p2-inputline {
            position: relative;
            display: flex;
            align-items: center;
            border-bottom: 1px solid rgba(232, 229, 217, .3);
        }
        .p2-inputline::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: -1px;
            width: 0;
            height: 1px;
            background: var(--acid);
            transition: width .32s cubic-bezier(.2,.8,.2,1);
        }
        .p2-inputline:focus-within::after { width: 100%; }
        .p2-inputline input {
            width: 100%;
            min-width: 0;
            height: 47px;
            padding: 8px 0 7px;
            border: 0;
            outline: 0;
            background: transparent;
            color: var(--paper);
            font-family: var(--mono);
            font-size: 15px;
            letter-spacing: .025em;
            caret-color: var(--acid);
            border-radius: 0;
        }
        .p2-inputline input::placeholder {
            color: #5f5d54;
            font-size: 10px;
            letter-spacing: .03em;
            opacity: 1;
        }
        .p2-inputline input:disabled { opacity: .42; cursor: not-allowed; }
        .p2-inputline input:-webkit-autofill,
        .p2-inputline input:-webkit-autofill:hover,
        .p2-inputline input:-webkit-autofill:focus {
            -webkit-text-fill-color: var(--paper);
            -webkit-box-shadow: 0 0 0 1000px var(--ink) inset;
            transition: background-color 5000s ease-in-out 0s;
        }
        .p2-reveal {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex: 0 0 auto;
            margin-left: 9px;
            padding: 8px 0 8px 9px;
            border: 0;
            background: transparent;
            color: #77746a;
            font: 400 6px var(--mono);
            letter-spacing: .1em;
            cursor: pointer;
            text-transform: uppercase;
            transition: color .2s ease;
        }
        .p2-reveal:hover,
        .p2-reveal:focus-visible { color: var(--acid); outline: none; }
        .p2-reveal svg { width: 13px; height: 13px; }
        .p2-reveal .eye-off { display: none; }
        .p2-reveal[aria-pressed="true"] .eye-on { display: none; }
        .p2-reveal[aria-pressed="true"] .eye-off { display: block; }

        .caps-warning {
            display: none;
            align-items: center;
            gap: 5px;
            margin-top: 8px;
            color: var(--acid);
            font-size: 6px;
            letter-spacing: .08em;
            text-transform: uppercase;
        }
        .caps-warning.is-active { display: inline-flex; }

        .submit-btn {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            width: 100%;
            min-height: 58px;
            margin-top: clamp(27px, 4.2vh, 39px);
            padding: 0 11px 0 18px;
            overflow: hidden;
            border: 1px solid var(--acid);
            background: var(--acid);
            color: var(--ink);
            cursor: pointer;
            text-align: left;
            box-shadow: 5px 5px 0 rgba(204, 255, 29, .14);
            transition: background .22s ease, color .22s ease, box-shadow .22s ease, transform .18s ease;
        }
        .submit-btn::before {
            content: "";
            position: absolute;
            top: 0;
            bottom: 0;
            left: -35%;
            width: 22%;
            background: rgba(10, 10, 9, .1);
            transform: skewX(-22deg);
            transition: left .45s ease;
        }
        .submit-btn:hover:not(:disabled)::before { left: 115%; }
        .submit-btn:hover:not(:disabled) {
            background: var(--paper-hi);
            border-color: var(--paper-hi);
            box-shadow: 0 0 0 rgba(204, 255, 29, 0);
            transform: translate(2px, 2px);
        }
        .submit-btn:active:not(:disabled) { transform: translate(4px, 4px); }
        .submit-btn:focus-visible { outline: 2px solid var(--paper); outline-offset: 4px; }
        .submit-btn:disabled {
            border-color: rgba(232, 229, 217, .16);
            background: rgba(232, 229, 217, .08);
            color: #656256;
            box-shadow: none;
            cursor: not-allowed;
        }
        .submit-btn__text {
            display: flex;
            flex-direction: column;
            gap: 3px;
            position: relative;
            z-index: 1;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .11em;
            line-height: 1.2;
            text-transform: uppercase;
        }
        .submit-btn__text small {
            font-size: 5.5px;
            font-weight: 400;
            letter-spacing: .12em;
            opacity: .58;
        }
        .submit-btn__arrow {
            position: relative;
            z-index: 1;
            display: grid;
            place-items: center;
            width: 34px;
            height: 34px;
            flex: 0 0 auto;
            border-radius: 50%;
            color: var(--acid);
            background: var(--ink);
            transition: transform .28s ease, background .2s ease, color .2s ease;
        }
        .submit-btn:hover:not(:disabled) .submit-btn__arrow {
            color: var(--paper);
            background: var(--ink);
            transform: rotate(-45deg);
        }
        .submit-btn:disabled .submit-btn__arrow {
            color: #666357;
            background: rgba(232, 229, 217, .08);
        }

        .form-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 11px;
            color: #6f6c61;
            font-size: 5.5px;
            letter-spacing: .08em;
            line-height: 1.5;
            text-transform: uppercase;
        }
        .form-meta span {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .form-meta svg { opacity: .6; }

        .auth-rule {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: clamp(20px, 3.2vh, 31px) 0 0;
            color: #646157;
            font-size: 5.5px;
            letter-spacing: .1em;
            text-transform: uppercase;
        }
        .auth-rule::before,
        .auth-rule::after {
            content: "";
            flex: 1;
            height: 1px;
            background: var(--line-light);
        }

        .panel-foot {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            margin-top: 13px;
            color: #5d5a50;
            font-size: 5.5px;
            line-height: 1.7;
            letter-spacing: .07em;
            text-transform: uppercase;
        }
        .panel-foot__seals {
            display: flex;
            align-items: center;
            gap: 10px;
            text-align: right;
        }
        .panel-foot__seals b {
            color: #8d8a7e;
            font-weight: 400;
        }
        .mini-mark {
            display: inline-grid;
            place-items: center;
            width: 19px;
            height: 19px;
            flex: 0 0 auto;
            border: 1px solid rgba(232, 229, 217, .18);
            color: var(--acid);
            font-size: 8px;
        }

        .auth-side-label {
            position: absolute;
            top: 50%;
            right: 13px;
            z-index: 2;
            color: #46443d;
            font-size: 5.5px;
            letter-spacing: .2em;
            writing-mode: vertical-rl;
            transform: translateY(-50%);
            text-transform: uppercase;
            pointer-events: none;
        }

        /* ── Success state ────────────────────────────────────── */
        .is-granted .topbar {
            background: var(--acid);
            border-bottom-color: var(--ink);
        }
        .is-granted .editorial {
            background:
                radial-gradient(ellipse at 20% 5%, rgba(255, 255, 255, .25), transparent 38%),
                var(--acid);
        }
        .is-granted .editorial::before {
            background-image:
                linear-gradient(90deg, rgba(10, 10, 9, .09) 1px, transparent 1px),
                linear-gradient(rgba(10, 10, 9, .065) 1px, transparent 1px);
            background-size: 25% 100%, 100% 64px;
        }
        .is-granted .editorial::after {
            content: "✓";
            -webkit-text-stroke-color: rgba(10, 10, 9, .1);
        }
        .is-granted .bio-badge,
        .is-granted .ticker { display: none; }
        .is-granted .hero__eyebrow::before { background: var(--ink); box-shadow: inset 0 0 0 2px var(--acid); }

        .success-stage {
            position: relative;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: clamp(28px, 5vh, 64px) 0 clamp(20px, 3vh, 30px);
        }
        .success-meta {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-bottom: clamp(18px, 3vh, 27px);
            color: var(--ink);
            font-size: 7px;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
        }
        .success-meta::before {
            content: "✓";
            display: grid;
            place-items: center;
            width: 16px;
            height: 16px;
            color: var(--acid);
            background: var(--ink);
            font-size: 9px;
            line-height: 1;
        }
        .success-head {
            display: grid;
            grid-template-columns: minmax(0, 1fr) clamp(155px, 15vw, 224px);
            align-items: center;
            gap: clamp(16px, 2.8vw, 36px);
        }
        .success-title {
            margin: 0;
            font-family: var(--display);
            font-size: clamp(64px, 7.3vw, 132px);
            font-weight: 400;
            line-height: .79;
            letter-spacing: -.075em;
            text-transform: uppercase;
        }
        .success-title span { display: block; }
        .success-title .outlined {
            color: transparent;
            -webkit-text-stroke: 2px var(--ink);
        }
        .success-title .operator {
            display: inline-block;
            margin-top: .06em;
            padding: .01em .1em .035em .02em;
            color: var(--acid);
            background: var(--ink);
            box-shadow: .055em .055em 0 rgba(10, 10, 9, .16);
            overflow-wrap: anywhere;
            letter-spacing: -.075em;
        }
        .success-copy {
            max-width: 480px;
            margin: clamp(20px, 3.4vh, 30px) 0 0;
            color: #3c3b33;
            font-size: 10px;
            line-height: 1.85;
            letter-spacing: -.01em;
        }
        .success-copy strong { color: var(--ink); font-weight: 700; }

        .success-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            margin-top: clamp(25px, 4vh, 40px);
            border-top: 1px solid var(--ink);
            border-bottom: 1px solid var(--ink);
        }
        .success-stat {
            min-width: 0;
            padding: 13px 14px 12px 0;
            border-right: 1px solid rgba(10, 10, 9, .28);
        }
        .success-stat:last-child { border-right: 0; padding-right: 0; }
        .success-stat + .success-stat { padding-left: 14px; }
        .success-stat span {
            display: block;
            margin-bottom: 6px;
            color: #5a584e;
            font-size: 5.5px;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
        }
        .success-stat strong {
            display: block;
            overflow: hidden;
            color: var(--ink);
            font-size: 8px;
            font-weight: 700;
            line-height: 1.5;
            letter-spacing: .03em;
            text-overflow: ellipsis;
            white-space: nowrap;
            text-transform: uppercase;
        }

        .success-seal {
            position: relative;
            display: grid;
            place-items: center;
            width: 100%;
            max-width: 218px;
            aspect-ratio: 1;
            justify-self: end;
            color: var(--acid);
            background: var(--ink);
            border-radius: 50%;
            box-shadow: 8px 8px 0 rgba(10, 10, 9, .18);
            animation: seal-in .8s cubic-bezier(.2,.8,.2,1) both;
        }
        .success-seal::before {
            content: "";
            position: absolute;
            inset: 9px;
            border: 1px dashed rgba(204, 255, 29, .42);
            border-radius: 50%;
            animation: badge-spin 34s linear infinite;
        }
        .success-seal__inner {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 7px;
            text-align: center;
        }
        .success-seal__check {
            display: grid;
            place-items: center;
            width: 48px;
            height: 48px;
            border: 1px solid rgba(204, 255, 29, .5);
            border-radius: 50%;
            box-shadow: inset 0 0 22px rgba(204, 255, 29, .09);
        }
        .success-seal strong {
            font-family: var(--display);
            font-size: 22px;
            font-weight: 400;
            line-height: .85;
            letter-spacing: -.03em;
        }
        .success-seal small {
            color: #85816f;
            font-size: 5.5px;
            letter-spacing: .15em;
            line-height: 1.5;
            text-transform: uppercase;
        }

        .success-bottomline {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-top: clamp(25px, 4vh, 40px);
            padding-top: 12px;
            border-top: 1px solid rgba(10, 10, 9, .35);
            color: #4e4c42;
            font-size: 5.5px;
            letter-spacing: .1em;
            line-height: 1.6;
            text-transform: uppercase;
        }
        .success-bottomline b { color: var(--ink); font-weight: 700; }

        /* Success panel (right / black) */
        .success-panel { justify-content: center; }
        .success-panel .panel-kicker { margin-top: 0; }
        .success-panel-heading {
            margin: 0;
            font-family: var(--display);
            font-size: clamp(45px, 3.9vw, 59px);
            font-weight: 400;
            line-height: .87;
            letter-spacing: -.06em;
            text-transform: uppercase;
        }
        .success-panel-copy {
            max-width: 340px;
            margin: 17px 0 0;
            color: #99968a;
            font-size: 8.5px;
            line-height: 1.9;
        }
        .success-panel-copy strong { color: var(--acid); font-weight: 400; }

        .unlock-mark {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: clamp(22px, 3.5vh, 34px) 0;
            padding: 12px 13px;
            border: 1px solid rgba(204, 255, 29, .26);
            background: rgba(204, 255, 29, .055);
        }
        .unlock-mark__icon {
            display: grid;
            place-items: center;
            width: 26px;
            height: 26px;
            flex: 0 0 auto;
            color: var(--ink);
            background: var(--acid);
        }
        .unlock-mark span span {
            display: block;
            color: #777468;
            font-size: 5.5px;
            letter-spacing: .1em;
            text-transform: uppercase;
        }
        .unlock-mark strong {
            display: block;
            margin-top: 3px;
            color: var(--acid);
            font-size: 8px;
            font-weight: 400;
            letter-spacing: .12em;
            text-transform: uppercase;
        }
        .unlock-mark .live {
            margin-left: auto;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: var(--acid);
            font-size: 5.5px;
            letter-spacing: .1em;
        }
        .unlock-mark .live::before {
            content: "";
            width: 4px;
            height: 4px;
            border-radius: 50%;
            background: currentColor;
            animation: pulse-dot 2s ease-in-out infinite;
        }

        .success-rows {
            margin: 0;
            border-top: 1px solid var(--line-light);
        }
        .success-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            padding: 10px 0;
            border-bottom: 1px solid rgba(232, 229, 217, .08);
        }
        .success-row dt {
            color: #706d62;
            font-size: 6px;
            letter-spacing: .1em;
            line-height: 1.5;
            text-transform: uppercase;
        }
        .success-row dd {
            margin: 0;
            color: #c8c5b8;
            font-size: 7.5px;
            line-height: 1.5;
            text-align: right;
            letter-spacing: .03em;
            text-transform: uppercase;
        }
        .success-row dd.acid { color: var(--acid); }

        .success-cmd {
            display: flex;
            align-items: center;
            gap: 7px;
            margin: 17px 0;
            padding: 9px 10px;
            border: 1px solid rgba(232, 229, 217, .1);
            color: #777469;
            font-size: 7px;
            overflow: hidden;
            white-space: nowrap;
        }
        .success-cmd .prompt { color: var(--acid); }
        .success-cmd .cmd { overflow: hidden; text-overflow: ellipsis; }
        .success-cmd-cursor {
            display: inline-block;
            width: 4px;
            height: 9px;
            flex: 0 0 auto;
            background: var(--acid);
            animation: cursor-blink 1.05s steps(1) infinite;
        }

        .lock-form { margin: 0; }
        .lock-btn {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            width: 100%;
            min-height: 46px;
            padding: 0 12px 0 15px;
            border: 1px solid rgba(232, 229, 217, .3);
            background: transparent;
            color: #b7b4a7;
            font-size: 7px;
            font-weight: 700;
            letter-spacing: .11em;
            cursor: pointer;
            text-transform: uppercase;
            transition: color .2s ease, border-color .2s ease, background .2s ease;
        }
        .lock-btn:hover {
            color: var(--acid);
            border-color: var(--acid);
            background: rgba(204, 255, 29, .045);
        }
        .lock-btn:focus-visible { outline: 1px solid var(--acid); outline-offset: 3px; }
        .lock-btn__icon {
            display: grid;
            place-items: center;
            width: 24px;
            height: 24px;
            flex: 0 0 auto;
            border: 1px solid rgba(232, 229, 217, .18);
        }
        .lock-btn:hover .lock-btn__icon { border-color: rgba(204, 255, 29, .35); }

        .success-note {
            margin: 13px 0 0;
            color: #59574e;
            font-size: 5.5px;
            line-height: 1.75;
            letter-spacing: .05em;
            text-transform: uppercase;
        }

        .reveal {
            opacity: 0;
            animation: reveal-up .75s cubic-bezier(.18,.78,.22,1) forwards;
        }
        .reveal-1 { animation-delay: .04s; }
        .reveal-2 { animation-delay: .12s; }
        .reveal-3 { animation-delay: .21s; }
        .reveal-4 { animation-delay: .3s; }
        .reveal-5 { animation-delay: .4s; }

        /* ── Footer ───────────────────────────────────────────── */
        .footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            min-height: 47px;
            padding: 0 clamp(20px, 3.4vw, 54px);
            color: #8c897d;
            background: var(--ink);
            border-top: 1px solid var(--ink);
            font-size: 6px;
            letter-spacing: .11em;
            line-height: 1.5;
            text-transform: uppercase;
        }
        .footer__left {
            display: flex;
            align-items: center;
            gap: 9px;
        }
        .footer__left i {
            display: inline-block;
            width: 5px;
            height: 5px;
            background: var(--acid);
        }
        .footer__center {
            color: #636056;
            letter-spacing: .13em;
            text-align: center;
        }
        .footer__right {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #a6a395;
            text-align: right;
        }
        .footer__right kbd {
            padding: 1px 4px;
            border: 1px solid rgba(232, 229, 217, .19);
            color: #b9b6a9;
            font: inherit;
            font-size: 5.5px;
        }

        @keyframes pulse-square {
            0%, 100% { opacity: 1; box-shadow: 0 0 0 2px rgba(204, 255, 29, .25); }
            50% { opacity: .55; box-shadow: 0 0 0 5px rgba(204, 255, 29, .06); }
        }
        @keyframes pulse-dot {
            0%, 100% { opacity: 1; }
            50% { opacity: .28; }
        }
        @keyframes badge-spin {
            to { transform: rotate(360deg); }
        }
        @keyframes bio-scan {
            0% { top: 16%; opacity: 0; }
            10% { opacity: .85; }
            80% { opacity: .7; }
            100% { top: 84%; opacity: 0; }
        }
        @keyframes ticker-slide {
            from { transform: translateX(0); }
            to { transform: translateX(-50%); }
        }
        @keyframes panel-scan {
            0% { top: -2px; opacity: 0; }
            12% { opacity: .45; }
            88% { opacity: .18; }
            100% { top: 100%; opacity: 0; }
        }
        @keyframes cursor-blink {
            0%, 49% { opacity: 1; }
            50%, 100% { opacity: 0; }
        }
        @keyframes reveal-up {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes seal-in {
            from { opacity: 0; transform: scale(.86) rotate(-5deg); }
            to { opacity: 1; transform: scale(1) rotate(0); }
        }

        /* ── Responsive ───────────────────────────────────────── */
        @media (max-width: 1220px) {
            .layout { grid-template-columns: minmax(0, 1fr) 430px; }
            .hero { grid-template-columns: minmax(0, 1fr); }
            .bio-badge { display: none; }
            .mega { font-size: clamp(64px, 7.9vw, 112px); }
            .editorial { padding-left: clamp(22px, 3.7vw, 48px); padding-right: clamp(22px, 3.7vw, 48px); }
            .ticker { margin-left: calc(clamp(22px, 3.7vw, 48px) * -1); margin-right: calc(clamp(22px, 3.7vw, 48px) * -1); }
            .auth-column { padding-left: 32px; padding-right: 32px; }
            .success-head { grid-template-columns: minmax(0, 1fr); }
            .success-seal { display: none; }
        }

        @media (max-width: 980px) {
            .topbar { min-height: 68px; padding: 0 24px; }
            .brand__descriptor { display: none; }
            .layout { grid-template-columns: 1fr; }
            .editorial { padding: 22px 24px 25px; min-height: 0; }
            .ticker { margin-left: -24px; margin-right: -24px; }
            .editorial__bottom { margin-top: 26px; }
            .hero { padding-top: 30px; }
            .mega { font-size: clamp(70px, 14.2vw, 128px); }
            .bio-badge { display: grid; max-width: 190px; }
            .manifesto { margin-top: 28px; }
            .manifesto__body p { max-width: 640px; }
            .editorial::after { font-size: 360px; opacity: .7; }
            .auth-column {
                min-height: 600px;
                padding: 38px clamp(24px, 7vw, 64px) 34px;
                border-left: 0;
                border-top: 1px solid var(--ink);
            }
            .auth-panel { max-width: 540px; margin: 0 auto; }
            .panel-heading { font-size: clamp(48px, 7vw, 64px); }
            .auth-side-label { display: none; }
            .steps { margin-top: 25px; margin-bottom: 32px; }
            .success-stage { min-height: 430px; padding: 35px 0 25px; }
            .success-head { grid-template-columns: minmax(0, 1fr) 185px; }
            .success-seal { display: grid; }
            .success-panel { min-height: 500px; }
            .success-title { font-size: clamp(68px, 10.8vw, 112px); }
            .footer { padding: 0 24px; min-height: 48px; }
            .footer__center { display: none; }
        }

        @media (max-width: 720px) {
            .topbar { min-height: 62px; padding: 0 16px; gap: 12px; }
            .brand { gap: 9px; }
            .brand__mark { width: 33px; height: 33px; }
            .brand__mark svg { width: 17px; height: 17px; }
            .brand__word { font-size: 19px; }
            .top-clock { display: none; }
            .system-status { font-size: 5.5px; letter-spacing: .08em; }
            .system-status i { width: 5px; height: 5px; }
            .topbar__meta { gap: 12px; }
            .switch-link { min-height: 30px; padding: 0 8px; gap: 6px; font-size: 5.5px; }
            .switch-link svg { width: 10px; height: 10px; }
            .editorial { padding: 18px 16px 16px; }
            .editorial__meta { gap: 10px; font-size: 5.5px; letter-spacing: .08em; padding-bottom: 10px; }
            .editorial__meta span:nth-child(2) { display: none; }
            .hero { padding-top: 20px; }
            .mega { font-size: clamp(52px, 16.8vw, 94px); line-height: .82; letter-spacing: -.07em; }
            .mega .outline { -webkit-text-stroke-width: 1.5px; }
            .mega .highlight { box-shadow: .05em .05em 0 var(--ink); }
            .hero__eyebrow { margin-bottom: 15px; font-size: 5.9px; letter-spacing: .1em; }
            .hero__sub { display: none; }
            .bio-badge { display: none; }
            .manifesto,
            .editorial__bottom { display: none; }
            .manifesto { grid-template-columns: 1fr; gap: 8px; margin-top: 25px; padding-top: 14px; }
            .manifesto__index { font-size: 5.5px; }
            .manifesto__body p { font-size: 8px; line-height: 1.8; }
            .manifesto__tags { margin-top: 11px; gap: 4px; }
            .manifesto__tags span { padding: 4px 5px; font-size: 5px; }
            .editorial__bottom { padding-top: 23px; }
            .ticker { margin-left: -16px; margin-right: -16px; height: 27px; }
            .ticker__group span { font-size: 5.5px; gap: 12px; padding-left: 12px; }
            .editorial__footline { font-size: 5px; gap: 10px; }
            .barcode { width: 64px; height: 16px; }
            .footline-right { display: none; }
            .auth-column { padding: 24px 18px 25px; min-height: 0; }
            .panel-topline { font-size: 5.5px; letter-spacing: .07em; }
            .steps { gap: 10px; margin: 18px 0 21px; }
            .step { font-size: 5.5px; gap: 5px; }
            .panel-kicker { font-size: 5.8px; margin-bottom: 11px; }
            .panel-heading { font-size: clamp(44px, 12.4vw, 57px); }
            .panel-copy { margin-top: 13px; font-size: 7.5px; line-height: 1.8; }
            .auth-form { margin-top: 24px; }
            .p2-field { margin-top: 19px; }
            .p2-field__head label { font-size: 7px; }
            .p2-field__hint { font-size: 5px; }
            .p2-inputline input { height: 43px; font-size: 14px; }
            .p2-reveal { font-size: 5.5px; }
            .submit-btn { min-height: 54px; margin-top: 26px; padding-left: 15px; }
            .submit-btn__text { font-size: 9px; }
            .submit-btn__arrow { width: 31px; height: 31px; }
            .form-meta { font-size: 5px; }
            .auth-rule { margin-top: 22px; }
            .panel-foot { font-size: 5px; gap: 8px; }
            .panel-foot > span:first-child { max-width: 190px; }
            .footer { min-height: 43px; padding: 0 16px; font-size: 5px; gap: 8px; }
            .footer__right { font-size: 5px; gap: 6px; }
            .footer__right span { display: none; }
            .is-granted .editorial { padding-bottom: 22px; }
            .success-stage { min-height: 0; padding: 28px 0 22px; }
            .success-meta { font-size: 5.8px; margin-bottom: 18px; }
            .success-head { display: block; }
            .success-title { font-size: clamp(55px, 17.2vw, 94px); line-height: .82; }
            .success-copy { margin-top: 19px; font-size: 8px; }
            .success-stats { margin-top: 23px; }
            .success-stat { padding: 10px 8px 9px 0; }
            .success-stat + .success-stat { padding-left: 9px; }
            .success-stat span { font-size: 5px; letter-spacing: .06em; }
            .success-stat strong { font-size: 6.5px; }
            .success-seal { display: none; }
            .success-bottomline { margin-top: 22px; font-size: 5px; }
            .success-bottomline span:last-child { display: none; }
            .success-panel { min-height: 0; }
            .success-panel-heading { font-size: clamp(44px, 13vw, 58px); }
            .success-panel-copy { font-size: 7.5px; }
            .success-row { padding: 9px 0; }
            .success-row dt { font-size: 5.5px; }
            .success-row dd { font-size: 6.5px; }
            .unlock-mark { margin: 20px 0; padding: 10px; }
            .unlock-mark span span { font-size: 5px; }
            .unlock-mark strong { font-size: 7px; }
        }

        @media (max-height: 760px) and (min-width: 981px) {
            .topbar { min-height: 64px; }
            .editorial { padding-top: 17px; padding-bottom: 16px; }
            .hero { padding-top: 23px; }
            .mega { font-size: clamp(58px, 6.2vw, 102px); }
            .manifesto { margin-top: 23px; padding-top: 14px; }
            .editorial__bottom { padding-top: 18px; }
            .auth-column { padding-top: 24px; padding-bottom: 22px; }
            .steps { margin: 18px 0 24px; }
            .panel-copy { margin-top: 12px; }
            .auth-form { margin-top: 20px; }
            .p2-field { margin-top: 17px; }
            .submit-btn { margin-top: 23px; }
            .auth-rule { margin-top: 18px; }
            .panel-heading { font-size: clamp(40px, 3.5vw, 52px); }
            .success-title { font-size: clamp(58px, 6.6vw, 110px); }
            .footer { min-height: 41px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: .001ms !important;
                animation-iteration-count: 1 !important;
                scroll-behavior: auto !important;
                transition-duration: .001ms !important;
            }
            .reveal { opacity: 1; }
            .ticker__track { animation: none; }
            .bio-badge__rotor { animation: none; }
        }
    </style>
</head>
<body class="<?= $isAuthed ? 'is-granted' : '' ?>" data-mode="index2">
    <a class="skip-link" href="#access-panel">Skip to access form</a>
    <div class="grain" aria-hidden="true"></div>

    <div class="site">
        <header class="topbar">
            <a class="brand" href="index2.php" aria-label="HELIX Identity Protocol home">
                <span class="brand__mark" aria-hidden="true">
                    <svg width="21" height="21" viewBox="0 0 21 21" fill="none">
                        <path d="M10.5 1v19M1 10.5h19M3.8 3.8l13.4 13.4M17.2 3.8 3.8 17.2" stroke="currentColor" stroke-width="1"/>
                        <circle cx="10.5" cy="10.5" r="3.1" fill="none" stroke="currentColor"/>
                    </svg>
                </span>
                <span class="brand__word">HELIX<sup>®</sup></span>
                <span class="brand__descriptor">IDENTITY<br>PROTOCOL / 02</span>
            </a>

            <div class="topbar__meta">
                <span class="system-status"><i></i> SYSTEM ONLINE</span>
                <span class="top-clock">
                    <strong data-clock>00:00:00</strong>
                    <small>UTC+08</small>
                </span>
                <a class="switch-link" href="index1.php" aria-label="Switch to Ghostnet terminal, style 01">
                    <span>VIEW / STYLE 01</span>
                    <svg width="11" height="11" viewBox="0 0 11 11" fill="none" aria-hidden="true">
                        <path d="M2.5 8.5 8.5 2.5M8.5 2.5h-5m5 0v5" stroke="currentColor" stroke-width="1"/>
                    </svg>
                </a>
            </div>
        </header>

        <main class="layout">
            <?php if ($isAuthed): ?>
            <section class="editorial" aria-labelledby="success-title">
                <div class="editorial__meta">
                    <span>[ IDENTITY CONFIRMED ]</span>
                    <span>ACCESS / LEVEL 04</span>
                    <span class="meta-codes">HX / SECURE <i></i></span>
                </div>

                <div class="success-stage">
                    <div class="success-meta reveal reveal-1">Lattice handshake accepted · no anomalies detected</div>
                    <div class="success-head">
                        <div>
                            <h1 class="success-title reveal reveal-2" id="success-title">
                                <span>WELCOME</span>
                                <span class="outlined">BACK,</span>
                                <span class="operator"><?= p2e(strtoupper($sessionUser)) ?>.</span>
                            </h1>
                            <p class="success-copy reveal reveal-3">
                                The vault opened without a sound. Your identity is bound to this
                                terminal for the next <strong>session window</strong>. Keep the signal
                                clean — the lattice is always listening.
                            </p>
                        </div>
                        <div class="success-seal reveal reveal-2" aria-hidden="true">
                            <div class="success-seal__inner">
                                <span class="success-seal__check">
                                    <svg width="21" height="21" viewBox="0 0 22 22" fill="none"><path d="M4.5 11.5l4.4 4.4L17.8 6" stroke="currentColor" stroke-width="1.4"/></svg>
                                </span>
                                <strong>ACCESS<br>GRANTED</strong>
                                <small>IDENTITY / 100%</small>
                            </div>
                        </div>
                    </div>

                    <div class="success-stats reveal reveal-4">
                        <div class="success-stat">
                            <span>OPERATOR</span>
                            <strong>@<?= p2e($sessionUser) ?></strong>
                        </div>
                        <div class="success-stat">
                            <span>SESSION KEY</span>
                            <strong><?= p2e($sessionCode) ?></strong>
                        </div>
                        <div class="success-stat">
                            <span>INGRESS</span>
                            <strong><?= p2e($sessionTime) ?> CST</strong>
                        </div>
                    </div>

                    <div class="success-bottomline reveal reveal-5">
                        <span><b>STATUS:</b> INSIDE THE LATTICE / TRACE DISABLED</span>
                        <span>BUILD 02.26 — SHANGHAI NODE</span>
                    </div>
                </div>

                <div class="editorial__bottom">
                    <div class="ticker" aria-hidden="true">
                        <div class="ticker__track">
                            <div class="ticker__group">
                                <span><i></i> IDENTITY CONFIRMED</span>
                                <span><i></i> WELCOME TO THE INNER CIRCLE</span>
                                <span><i></i> NO ANONYMOUS ENTRY</span>
                                <span><i></i> HUMAN SIGNAL VERIFIED</span>
                                <span><i></i> TRACE DISABLED</span>
                            </div>
                            <div class="ticker__group">
                                <span><i></i> IDENTITY CONFIRMED</span>
                                <span><i></i> WELCOME TO THE INNER CIRCLE</span>
                                <span><i></i> NO ANONYMOUS ENTRY</span>
                                <span><i></i> HUMAN SIGNAL VERIFIED</span>
                                <span><i></i> TRACE DISABLED</span>
                            </div>
                        </div>
                    </div>
                    <div class="editorial__footline">
                        <div class="footline-left">
                            <span class="barcode" aria-hidden="true"></span>
                            <span>HELIX IDENTITY PROTOCOL<br>SESSION PRIVATE / END-TO-END SEALED</span>
                        </div>
                        <div class="footline-right">
                            <span>31.2304° N — 121.4737° E</span>
                            <span>ACCESS IS A PRIVILEGE</span>
                        </div>
                    </div>
                </div>
            </section>

            <aside class="auth-column">
                <span class="auth-watermark" aria-hidden="true">HX</span>
                <span class="auth-side-label" aria-hidden="true">SECURE ACCESS CHANNEL / HELIX 02</span>
                <div class="auth-panel success-panel" id="access-panel">
                    <div class="panel-topline">
                        <span>HELIX // SESSION TERMINAL</span>
                        <span class="channel">CHANNEL ACTIVE</span>
                    </div>

                    <div class="steps" aria-label="Authentication progress">
                        <span class="step is-complete"><b>01</b> CREDENTIALS</span>
                        <span class="step is-complete"><b>02</b> ACCESS GRANTED</span>
                    </div>

                    <p class="panel-kicker">// LATTICE HANDSHAKE COMPLETE</p>
                    <h2 class="success-panel-heading">SESSION<br>UNLOCKED<span class="dot">.</span></h2>
                    <p class="success-panel-copy">
                        You are inside. Your clearance has been written to the vault and
                        will dissolve the moment this session ends.
                    </p>

                    <div class="unlock-mark">
                        <span class="unlock-mark__icon">
                            <svg width="14" height="14" viewBox="0 0 15 15" fill="none" aria-hidden="true"><path d="M3 7.8l3 3L12 4.5" stroke="currentColor" stroke-width="1.3"/></svg>
                        </span>
                        <span>
                            <span>AUTHENTICATION // 200 OK</span>
                            <strong>IDENTITY VERIFIED</strong>
                        </span>
                        <span class="live">LIVE</span>
                    </div>

                    <dl class="success-rows">
                        <div class="success-row"><dt>OPERATOR HANDLE</dt><dd class="acid">@<?= p2e($sessionUser) ?></dd></div>
                        <div class="success-row"><dt>CLEARANCE</dt><dd><?= p2e($clearance) ?></dd></div>
                        <div class="success-row"><dt>SESSION KEY</dt><dd><?= p2e($sessionCode) ?></dd></div>
                        <div class="success-row"><dt>INGRESS</dt><dd><?= p2e($sessionTime) ?> CST</dd></div>
                        <div class="success-row"><dt>ENCRYPTION</dt><dd>LATTICE / 512-BIT</dd></div>
                    </dl>

                    <div class="success-cmd" aria-hidden="true">
                        <span class="prompt">helix@vault:~$</span>
                        <span class="cmd">identity --confirm</span>
                        <span class="success-cmd-cursor"></span>
                    </div>

                    <form class="lock-form" method="post" action="index2.php">
                        <input type="hidden" name="csrf" value="<?= p2e($csrf) ?>">
                        <input type="hidden" name="action" value="logout">
                        <button class="lock-btn" type="submit">
                            END SESSION / LOCK THE VAULT
                            <span class="lock-btn__icon">
                                <svg width="12" height="13" viewBox="0 0 12 13" fill="none" aria-hidden="true"><rect x="1" y="5.5" width="10" height="6.5" stroke="currentColor"/><path d="M3.2 5.5V3.7a2.8 2.8 0 0 1 5.6 0v1.8" stroke="currentColor"/></svg>
                            </span>
                        </button>
                    </form>
                    <p class="success-note">SESSION METADATA SELF-ERASES ON EXIT. NO COOKIES FOR STRANGERS.</p>
                </div>
            </aside>
            <?php else: ?>
            <section class="editorial" aria-labelledby="hero-title">
                <div class="editorial__meta">
                    <span>[ SECURE IDENTITY LAYER ]</span>
                    <span>NODE 02 / SHANGHAI</span>
                    <span class="meta-codes">HLX / 02 <i></i></span>
                </div>

                <div class="hero">
                    <div>
                        <p class="hero__eyebrow">No bots. No borrowed identities. <em>Human signal only.</em></p>
                        <h1 class="mega" id="hero-title">
                            <span>DECRYPT</span>
                            <span class="outline">YOUR</span>
                            <span><span class="highlight">IDENTITY<sup>®</sup></span></span>
                        </h1>
                        <p class="hero__sub">A closed-loop access protocol / est. 2026</p>
                    </div>

                    <div class="bio-badge" aria-hidden="true">
                        <svg class="bio-badge__rotor" viewBox="0 0 200 200">
                            <defs>
                                <path id="badgeCircle" d="M100,100 m-82,0 a82,82 0 1,1 164,0 a82,82 0 1,1 -164,0"/>
                            </defs>
                            <text><textPath href="#badgeCircle">BIOMETRIC VERIFICATION · HUMAN SIGNAL · ZERO RETENTION · </textPath></text>
                        </svg>
                        <div class="bio-badge__core">
                            <svg viewBox="0 0 74 82" fill="none">
                                <path d="M37 75c-9.5 0-17.5-3.2-24-9.5M37 75c9.5 0 17.5-3.2 24-9.5M50 28c-4-5-8.2-7.5-13-7.5-11 0-20 10-20 23v11c0 4-1 7-3 9M37 67c-9 0-16-7.5-16-17V37c0-9 7-16 16-16s16 7 16 16v14M37 59c-5 0-9-4.2-9-9.5V38c0-5.2 4-9.5 9-9.5s9 4.3 9 9.5v10M37 51c-1.6 0-3-1.5-3-3.5V38c0-2 1.4-3.5 3-3.5s3 1.5 3 3.5v13c0 6-1.5 11-4 15M31 65c4-5 6-10 6-17M46 58c0 9-1.5 14-4 20M58 28c5 6 7 12 7 20v9c0 7 1.5 12 4 15M15 63c3-5 4-10 4-17v-9c0-14 8-25 18-25 4.5 0 8.5 2 12 5.8" stroke="currentColor" stroke-width="1.4" stroke-linecap="square"/>
                            </svg>
                        </div>
                        <span class="bio-badge__tag">HUMAN VERIFIED / <b>99.98%</b></span>
                        <span class="bio-cross bio-cross--a"></span>
                        <span class="bio-cross bio-cross--b"></span>
                        <span class="bio-cross bio-cross--c"></span>
                    </div>
                </div>

                <div class="manifesto">
                    <span class="manifesto__index">( 01 — 03 )<br>OPEN CHANNEL</span>
                    <div class="manifesto__body">
                        <p>
                            HELIX is a closed-loop identity layer for people who leave
                            no loose ends. <strong>One body, one signal, one way in.</strong>
                            Feed the terminal the right credentials and the vault opens itself.
                        </p>
                        <div class="manifesto__tags">
                            <span>ZERO-RETENTION</span>
                            <span>LATTICE ENCRYPTION</span>
                            <span>INVITE ONLY</span>
                        </div>
                    </div>
                </div>

                <div class="editorial__bottom">
                    <div class="ticker" aria-hidden="true">
                        <div class="ticker__track">
                            <div class="ticker__group">
                                <span><i></i> ACCESS IS A PRIVILEGE — NOT A FEATURE</span>
                                <span><i></i> HUMAN SIGNAL REQUIRED</span>
                                <span><i></i> NO ANONYMOUS ENTRY</span>
                                <span><i></i> ZERO RETENTION / ZERO NOISE</span>
                                <span><i></i> TRUST THE LATTICE</span>
                            </div>
                            <div class="ticker__group">
                                <span><i></i> ACCESS IS A PRIVILEGE — NOT A FEATURE</span>
                                <span><i></i> HUMAN SIGNAL REQUIRED</span>
                                <span><i></i> NO ANONYMOUS ENTRY</span>
                                <span><i></i> ZERO RETENTION / ZERO NOISE</span>
                                <span><i></i> TRUST THE LATTICE</span>
                            </div>
                        </div>
                    </div>
                    <div class="editorial__footline">
                        <div class="footline-left">
                            <span class="barcode" aria-hidden="true"></span>
                            <span>HELIX IDENTITY PROTOCOL<br>HUMAN ACCESS ONLY / BUILD 02.26</span>
                        </div>
                        <div class="footline-right">
                            <span>31.2304° N — 121.4737° E</span>
                            <span>EST. 2026</span>
                        </div>
                    </div>
                </div>
            </section>

            <aside class="auth-column">
                <span class="auth-watermark" aria-hidden="true">HX</span>
                <span class="auth-side-label" aria-hidden="true">SECURE ACCESS CHANNEL / HELIX 02</span>
                <div class="auth-panel" id="access-panel">
                    <div class="panel-topline">
                        <span>HELIX // AUTH TERMINAL</span>
                        <span class="channel">SECURE CHANNEL</span>
                    </div>

                    <div class="steps" aria-label="Authentication steps">
                        <span class="step is-active"><b>01</b> CREDENTIALS</span>
                        <span class="step"><b>02</b> ACCESS</span>
                    </div>

                    <p class="panel-kicker">// PASSPHRASE REQUIRED</p>
                    <h2 class="panel-heading">ENTER<br>THE VAULT<span class="dot">.</span></h2>
                    <p class="panel-copy">
                        The gate is listening. Present the handle and passphrase bound
                        to your signal. No spectators. No second chances.
                    </p>

                    <?php if ($errorTitle !== ''): ?>
                    <div class="auth-alert" role="alert" aria-live="assertive">
                        <span class="auth-alert__icon" aria-hidden="true">!</span>
                        <span>
                            <strong><?= p2e($errorTitle) ?> <code>// <?= p2e($errorCode) ?></code></strong>
                            <span><?= p2e($errorMsg) ?></span>
                            <?php if ($lockRemaining > 0): ?>
                                <span> Cooldown: <span class="lock-count" data-countdown><?= (int) $lockRemaining ?>s</span></span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <?php endif; ?>

                    <form class="auth-form" method="post" action="index2.php" novalidate>
                        <input type="hidden" name="csrf" value="<?= p2e($csrf) ?>">

                        <div class="p2-field">
                            <div class="p2-field__head">
                                <label for="helix-handle"><span class="p2-field__num">01 /</span> OPERATOR HANDLE</label>
                                <span class="p2-field__hint">REQUIRED</span>
                            </div>
                            <div class="p2-inputline">
                                <input
                                    id="helix-handle"
                                    name="username"
                                    type="text"
                                    value="<?= p2e($fieldUser) ?>"
                                    placeholder="enter.handle"
                                    autocomplete="username"
                                    autocapitalize="none"
                                    spellcheck="false"
                                    maxlength="64"
                                    required
                                    aria-invalid="<?= ($errorCode === '401' || $errorCode === '422') ? 'true' : 'false' ?>"
                                    <?= $lockRemaining > 0 ? 'disabled' : '' ?>
                                    <?= $fieldUser === '' && $lockRemaining === 0 ? 'data-autofocus="true"' : '' ?>
                                >
                            </div>
                        </div>

                        <div class="p2-field">
                            <div class="p2-field__head">
                                <label for="helix-passphrase"><span class="p2-field__num">02 /</span> PASSPHRASE</label>
                                <span class="p2-field__hint">CASE SENSITIVE</span>
                            </div>
                            <div class="p2-inputline">
                                <input
                                    id="helix-passphrase"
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
                                <button class="p2-reveal" type="button" aria-pressed="false" aria-label="Show passphrase">
                                    <svg class="eye-on" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M1.5 8s2.2-4 6.5-4 6.5 4 6.5 4-2.2 4-6.5 4S1.5 8 1.5 8Z" stroke="currentColor"/><circle cx="8" cy="8" r="1.8" stroke="currentColor"/></svg>
                                    <svg class="eye-off" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M1.5 8s2.2-4 6.5-4 6.5 4 6.5 4-2.2 4-6.5 4S1.5 8 1.5 8Z" stroke="currentColor"/><circle cx="8" cy="8" r="1.8" stroke="currentColor"/><path d="M2 14 14 2" stroke="currentColor"/></svg>
                                    <span>SHOW</span>
                                </button>
                            </div>
                            <span class="caps-warning" id="capsWarning" aria-live="polite">
                                <svg width="9" height="9" viewBox="0 0 10 10" fill="none" aria-hidden="true"><path d="M5 1 1 7h8L5 1Z" stroke="currentColor"/><path d="M5 4v1.6M5 7.4v.4" stroke="currentColor"/></svg>
                                CAPS LOCK ACTIVE
                            </span>
                        </div>

                        <button class="submit-btn" type="submit" <?= $lockRemaining > 0 ? 'disabled' : '' ?>>
                            <span class="submit-btn__text">
                                UNLOCK ACCESS
                                <small>AUTHORIZE SESSION // 02</small>
                            </span>
                            <span class="submit-btn__arrow" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 17 17" fill="none"><path d="M2 8.5h12M9.5 3.5l5 5-5 5" stroke="currentColor" stroke-width="1.2"/></svg>
                            </span>
                        </button>

                        <div class="form-meta">
                            <span>
                                <svg width="8" height="9" viewBox="0 0 9 10" fill="none" aria-hidden="true"><rect x=".5" y="4.5" width="8" height="5" stroke="currentColor"/><path d="M2 4.5V3a2.5 2.5 0 0 1 5 0v1.5" stroke="currentColor"/></svg>
                                END-TO-END SEALED
                            </span>
                            <span>SESSION EXPIRES ON EXIT</span>
                        </div>
                    </form>

                    <div class="auth-rule">SECURITY LAYER</div>
                    <div class="panel-foot">
                        <span>256-BIT LATTICE / ZERO KNOWLEDGE<br>BY ENTERING YOU ACCEPT THE PROTOCOL.</span>
                        <span class="panel-foot__seals">
                            <span><b>NO. 02</b><br>HUMAN ACCESS</span>
                            <span class="mini-mark" aria-hidden="true">✓</span>
                        </span>
                    </div>
                </div>
            </aside>
            <?php endif; ?>
        </main>

        <footer class="footer">
            <span class="footer__left"><i></i> © <?= date('Y') ?> HELIX IDENTITY SYSTEMS</span>
            <span class="footer__center">PRIVATE BY DESIGN · HUMAN BY DEFAULT</span>
            <span class="footer__right">
                <span>ENCRYPTED CHANNEL 02</span>
                <span><kbd>TAB</kbd> NAVIGATE</span>
            </span>
        </footer>
    </div>

    <script>
        (() => {
            'use strict';

            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const $ = (selector, root = document) => root.querySelector(selector);
            const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

            // Live clock — Asia/Shanghai
            const clock = $('[data-clock]');
            const formatter = new Intl.DateTimeFormat('en-GB', {
                timeZone: 'Asia/Shanghai',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            });
            const tick = () => {
                if (clock) clock.textContent = formatter.format(new Date());
            };
            tick();
            window.setInterval(tick, 1000);

            // Desktop-only focus: avoids a forced scroll jump on phones.
            const autoFocusTarget = $('[data-autofocus]');
            if (autoFocusTarget && window.matchMedia('(min-width: 981px) and (hover: hover) and (pointer: fine)').matches) {
                window.setTimeout(() => {
                    if (document.activeElement === document.body) {
                        autoFocusTarget.focus({ preventScroll: true });
                    }
                }, 220);
            }

            // Show / hide passphrase
            const passphrase = $('#helix-passphrase');
            const reveal = $('.p2-reveal');
            if (passphrase && reveal) {
                reveal.addEventListener('click', () => {
                    const shown = passphrase.type === 'text';
                    passphrase.type = shown ? 'password' : 'text';
                    reveal.setAttribute('aria-pressed', String(!shown));
                    reveal.setAttribute('aria-label', shown ? 'Show passphrase' : 'Hide passphrase');
                    const text = $('span', reveal);
                    if (text) text.textContent = shown ? 'SHOW' : 'HIDE';
                    passphrase.focus({ preventScroll: true });
                });
            }

            // Caps lock
            const caps = $('#capsWarning');
            const setCaps = (event) => {
                if (!caps) return;
                const active = typeof event.getModifierState === 'function' && event.getModifierState('CapsLock');
                caps.classList.toggle('is-active', Boolean(active));
            };
            if (passphrase) {
                passphrase.addEventListener('keydown', setCaps);
                passphrase.addEventListener('keyup', setCaps);
                passphrase.addEventListener('blur', () => caps && caps.classList.remove('is-active'));
            }

            // Lockout countdown
            const countdown = $('[data-countdown]');
            if (countdown) {
                let remaining = parseInt(countdown.textContent, 10) || 0;
                const interval = window.setInterval(() => {
                    remaining -= 1;
                    if (remaining <= 0) {
                        window.clearInterval(interval);
                        countdown.textContent = '0s';
                        window.setTimeout(() => window.location.reload(), 420);
                        return;
                    }
                    countdown.textContent = remaining + 's';
                }, 1000);
            }

            // Rejected credentials: a controlled little jolt
            const authPanel = $('.auth-panel');
            if (authPanel && <?= ($errorCode === '401' || $errorCode === '422') ? 'true' : 'false' ?>) {
                authPanel.animate(
                    [
                        { transform: 'translateX(0)' },
                        { transform: 'translateX(-5px)' },
                        { transform: 'translateX(5px)' },
                        { transform: 'translateX(-2px)' },
                        { transform: 'translateX(0)' }
                    ],
                    { duration: 320, easing: 'ease-out' }
                );
            }

            // Subtle parallax on the biometric badge
            const badge = $('.bio-badge');
            const editorial = $('.editorial');
            if (badge && editorial && !reduceMotion && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
                let frame = 0;
                editorial.addEventListener('pointermove', (event) => {
                    if (frame) return;
                    frame = window.requestAnimationFrame(() => {
                        const bounds = editorial.getBoundingClientRect();
                        const x = (event.clientX - bounds.left) / Math.max(bounds.width, 1) - .5;
                        const y = (event.clientY - bounds.top) / Math.max(bounds.height, 1) - .5;
                        badge.style.transform = `translate3d(${(x * 10).toFixed(2)}px, ${(y * 8).toFixed(2)}px, 0) rotate(${(x * 2.2).toFixed(2)}deg)`;
                        frame = 0;
                    });
                }, { passive: true });
                editorial.addEventListener('pointerleave', () => {
                    badge.style.transform = 'translate3d(0, 0, 0)';
                });
            }

            // Password field focus activates a tiny scanner state on the panel
            if (passphrase) {
                passphrase.addEventListener('focus', () => authPanel && authPanel.classList.add('is-scanning'));
                passphrase.addEventListener('blur', () => authPanel && authPanel.classList.remove('is-scanning'));
            }
        })();
    </script>
</body>
</html>
