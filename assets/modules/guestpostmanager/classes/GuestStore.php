<?php
/**
 * GuestStore - tables of the module, options, TVs of the articles
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
class GuestStore
{
    private $modx;
    private $tvs = array();
    /** the reminders look at all the articles, whoever is visiting the site */
    public $everything = false;

    public function __construct($modx)
    {
        $this->modx = $modx;
    }

    public function table($name)
    {
        return $this->modx->getFullTableName($name);
    }

    public function rows($sql)
    {
        $out = array();
        $rs = $this->modx->db->query($sql);
        while ($r = $this->modx->db->getRow($rs)) {
            $out[] = $r;
        }
        return $out;
    }

    /** older tables are utf8 with 3 bytes: no emoji */
    public function quote($v)
    {
        if ($v === null) {
            return 'NULL';
        }
        return "'" . $this->modx->db->escape((string)preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', (string)$v)) . "'";
    }

    public function installed($table)
    {
        // getFullTableName() = `database`.`prefix_table`
        $parts = explode('.', str_replace('`', '', $this->table($table)));
        $name = str_replace(array('\\', '_', '%'), array('\\\\', '\\_', '\\%'), end($parts));
        return count($this->rows("SHOW TABLES LIKE '" . $this->modx->db->escape($name) . "'")) > 0;
    }

    public function install()
    {
        if (!$this->installed('guestposts')) {
            // NULL in months or homedays = not indicated, the ones of the configuration
            $this->modx->db->query('CREATE TABLE IF NOT EXISTS ' . $this->table('guestposts') . " (
                `docid` int(10) unsigned NOT NULL,
                `state` varchar(10) NOT NULL DEFAULT '',
                `start` date NULL DEFAULT NULL,
                `months` int(11) NULL DEFAULT NULL,
                `homestart` date NULL DEFAULT NULL,
                `homedays` int(11) NULL DEFAULT NULL,
                `invoice` varchar(190) NOT NULL DEFAULT '',
                `note` text NULL,
                `texthash` char(40) NOT NULL DEFAULT '',
                `editedon` int(11) NOT NULL DEFAULT 0,
                `editedby` int(11) NOT NULL DEFAULT 0,
                PRIMARY KEY (`docid`)
            )");
        }
        if (!$this->installed('guestposts_links')) {
            $this->modx->db->query('CREATE TABLE IF NOT EXISTS ' . $this->table('guestposts_links') . " (
                `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
                `docid` int(10) unsigned NOT NULL,
                `hash` char(40) NOT NULL,
                `url` text NOT NULL,
                `host` varchar(190) NOT NULL DEFAULT '',
                `label` varchar(190) NOT NULL DEFAULT '',
                `rel` varchar(60) NOT NULL DEFAULT '',
                `times` int(11) NOT NULL DEFAULT 1,
                `status` varchar(10) NOT NULL DEFAULT '',
                `present` tinyint(1) NOT NULL DEFAULT 1,
                `seen` int(11) NOT NULL DEFAULT 0,
                `lost` int(11) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `place` (`docid`, `hash`),
                KEY `host` (`host`)
            )");
        }
        // since 0.2: answer of the site of the client
        if (!count($this->rows('SHOW COLUMNS FROM ' . $this->table('guestposts_links') . " LIKE 'answer'"))) {
            $this->modx->db->query('ALTER TABLE ' . $this->table('guestposts_links') . " ADD `answer` varchar(10) NOT NULL DEFAULT '', ADD `code` int(11) NOT NULL DEFAULT 0, ADD `movedto` varchar(190) NOT NULL DEFAULT '', ADD `checkedon` int(11) NOT NULL DEFAULT 0");
        }
        // since 0.3: the client paid for being named, without a link
        if (!count($this->rows('SHOW COLUMNS FROM ' . $this->table('guestposts') . " LIKE 'mention'"))) {
            $this->modx->db->query('ALTER TABLE ' . $this->table('guestposts') . ' ADD `mention` tinyint(1) NOT NULL DEFAULT 0');
        }
        // since 0.4: the client accepts nofollow or sponsored
        if (!count($this->rows('SHOW COLUMNS FROM ' . $this->table('guestposts') . " LIKE 'relok'"))) {
            $this->modx->db->query('ALTER TABLE ' . $this->table('guestposts') . ' ADD `relok` tinyint(1) NOT NULL DEFAULT 0');
        }
        // since 0.5.1: to check again, marked by hand on that day
        if (!count($this->rows('SHOW COLUMNS FROM ' . $this->table('guestposts_links') . " LIKE 'again'"))) {
            $this->modx->db->query('ALTER TABLE ' . $this->table('guestposts_links') . ' ADD `again` int(11) NOT NULL DEFAULT 0');
        }
        // since 0.6: answer of the check that a person looked at and found all right
        if (!count($this->rows('SHOW COLUMNS FROM ' . $this->table('guestposts_links') . " LIKE 'fine'"))) {
            $this->modx->db->query('ALTER TABLE ' . $this->table('guestposts_links') . " ADD `fine` varchar(210) NOT NULL DEFAULT ''");
        }
        // since 0.6: what the client paid; NULL = not indicated
        if (!count($this->rows('SHOW COLUMNS FROM ' . $this->table('guestposts') . " LIKE 'price'"))) {
            $this->modx->db->query('ALTER TABLE ' . $this->table('guestposts') . ' ADD `price` decimal(10,2) NULL DEFAULT NULL');
        }
        // since 0.2: links taken away by the module
        if (!$this->installed('guestposts_undo')) {
            $this->modx->db->query('CREATE TABLE IF NOT EXISTS ' . $this->table('guestposts_undo') . " (
                `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
                `docid` int(10) unsigned NOT NULL,
                `items` longtext NOT NULL,
                `content` longtext NOT NULL,
                `newhash` char(40) NOT NULL DEFAULT '',
                `closed` tinyint(1) NOT NULL DEFAULT 0,
                `createdon` int(11) NOT NULL DEFAULT 0,
                `createdby` int(11) NOT NULL DEFAULT 0,
                `undone` int(11) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `docid` (`docid`)
            )");
        }
        if (!$this->installed('guestposts_options')) {
            $this->modx->db->query('CREATE TABLE IF NOT EXISTS ' . $this->table('guestposts_options') . ' (
                `name` varchar(40) NOT NULL,
                `value` text NOT NULL,
                PRIMARY KEY (`name`)
            )');
        }
    }

    public function options()
    {
        return array_column($this->rows('SELECT name, value FROM ' . $this->table('guestposts_options')), 'value', 'name');
    }

    public function saveOptions(array $values)
    {
        foreach ($values as $k => $v) {
            $this->modx->db->query('REPLACE INTO ' . $this->table('guestposts_options') . ' (name, value) VALUES (' . $this->quote($k) . ', ' . $this->quote($v) . ')');
        }
    }

    /** SQL condition: only the documents this user can see in the tree (alias c) */
    public function access()
    {
        if ($this->everything || empty($_SESSION['mgrRole']) || (int)$_SESSION['mgrRole'] === 1) {
            return '';
        }
        $groups = isset($_SESSION['mgrDocgroups']) ? array_filter(array_map('intval', (array)$_SESSION['mgrDocgroups'])) : array();
        return ' AND (c.privatemgr=0' . (count($groups) ? ' OR c.id IN (SELECT document FROM ' . $this->table('document_groups')
            . ' WHERE document_group IN (' . implode(',', $groups) . '))' : '') . ')';
    }

    /** the ones of these documents that this user can see */
    public function visible(array $ids)
    {
        $ids = array_filter(array_unique(array_map('intval', $ids)));
        return count($ids) ? array_map('intval', array_column($this->rows('SELECT c.id FROM ' . $this->table('site_content') . ' c WHERE c.id IN (' . implode(',', $ids) . ')' . $this->access()), 'id')) : array();
    }

    public function docTitle($id)
    {
        $r = $this->rows('SELECT c.pagetitle FROM ' . $this->table('site_content') . ' c WHERE c.id=' . (int)$id . $this->access());
        return count($r) ? (string)$r[0]['pagetitle'] : '';
    }

    // ------------------------------------------------------------ TVs

    /** a TV by name: array(id, name, type, elements, default) or null */
    public function tv($name)
    {
        $name = trim((string)$name);
        if ($name === '') {
            return null;
        }
        if (!array_key_exists($name, $this->tvs)) {
            $r = $this->rows('SELECT id, name, type, elements, default_text FROM ' . $this->table('site_tmplvars') . ' WHERE name=' . $this->quote($name));
            $this->tvs[$name] = count($r) ? array('id' => (int)$r[0]['id'], 'name' => $r[0]['name'], 'type' => (string)$r[0]['type'], 'elements' => (string)$r[0]['elements'],
                'default' => strpos((string)$r[0]['default_text'], '@') === 0 ? '' : (string)$r[0]['default_text']) : null;
        }
        return $this->tvs[$name];
    }

    /** choices of a menu, value => name; empty when it is a free text or a list made by a binding */
    public static function choices(array $tv)
    {
        $out = array();
        $e = trim($tv['elements']);
        if ($e === '' || $e[0] === '@' || in_array($tv['type'], array('text', 'rawtext', 'textarea', 'richtext', 'date', 'image', 'file', 'url', 'email', 'number'), true)) {
            return $out;
        }
        foreach (explode('||', $e) as $one) {
            $p = explode('==', $one, 2);
            $out[trim(isset($p[1]) ? $p[1] : $p[0])] = trim($p[0]);
        }
        unset($out['']);
        return $out;
    }

    /** values of a TV: docid => value. Only for the articles whose template has the TV; $default = also the default value */
    public function values(array $tv, $default = false)
    {
        $out = array();
        $join = ' FROM ' . $this->table('site_content') . ' c INNER JOIN ' . $this->table('site_tmplvar_templates') . ' t ON t.templateid=c.template AND t.tmplvarid=' . $tv['id'];
        foreach ($this->rows('SELECT c.id, v.value' . $join . ' ' . ($default && $tv['default'] !== '' ? 'LEFT' : 'INNER') . ' JOIN ' . $this->table('site_tmplvar_contentvalues') . ' v ON v.contentid=c.id AND v.tmplvarid=' . $tv['id']) as $r) {
            $out[(int)$r['id']] = $r['value'] === null ? $tv['default'] : (string)$r['value'];
        }
        return $out;
    }

    /** which of these documents have the TV in their template: docid => true */
    public function having(array $tv, array $ids)
    {
        $ids = array_filter(array_map('intval', $ids));
        $rows = count($ids) ? $this->rows('SELECT c.id FROM ' . $this->table('site_content') . ' c INNER JOIN ' . $this->table('site_tmplvar_templates') . ' t ON t.templateid=c.template AND t.tmplvarid=' . $tv['id'] . ' WHERE c.id IN (' . implode(',', $ids) . ')') : array();
        return array_fill_keys(array_map('intval', array_column($rows, 'id')), true);
    }

    public static function split($value)
    {
        return array_values(array_filter(array_map('trim', explode('||', (string)$value)), 'strlen'));
    }

    /** writes the value of a TV in an article; true if something changed */
    public function saveValue(array $tv, $docid, $value)
    {
        $table = $this->table('site_tmplvar_contentvalues');
        $where = ' WHERE tmplvarid=' . $tv['id'] . ' AND contentid=' . (int)$docid;
        $old = $this->rows('SELECT id, value FROM ' . $table . $where);
        if (count($old) ? (string)$old[0]['value'] === (string)$value : (string)$value === $tv['default']) {
            return false;
        }
        if ((string)$value === '' && $tv['default'] === '') {
            $this->modx->db->query('DELETE FROM ' . $table . $where);
        } elseif (count($old)) {
            $this->modx->db->query('UPDATE ' . $table . ' SET value=' . $this->quote($value) . $where);
        } else {
            $this->modx->db->query('INSERT INTO ' . $table . ' SET tmplvarid=' . $tv['id'] . ', contentid=' . (int)$docid . ', value=' . $this->quote($value));
        }
        return true;
    }

    /**
     * Adds and takes away values of a TV with more choices; the others stay.
     * Returns ok, same, full (a TV with one choice, already used for something else)
     */
    public function changeValues(array $tv, $docid, array $add, array $remove)
    {
        $r = $this->rows('SELECT value FROM ' . $this->table('site_tmplvar_contentvalues') . ' WHERE tmplvarid=' . $tv['id'] . ' AND contentid=' . (int)$docid);
        $now = self::split(count($r) ? $r[0]['value'] : $tv['default']);
        $new = array_values(array_unique(array_merge(array_diff($now, $remove), $add)));
        if (count($new) > 1 && count($new) > count($now) && in_array($tv['type'], array('option', 'dropdown', 'listbox', 'text'), true)) {
            return 'full';
        }
        if ($new === $now) {
            return 'same';
        }
        return $this->saveValue($tv, $docid, implode('||', $new)) ? 'ok' : 'same';
    }
}
