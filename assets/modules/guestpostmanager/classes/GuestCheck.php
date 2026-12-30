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
        // PHP turns numeric keys into numbers, an address is never one
        return array(array_slice(array_keys($urls), 0, self::BATCH), max(0, count($urls) - self::BATCH));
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
        if (!$test && filter_var($ip, FILTER_VALIDATE_IP) && !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }
        return $url;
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
        for ($step = 0; $step < 6 && count($now); $step++) {
            $multi = curl_multi_init();
            $calls = array();
            foreach ($now as $u => $t) {
                $c = curl_init($t);
                curl_setopt_array($c, array(
                    CURLOPT_TIMEOUT => self::SECONDS, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_FOLLOWLOCATION => false, CURLOPT_RETURNTRANSFER => true, CURLOPT_ENCODING => '',
                    CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; LinkCheck/1.0)', CURLOPT_HTTPHEADER => array('Accept: text/html,*/*;q=0.8'),
                    // the answer is enough, the page is not needed
                    CURLOPT_WRITEFUNCTION => function () { return 0; },
                ));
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
                $out[$u] = self::verdict($u, $now[$u], $code, isset($errors[$i]) ? $errors[$i] : 0);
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
        if ($code === 0 && in_array($error, array(CURLE_COULDNT_RESOLVE_HOST, CURLE_COULDNT_CONNECT, CURLE_OPERATION_TIMEOUTED), true)) {
            return array('down', 0, $moved);
        }
        // refused to a program, certificate, too many redirects: a person has to look
        return array('unsure', $code, $moved);
    }

    public function save(array $answers)
    {
        foreach ($answers as $url => $a) {
            $this->modx->db->query('UPDATE ' . $this->store->table('guestposts_links') . ' SET checkedon=' . time() . ', answer=' . $this->store->quote($a[0]) . ', code=' . (int)$a[1] . ', movedto=' . $this->store->quote(substr($a[2], 0, 190))
                . " WHERE hash='" . sha1($url) . "'");
        }
    }
}
