<?php
/**
 * GuestMail - reminders for the owner of the site: posts whose time ends today
 *
 * Never writes to the clients. Each deadline is told once: every mail has the
 * ones of today, and of the days before if nobody visited the site.
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
class GuestMail
{
    private $modx;
    private $store;
    private $cfg;
    private $lang;

    public function __construct($modx, GuestStore $store, array $cfg, array $lang)
    {
        $this->modx = $modx;
        $this->store = $store;
        $this->cfg = $cfg;
        $this->lang = $lang;
    }

    /** the valid addresses of the configuration */
    public static function addresses($text)
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,;\s]+/', (string)$text)), function ($a) { return filter_var($a, FILTER_VALIDATE_EMAIL) !== false; }));
    }

    /** once a day; returns how many posts were in the mail */
    public function run()
    {
        if (!count(self::addresses($this->cfg['mail_to']))) {
            return 0;
        }
        $today = date('Y-m-d');
        $opt = $this->store->options();
        $last = isset($opt['mail_day']) ? $opt['mail_day'] : '';
        if (!GuestPosts::isDay($last)) {
            // from now on: the posts expired long ago are already in the list of the module
            $last = GuestPosts::days($today, -1);
            $this->store->saveOptions(array('mail_day' => $last));
        }
        if ($last >= $today) {
            return 0;
        }
        // two visitors at the same moment: only the one that changes the day goes on
        $table = $this->store->table('guestposts_options');
        $this->modx->db->query('UPDATE ' . $table . ' SET value=' . $this->store->quote($today) . " WHERE name='mail_day' AND value=" . $this->store->quote($last));
        if ((int)$this->modx->db->getAffectedRows() !== 1) {
            return 0;
        }
        $error = 'x';
        try {
            $posts = new GuestPosts($this->modx, $this->store, new GuestLinks($this->modx, $this->store), $this->cfg);
            list($over, $home) = self::due($posts->all($today), $last, $today);
            // a post often stays on the home page by choice: told only if asked for
            $home = $this->cfg['mail_home'] ? $home : array();
            if (!count($over) && !count($home)) {
                return 0;
            }
            $n = count($over) + count($home);
            $error = $this->send($this->subject($over, $home, $today), $this->text($over, $home));
        } finally {
            if ($error !== '' && isset($n) || !isset($posts)) {
                // not sent: the same days come back at the next try
                $this->store->saveOptions(array('mail_day' => $last));
            }
        }
        if ($error === '') {
            $this->store->saveOptions(array('mail_sent' => time()));
            return $n;
        }
        return 0;
    }

    /** "A guest post on My site expires today" */
    private function subject(array $over, array $home, $today)
    {
        $k = count($over) ? 'over' : 'home';
        $list = count($over) ? $over : $home;
        $late = count(array_filter($list, function ($p) use ($k, $today) { return $p[$k === 'over' ? 'until' : 'homeuntil'] < $today; })) > 0;
        return gp_ph($this->lang['mail_' . $k . ($late ? '_late' : '_today') . (count($list) === 1 ? '1' : '')], array('n' => count($list), 'site' => gp_cfg($this->modx, 'site_name', '')));
    }

    /** posts whose time, or whose days on the home page, end today or ended after that day: array(posts, posts) */
    public static function due(array $all, $last, $today)
    {
        $in = function ($day) use ($last, $today) { return $day !== '' && $day > $last && $day <= $today; };
        return array(
            array_filter($all, function ($p) use ($in) { return !$p['closed'] && $p['published'] && ($p['mention'] || count(array_filter($p['paid'], function ($l) { return $l['present']; }))) && $in($p['until']); }),
            array_filter($all, function ($p) use ($in) { return $p['published'] && count($p['home']) && $in($p['homeuntil']); }),
        );
    }

    private function text(array $over, array $home)
    {
        $L = $this->lang;
        $out = array();
        foreach (array(array('mail_over', $over, 'until'), array('mail_home', $home, 'homeuntil')) as $part) {
            if (!count($part[1])) {
                continue;
            }
            $out[] = $L[$part[0]] . "\n";
            foreach ($part[1] as $p) {
                $out[] = '- ' . $p['title'] . ' (' . $p['id'] . ")\n"
                    . ($p['client'] !== '' ? '  ' . $L['h_client'] . ': ' . $p['client'] . "\n" : '') . ($p['invoice'] !== '' ? '  ' . $L['invoice'] . ': ' . $p['invoice'] . "\n" : '')
                    . '  ' . gp_ph($L['mail_until'], array('date' => gp_date($p[$part[2]]))) . "\n  " . gp_site_url($this->modx, $p['id']) . "\n";
            }
        }
        return implode("\n", $out) . "\n" . $L['mail_end'] . (defined('MODX_MANAGER_URL') ? "\n" . MODX_MANAGER_URL : '') . "\n";
    }

    /** a mail to try the address; returns the error, or '' */
    public function test()
    {
        return $this->send(gp_ph($this->lang['mail_test_subject'], array('site' => gp_cfg($this->modx, 'site_name', ''))), $this->lang['mail_test_text'] . "\n");
    }

    private function send($subject, $body)
    {
        $to = self::addresses($this->cfg['mail_to']);
        if (!count($to)) {
            return $this->lang['mail_bad'];
        }
        try {
            if (method_exists($this->modx, 'getMail')) {
                $mail = $this->modx->getMail();
            } else {
                $this->modx->loadExtension('MODxMailer');
                $mail = $this->modx->mail;
            }
            // the page may have sent its own mail before: nobody else must get this one
            $clean = function () use ($mail) {
                $mail->clearAllRecipients();
                $mail->clearReplyTos();
                $mail->clearAttachments();
                $mail->clearCustomHeaders();
                $mail->AltBody = '';
            };
            $clean();
            $ok = $this->modx->sendmail(array('to' => implode(',', $to), 'subject' => $subject, 'body' => $body, 'type' => 'text'));
            $error = $ok ? '' : ((string)$mail->ErrorInfo !== '' ? (string)$mail->ErrorInfo : 'mail()');
            $clean();
            return $error;
        } catch (Throwable $e) {
            return $e->getMessage() !== '' ? $e->getMessage() : 'mail()';
        }
    }
}
