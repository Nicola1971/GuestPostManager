<?php
/**
 * GuestCheck - does the page of the client still answer?
 *
 * Asks only for the pages, a few at a time, when the person starts the check.
 * A site can refuse automatic visits: that is not a broken link.
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
class GuestCheck
{
    const BATCH = 6;
    const SECONDS = 12;

    /** no answer at all */
    private static $dead = array(CURLE_COULDNT_RESOLVE_HOST, CURLE_COULDNT_CONNECT, CURLE_OPERATION_TIMEOUTED);

    private $modx;
    private $store;

    public function __construct($modx, GuestStore $store)
    {
        $this->modx = $modx;
        $this->store = $store;
    }

    public static function ready()
    {
        return function_exists('curl_multi_init');
    }

    /** the next addresses not checked since then: array(list of urls, how many are left) */
    public static function next(array $posts, $since)
    {
        $urls = array();
        foreach ($posts as $p) {
            foreach ($p['closed'] || $p['deleted'] ? array() : $p['paid'] as $l) {
                if ($l['present'] && (int)$l['checkedon'] < $since) {
                    $urls[$l['url']] = true;
                }
            }
        }
        // one page at a time for each site: many together look like an attack, and are refused
        $some = array();
        foreach (array_keys($urls) as $u) {
            $h = GuestLinks::host($u);
            if (count($some) < self::BATCH && !isset($some[$h])) {
                $some[$h] = $u;
            }
        }
        return array(array_values($some), count($urls) - count($some));
    }

    /** an address the server may ask for: only the public web, never the local network */
    private static function target($url)
    {
        $url = str_replace(' ', '%20', preg_replace('~^//~', 'https://', $url));
        $url = preg_replace_callback('/[\x80-\xFF]+/', function ($m) { return rawurlencode($m[0]); }, preg_replace('/#.*$/s', '', $url));
        $host = trim((string)parse_url($url, PHP_URL_HOST), '[]');
        if ($host === '' || !preg_match('~^https?://~i', $url)) {
            return null;
        }
        if (strpos($host, '%') !== false && function_exists('idn_to_ascii')) {
            $ascii = idn_to_ascii(rawurldecode($host), IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            $url = $ascii ? str_replace('//' . $host, '//' . $ascii, $url) : $url;
            $host = $ascii ?: $host;
        }
        $test = defined('GUESTPOST_CHECK_LOCAL') && GUESTPOST_CHECK_LOCAL;
        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
        if (!$test && filter_var($ip, FILTER_VALIDATE_IP) && !self::neighbour($url, $host, $ip) && !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }
        return $url;
    }

    /** another site on this same server: its name can lead to a local address, but it is a public site */
    private static function neighbour($url, $host, $ip)
    {
        if ($host === $ip || parse_url($url, PHP_URL_PORT) || parse_url($url, PHP_URL_USER) || !preg_match('/\.[a-z][a-z0-9-]+$/i', $host)) {
            return false;
        }
        $own = array(isset($_SERVER['SERVER_ADDR']) ? $_SERVER['SERVER_ADDR'] : '', gethostbyname((string)parse_url(MODX_SITE_URL, PHP_URL_HOST)));
        return in_array($ip, $own, true) || strpos($ip, '127.') === 0;
    }

    /** asks for the pages, all together: url => array(state, code, final site) */
    public static function ask(array $urls)
    {
        $out = array();
        $now = array();
        foreach ($urls as $u) {
            $t = self::target($u);
            if ($t === null) {
                $out[$u] = array('unsure', 0, '');
            } else {
                $now[$u] = $t;
            }
        }
        // redirects are followed one step at a time, so that every step is looked at first
        $cookies = $again = array();
        for ($step = 0; $step < 9 && count($now); $step++) {
            $multi = curl_multi_init();
            $calls = array();
            foreach ($now as $u => $t) {
                $c = curl_init($t);
                curl_setopt_array($c, array(
                    CURLOPT_TIMEOUT => self::SECONDS, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_FOLLOWLOCATION => false, CURLOPT_RETURNTRANSFER => true, CURLOPT_ENCODING => '',
                    CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; LinkCheck/1.0)', CURLOPT_HTTPHEADER => array('Accept: text/html,application/xhtml+xml,*/*;q=0.8', 'Accept-Language: en;q=0.9,*;q=0.5'),
                    CURLOPT_COOKIEFILE => '',
                    // the answer is enough, the page is not needed. A redirect is read to the end: stopped before, curl does not say where it leads
                    CURLOPT_WRITEFUNCTION => function ($c, $part) { $n = (int)curl_getinfo($c, CURLINFO_RESPONSE_CODE); return $n >= 300 && $n < 400 ? strlen($part) : 0; },
                ));
                // some sites give a cookie and send back to the same page
                foreach (isset($cookies[$u]) ? $cookies[$u] : array() as $line) {
                    curl_setopt($c, CURLOPT_COOKIELIST, $line);
                }
                if (isset($again[$u])) {
                    curl_setopt($c, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
                    if ($again[$u] === 'chain') {
                        curl_setopt($c, CURLOPT_SSL_VERIFYPEER, false);
                    }
                }
                curl_multi_add_handle($multi, $c);
                $calls[$u] = $c;
            }
            do {
                $status = curl_multi_exec($multi, $running);
                if ($running) {
                    curl_multi_select($multi, 0.5);
                }
            } while ($running && $status === CURLM_OK);
            $errors = array();
            while ($info = curl_multi_info_read($multi)) {
                $errors[(int)array_search($info['handle'], array_values($calls), true)] = $info['result'];
            }
            $next = array();
            foreach (array_keys($calls) as $i => $u) {
                $c = $calls[$u];
                $code = (int)curl_getinfo($c, CURLINFO_RESPONSE_CODE);
                $to = (string)curl_getinfo($c, CURLINFO_REDIRECT_URL);
                $error = isset($errors[$i]) ? $errors[$i] : 0;
                $out[$u] = self::verdict($u, $now[$u], $code, $error);
                $cookies[$u] = curl_getinfo($c, CURLINFO_COOKIELIST);
                if ($code === 0 && !isset($again[$u]) && $error && !in_array($error, self::$dead, true)) {
                    // the talk broke off: once more, in the simplest way. If only the issuer of the certificate is
                    // unknown to this server (old list, incomplete chain) the page is asked for all the same: nothing is sent
                    $again[$u] = in_array($error, array(60, 77), true) && !in_array((int)curl_getinfo($c, CURLINFO_SSL_VERIFYRESULT), array(9, 10, 18, 19, 62), true) ? 'chain' : 'simple';
                    $next[$u] = $now[$u];
                }
                if ($to !== '' && $code >= 300 && $code < 400) {
                    $t = self::target($to);
                    if ($t !== null) {
                        $next[$u] = $t;
                    }
                }
                curl_multi_remove_handle($multi, $c);
            }
            curl_multi_close($multi);
            $now = $next;
        }
        return $out;
    }

    private static function verdict($url, $final, $code, $error)
    {
        $host = GuestLinks::host($final);
        $was = GuestLinks::host($url);
        $moved = $host !== $was && !GuestLinks::inList($host, array($was => true)) && !GuestLinks::inList($was, array($host => true)) ? $host : '';
        if ($code >= 200 && $code < 300) {
            return array($moved !== '' ? 'moved' : 'ok', $code, $moved);
        }
        if ($code === 404 || $code === 410) {
            return array('gone', $code, $moved);
        }
        if ($code >= 500 && $code !== 503) {
            return array('down', $code, $moved);
        }
        if ($code === 0 && in_array($error, self::$dead, true)) {
            return array('down', -(int)$error, $moved);
        }
        if ($code >= 400) {
            // the site is there, but does not want automatic visits, or too many of them
            return array($moved !== '' ? 'moved' : 'refused', $code, $moved);
        }
        // certificate, too many redirects: a person has to look
        // without an answer the number of the cURL error is kept, below zero
        return array('unsure', $code ?: -(int)$error, $moved);
    }

    public function save(array $answers)
    {
        foreach ($answers as $url => $a) {
            $this->modx->db->query('UPDATE ' . $this->store->table('guestposts_links') . ' SET checkedon=' . time() . ', answer=' . $this->store->quote($a[0]) . ', code=' . (int)$a[1] . ', movedto=' . $this->store->quote(substr($a[2], 0, 190))
                // it answers: what a person said about the old warning is over
                . ($a[0] === 'ok' ? ", fine=''" : '')
                . " WHERE hash='" . sha1($url) . "'");
        }
    }
}
