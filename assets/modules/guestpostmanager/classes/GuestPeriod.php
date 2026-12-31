<?php
/**
 * GuestPeriod - a period of time, from a day to a day; each end can be open.
 * Used for the start of the agreements in "Clients"
 */
class GuestPeriod
{
    public $from = '';
    public $to = '';

    public function __construct($from = '', $to = '')
    {
        $this->from = self::day($from);
        $this->to = self::day($to);
        if ($this->from !== '' && $this->to !== '' && $this->from > $this->to) {
            list($this->from, $this->to) = array($this->to, $this->from);
        }
    }

    /** a real day as YYYY-MM-DD, or '' */
    private static function day($s)
    {
        return is_string($s) && preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $s, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ? $s : '';
    }

    public function on()
    {
        return $this->from !== '' || $this->to !== '';
    }

    /** without a day a post is in no period */
    public function has($day)
    {
        $day = substr((string)$day, 0, 10);
        return !$this->on() || ($day !== '' && ($this->from === '' || $day >= $this->from) && ($this->to === '' || $day <= $this->to));
    }

    public function query()
    {
        return ($this->from !== '' ? '&gp_from=' . $this->from : '') . ($this->to !== '' ? '&gp_to=' . $this->to : '');
    }

    /** the year, if the period is exactly one year; or 0 */
    public function year()
    {
        $y = substr($this->from, 0, 4);
        return $y !== '' && $this->from === $y . '-01-01' && $this->to === $y . '-12-31' ? (int)$y : 0;
    }

    /** the years of these days, the newest first */
    public function years(array $days)
    {
        $out = array_filter(array_unique(array_map(function ($d) { return (int)substr((string)$d, 0, 4); }, $days)));
        if ($this->year()) {
            $out[] = $this->year();
        }
        $out = array_values(array_unique($out));
        rsort($out);
        return $out;
    }

    /** the period in words */
    public function text(array $lang)
    {
        if ($this->year()) {
            return (string)$this->year();
        }
        return trim(($this->from !== '' ? $lang['p_from'] . ' ' . gp_date($this->from) : '') . ' ' . ($this->to !== '' ? $lang['p_to'] . ' ' . gp_date($this->to) : ''));
    }
}
