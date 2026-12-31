<?php
/**
 * GuestSections - the part of the site to work on: folders of the tree, with
 * everything inside them, and years in which the articles were created
 */
class GuestSections
{
    public $folders = array();
    public $from = 0;
    public $to = 0;
    /** false = the years are kept in the address, but not used ("Clients" has its own period) */
    public $useYears = true;
    private $modx;
    private $store;
    /** id => array(parent, pagetitle, year, menuindex); false = not found */
    private $docs = array();

    public function __construct($modx, $store)
    {
        $this->modx = $modx;
        $this->store = $store;
    }

    /** the choice as it comes from the address or from the form */
    public function choose($folders, $from, $to)
    {
        $list = is_array($folders) ? $folders : explode('-', is_string($folders) ? $folders : '');
        $list = array_filter(array_map(function ($i) {
            return is_scalar($i) ? (int)$i : 0;
        }, $list), function ($i) {
            return $i > 0;
        });
        $this->folders = array_slice(array_values(array_unique($list)), 0, 100);
        $this->from = is_string($from) && preg_match('/^\d{4}$/', $from) ? (int)$from : 0;
        $this->to = is_string($to) && preg_match('/^\d{4}$/', $to) ? (int)$to : 0;
        if ($this->from && $this->to && $this->from > $this->to) {
            list($this->from, $this->to) = array($this->to, $this->from);
        }
    }

    public function on()
    {
        return count($this->folders) || ($this->useYears && ($this->from || $this->to));
    }

    public function query()
    {
        return (count($this->folders) ? '&gp_sec=' . implode('-', $this->folders) : '') . ($this->from ? '&gp_yf=' . $this->from : '') . ($this->to ? '&gp_yt=' . $this->to : '');
    }

    /** reads these documents and all the folders above them */
    public function load(array $ids)
    {
        $ids = array_unique(array_map('intval', $ids));
        while (count($ids = array_filter($ids, function ($i) { return $i > 0 && !isset($this->docs[$i]); }))) {
            $up = array();
            foreach (array_chunk($ids, 500) as $some) {
                foreach ($some as $i) {
                    $this->docs[$i] = false;
                }
                $rs = $this->modx->db->query('SELECT id, parent, pagetitle, createdon, menuindex FROM ' . $this->modx->getFullTableName('site_content') . ' WHERE id IN (' . implode(',', $some) . ')');
                while ($r = $this->modx->db->getRow($rs)) {
                    $this->docs[(int)$r['id']] = array((int)$r['parent'], $r['pagetitle'], (int)$r['createdon'] > 31622400 ? (int)date('Y', (int)$r['createdon']) : 0, (int)$r['menuindex']);
                    $up[(int)$r['parent']] = (int)$r['parent'];
                }
            }
            $ids = $up;
        }
    }

    public function year($id)
    {
        $this->load(array($id));
        return !empty($this->docs[$id]) ? $this->docs[$id][2] : 0;
    }

    public function inYears($id)
    {
        if (!$this->useYears || (!$this->from && !$this->to)) {
            return true;
        }
        $y = $this->year($id);
        return $y && (!$this->from || $y >= $this->from) && (!$this->to || $y <= $this->to);
    }

    /** the folders above a document, the nearest first */
    public function above($id)
    {
        $this->load(array($id));
        $out = array();
        while (!empty($this->docs[$id]) && ($id = $this->docs[$id][0]) && !isset($out[$id])) {
            $out[$id] = $id;
        }
        return $out;
    }

    /** a document is in its own section too: the page of a section may have products */
    public function has($id)
    {
        $id = (int)$id;
        if (!$this->on()) {
            return true;
        }
        if ($id < 1 || !$this->inYears($id)) {
            return false;
        }
        return !count($this->folders) || in_array($id, $this->folders, true) || count(array_intersect($this->above($id), $this->folders)) > 0;
    }

    /**
     * The folders with something inside, in the order of the tree.
     * $items: docid => array(how many, how many to check). List of array(id, title, depth, all, due, path)
     */
    public function tree(array $items)
    {
        $this->load(array_merge(array_keys($items), $this->folders));
        $sum = array();
        $folder = array_fill_keys($this->folders, true);
        foreach ($items as $id => $n) {
            $above = $this->above($id);
            $folder += array_fill_keys($above, true);
            if (!$this->inYears($id)) {
                continue;
            }
            foreach ($above + array($id => $id) as $f) {
                $sum[$f] = isset($sum[$f]) ? array($sum[$f][0] + $n[0], $sum[$f][1] + $n[1]) : array($n[0], $n[1]);
            }
        }
        $folder = array_filter($folder, function ($i) { return !empty($this->docs[$i]); }, ARRAY_FILTER_USE_KEY);
        // names only of the folders this user can see
        $seen = array();
        foreach (array_chunk(array_keys($folder), 500) as $some) {
            $rs = $this->modx->db->query('SELECT c.id FROM ' . $this->modx->getFullTableName('site_content') . ' c WHERE c.id IN (' . implode(',', $some) . ')' . $this->store->access());
            while ($r = $this->modx->db->getRow($rs)) {
                $seen[(int)$r['id']] = true;
            }
        }
        $children = array();
        foreach (array_keys($folder) as $f) {
            foreach ($this->above($f) as $p) {
                if (isset($folder[$p])) {
                    break;
                }
                $p = 0;
            }
            $children[isset($p) ? $p : 0][] = $f;
            unset($p);
        }
        $out = array();
        $walk = function ($parent, $depth, $path) use (&$walk, &$out, $children, $seen, $sum) {
            $list = isset($children[$parent]) ? $children[$parent] : array();
            usort($list, function ($a, $b) {
                return array($this->docs[$a][3], $a) <=> array($this->docs[$b][3], $b);
            });
            foreach ($list as $f) {
                $n = isset($sum[$f]) ? $sum[$f] : array(0, 0);
                $show = isset($seen[$f]);
                if ($show) {
                    $out[] = array($f, trim($this->docs[$f][1]), $depth, $n[0], $n[1], $path);
                }
                $walk($f, $depth + ($show ? 1 : 0), $show ? ($path !== '' ? $path . ' / ' : '') . trim($this->docs[$f][1]) : $path);
            }
        };
        $walk(0, 0, '');
        return $out;
    }

    /** the years of these documents, the newest first */
    public function years(array $ids)
    {
        $this->load($ids);
        $out = array_filter(array_unique(array_merge(array_map(array($this, 'year'), $ids), array($this->from, $this->to))));
        // no gaps: "to 2023" makes sense also when nothing was created in 2023
        return count($out) ? range(max($out), max(min($out), max($out) - 60)) : array();
    }

    /** name of a folder with the one above it: "Costumi" can be in more sections */
    public function name($id)
    {
        $up = $this->above($id);
        $up = count($up) ? trim((string)$this->store->docTitle(reset($up))) : '';
        $title = trim((string)$this->store->docTitle($id));
        return ($up !== '' ? $up . ' / ' : '') . ($title !== '' ? $title : '#' . $id);
    }

    /** the choice in words */
    public function text(array $lang)
    {
        $this->load($this->folders);
        $out = array();
        foreach ($this->folders as $f) {
            $out[] = $this->name($f);
        }
        $out = count($out) ? array(implode(', ', $out)) : array();
        if ($this->useYears && ($this->from || $this->to)) {
            $out[] = $this->from === $this->to ? (string)$this->from : trim(($this->from ? $lang['y_from'] . ' ' . $this->from : '') . ' ' . ($this->to ? $lang['y_to'] . ' ' . $this->to : ''));
        }
        return implode(', ', $out);
    }
}
