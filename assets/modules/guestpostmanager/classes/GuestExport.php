<?php
/**
 * GuestExport - list of the guest posts as Excel, CSV or PDF
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
class GuestExport
{
    private $modx;
    private $lang;

    public function __construct($modx, array $lang)
    {
        $this->modx = $modx;
        $this->lang = $lang;
    }

    /** columns: key => title */
    public static function columns(array $lang)
    {
        $out = array();
        foreach (array('id', 'title', 'url', 'client', 'kind', 'links', 'rel', 'start', 'until', 'time', 'home', 'state', 'invoice', 'price', 'note') as $k) {
            $out[$k] = $lang['x_' . $k];
        }
        return $out;
    }

    /** columns of the tab "Find", one row for each link */
    public static function linkColumns(array $lang)
    {
        return array('site' => $lang['h_site'], 'link' => $lang['x_link'], 'words' => $lang['x_words'], 'rel' => $lang['x_rel'], 'answer' => $lang['x_answer'], 'again' => $lang['s_links_again'],
            'id' => $lang['x_id'], 'title' => $lang['x_title'], 'url' => $lang['x_url'], 'start' => $lang['x_start'], 'state' => $lang['x_state']);
    }

    public static function linkDefaults()
    {
        return array('site', 'link', 'words', 'rel', 'title', 'url', 'start');
    }

    private function linkCell(array $a, array $l, $k)
    {
        $L = $this->lang;
        switch ($k) {
            case 'site': return $l['host'];
            case 'link': return $l['url'];
            case 'words': return $l['label'];
            case 'rel': return $l['rel'] === '' ? $L['rel_normal'] : $l['rel'];
            case 'answer': return !(int)$l['checkedon'] ? '' : ($l['answer'] === 'ok' ? $L['yes'] : trim(html_entity_decode(strip_tags(gp_answer($l, $L)), ENT_QUOTES, 'UTF-8')));
            case 'again': return array((int)$l['again'] ? date('Y-m-d', (int)$l['again']) : '');
            case 'id': return $a['id'];
            case 'title': return $a['title'];
            case 'url': return gp_site_url($this->modx, $a['id']);
            case 'start': return array($a['online']);
        }
        return $L['s_links_' . $a['state']] . ($a['published'] ? '' : ', ' . $L['unpublished']);
    }

    /** the links of the tab "Find"; $rows = array(article, link) */
    public function sendLinks(array $rows, array $keys, $format, $name, array $lines)
    {
        $titles = array_intersect_key(self::linkColumns($this->lang), array_flip($keys));
        $out = array();
        foreach ($rows as $r) {
            $row = array();
            foreach (array_keys($titles) as $k) {
                $row[] = $this->linkCell($r[0], $r[1], $k);
            }
            $out[] = $row;
        }
        $this->file(array_values($titles), $out, $format, $name, $lines);
    }

    public static function defaults()
    {
        return array('title', 'url', 'client', 'links', 'start', 'until', 'home', 'state', 'invoice');
    }

    /** what a client can read: no notes, no state; see also $client in send() */
    public static function forClient()
    {
        return array('title', 'url', 'links', 'start', 'until', 'home', 'invoice');
    }

    public static function formats()
    {
        return class_exists('ZipArchive') ? array('xlsx', 'csv', 'pdf') : array('csv', 'pdf');
    }

    /** a column of a post: text, whole number, price (float) or array(day) */
    private function cell(array $p, $k)
    {
        $L = $this->lang;
        switch ($k) {
            case 'id': return $p['id'];
            case 'title': return $p['title'];
            case 'url': return $p['deleted'] ? '' : gp_site_url($this->modx, $p['id']);
            case 'client': return $p['client'];
            case 'kind': return implode(', ', array_map(function ($x) use ($L) { return $L['kind_' . $x]; }, $p['kinds'])) . ($p['mention'] ? ', ' . $L['mention'] : '');
            case 'links': return $p['mention'] && !count($p['paid']) ? $L['mention'] : implode("\n", array_map(function ($l) use ($L) { return $l['url'] . ($l['present'] ? '' : ' (' . gp_ph($L['lost_on'], array('date' => date('d/m/Y', (int)$l['lost']))) . ')'); }, $p['paid']));
            case 'rel': return implode("\n", array_map(function ($l) use ($L) { return $l['rel'] === '' ? $L['rel_normal'] : $l['rel']; }, $p['paid']));
            case 'start': return array($p['start']);
            case 'until': return $p['draft'] ? '' : ($p['until'] === '' ? $L['forever'] : array($p['until']));
            case 'time': return $p['draft'] ? '' : gp_months($p['months'], $L);
            case 'home': return array($p['homeuntil']);
            case 'state':
                $out = $p['closed'] ? array($L['closed']) : ($p['draft'] ? array($L['draft']) : array());
                foreach ($p['flags'] as $f) {
                    $out[] = $L['fl_' . gp_flag($p, $f)];
                }
                return count($out) ? implode(', ', $out) : ($p['running'] ? $L['s_posts_running'] : '');
            case 'invoice': return $p['invoice'];
            case 'price': return $p['price'] === null ? '' : $p['price'];
        }
        return $p['note'];
    }

    /**
     * Sends the file and ends the request.
     * $lines: what the list is, written at the top of the PDF
     * $client: the file is for the client, so links that are not in the article are
     * left out
     */
    public function send(array $posts, array $keys, $format, $name, array $lines, $client = false)
    {
        $titles = array_intersect_key(self::columns($this->lang), array_flip($keys));
        $rows = array();
        foreach ($posts as $p) {
            if ($client) {
                $p['paid'] = array_filter($p['paid'], function ($l) { return $l['present']; });
            }
            $row = array();
            foreach (array_keys($titles) as $k) {
                $row[] = $this->cell($p, $k);
            }
            $rows[] = $row;
        }
        $this->file(array_values($titles), $rows, $format, $name, $lines);
    }

    private function file(array $titles, array $rows, $format, $name, array $lines)
    {
        $text = function ($v) { return is_array($v) ? gp_date($v[0]) : (is_float($v) ? gp_money($v, $this->lang, true) : (string)$v); };
        if ($format === 'xlsx') {
            $file = self::xlsx($titles, $rows);
            $type = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        } elseif ($format === 'pdf') {
            $pdf = new GuestPdf((string)gp_cfg($this->modx, 'site_name', ''), $lines, $titles);
            foreach ($rows as $row) {
                $pdf->row(array_map($text, $row));
            }
            $file = $pdf->finish();
            $type = 'application/pdf';
        } else {
            $format = 'csv';
            // Excel reads UTF-8 only with these three bytes
            $file = "\xEF\xBB\xBF" . self::line($titles);
            foreach ($rows as $row) {
                $file .= self::line(array_map(array(__CLASS__, 'plain'), array_map($text, $row)));
            }
            $type = 'text/csv; charset=UTF-8';
        }
        $name = trim(mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F\\\\\/:*?"<>|\s]+/u', ' ', $name)), 0, 80, 'UTF-8'), ' .') . ' ' . date('Y-m-d') . '.' . $format;
        gp_end_buffers();
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Content-Type: ' . $type);
        // the plain name is only for old browsers
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9 ._()-]+/', '_', $name) . "\"; filename*=UTF-8''" . rawurlencode($name));
        header('Content-Length: ' . strlen($file));
        echo $file;
        exit;
    }

    private static function line(array $row)
    {
        return implode(';', array_map(function ($v) { return '"' . str_replace('"', '""', $v) . '"'; }, $row)) . "\r\n";
    }

    /** a formula must stay text in a spreadsheet */
    private static function plain($v)
    {
        $v = trim($v);
        return $v !== '' && strpos("=+-@\t\r", $v[0]) !== false && !preg_match('/^[+-]?[\d\s().\/-]+$/D', $v) ? "'" . $v : $v;
    }

    /** a workbook with one sheet; the days are real dates, texts are never formulas */
    private static function xlsx(array $titles, array $rows)
    {
        $x = function ($v) {
            $v = (string)preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', mb_convert_encoding((string)$v, 'UTF-8', 'UTF-8'));
            return htmlspecialchars(mb_substr($v, 0, 32000, 'UTF-8'), ENT_QUOTES | ENT_XML1, 'UTF-8');
        };
        $col = function ($i) { return ($i > 25 ? chr(64 + intdiv($i, 26)) : '') . chr(65 + $i % 26); };
        $wide = array();
        $data = '';
        foreach (array_merge(array($titles), $rows) as $n => $row) {
            $data .= '<row r="' . ($n + 1) . '">';
            foreach ($row as $i => $v) {
                $at = ' r="' . $col($i) . ($n + 1) . '"';
                $long = 10;
                if (is_array($v)) {
                    if ($v[0] !== '') {
                        $data .= '<c' . $at . ' s="2"><v>' . (int)round((strtotime($v[0] . ' 00:00:00 UTC') / 86400) + 25569) . '</v></c>';
                    }
                } elseif (is_int($v)) {
                    $data .= '<c' . $at . '><v>' . $v . '</v></c>';
                } elseif (is_float($v)) {
                    $data .= '<c' . $at . ' s="4"><v>' . number_format($v, 2, '.', '') . '</v></c>';
                } elseif ($v !== '') {
                    $data .= '<c' . $at . ' t="inlineStr" s="' . ($n ? 3 : 1) . '"><is><t xml:space="preserve">' . $x($v) . '</t></is></c>';
                    $long = max(array_map(function ($s) { return mb_strlen($s, 'UTF-8'); }, explode("\n", $v)));
                }
                $wide[$i] = min(60, max(isset($wide[$i]) ? $wide[$i] : 11, $long + 2));
            }
            $data .= '</row>';
        }
        $cols = '';
        foreach ($wide as $i => $w) {
            $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
        }
        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $rels = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $pack = 'http://schemas.openxmlformats.org/package/2006/';
        $files = array(
            '[Content_Types].xml' => '<Types xmlns="' . $pack . 'content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels' => '<Relationships xmlns="' . $pack . 'relationships"><Relationship Id="rId1" Type="' . $rels . '/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<workbook xmlns="' . $main . '" xmlns:r="' . $rels . '"><sheets><sheet name="Guest post" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="' . $pack . 'relationships"><Relationship Id="rId1" Type="' . $rels . '/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="' . $rels . '/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml' => '<styleSheet xmlns="' . $main . '"><numFmts count="1"><numFmt numFmtId="164" formatCode="dd/mm/yyyy"/></numFmts><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
                . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
                . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="5"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
                . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="left" vertical="top"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf><xf numFmtId="4" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="top"/></xf></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
            'xl/worksheets/sheet1.xml' => '<worksheet xmlns="' . $main . '"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>' . $cols . '</cols><sheetData>' . $data . '</sheetData>'
                . '<autoFilter ref="A1:' . $col(count($titles) - 1) . (count($rows) + 1) . '"/></worksheet>',
        );
        $tmp = tempnam(sys_get_temp_dir(), 'gpm');
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($files as $name => $body) {
            $zip->addFromString($name, $head . $body);
        }
        $zip->close();
        $out = (string)file_get_contents($tmp);
        unlink($tmp);
        return $out;
    }
}
