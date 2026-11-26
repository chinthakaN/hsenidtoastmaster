<?php
// Builds an editable Word (.docx) agenda with ZipArchive and plain WordprocessingML.
// Layout follows Meeting 66: header band, left sidebar + agenda, speaker table, page 2 language corner.

const DOCX_MAROON = '772432';
const DOCX_NAVY = '004165';
const DOCX_SIDEBAR = 'EEF1F3';

function dx(string $s): string
{
    return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

/** One run. $o: b, i, color, size (half-points), caps. Newlines become line breaks. */
function dx_run(string $text, array $o = []): string
{
    $rpr = '';
    if (!empty($o['b'])) $rpr .= '<w:b/>';
    if (!empty($o['i'])) $rpr .= '<w:i/>';
    if (!empty($o['caps'])) $rpr .= '<w:caps/>';
    if (!empty($o['color'])) $rpr .= '<w:color w:val="' . $o['color'] . '"/>';
    if (!empty($o['size'])) $rpr .= '<w:sz w:val="' . (int)$o['size'] . '"/><w:szCs w:val="' . (int)$o['size'] . '"/>';
    $body = [];
    foreach (explode("\n", $text) as $p) {
        $body[] = '<w:t xml:space="preserve">' . dx($p) . '</w:t>';
    }
    return '<w:r>' . ($rpr ? "<w:rPr>$rpr</w:rPr>" : '') . implode('<w:br/>', $body) . '</w:r>';
}

/** Paragraph from runs. $o: align, after/before (twips), indent, pagebreak. */
function dx_p(string $runs, array $o = []): string
{
    $ppr = '<w:spacing w:before="' . (int)($o['before'] ?? 0) . '" w:after="' . (int)($o['after'] ?? 40) . '"/>';
    if (!empty($o['indent'])) $ppr .= '<w:ind w:left="' . (int)$o['indent'] . '"/>';
    if (!empty($o['align'])) $ppr .= '<w:jc w:val="' . $o['align'] . '"/>';
    if (!empty($o['pagebreak'])) $ppr = '<w:pageBreakBefore/>' . $ppr;
    return "<w:p><w:pPr>$ppr</w:pPr>$runs</w:p>";
}

function dx_cell(string $content, int $width, array $o = []): string
{
    $tcpr = '<w:tcW w:w="' . $width . '" w:type="dxa"/>';
    if (!empty($o['span'])) $tcpr .= '<w:gridSpan w:val="' . (int)$o['span'] . '"/>';
    if (!empty($o['fill'])) $tcpr .= '<w:shd w:val="clear" w:color="auto" w:fill="' . $o['fill'] . '"/>';
    $tcpr .= '<w:tcMar><w:top w:w="22" w:type="dxa"/><w:left w:w="80" w:type="dxa"/><w:bottom w:w="22" w:type="dxa"/><w:right w:w="90" w:type="dxa"/></w:tcMar>';
    if (!str_ends_with($content, '</w:p>')) {
        $content .= '<w:p/>'; // a cell must end with a paragraph
    }
    return "<w:tc><w:tcPr>$tcpr</w:tcPr>$content</w:tc>";
}

/** $rows: list of row strings (concatenated cells). $borders: 'grid' | 'none' | 'rows'. */
function dx_table(array $widths, array $rows, string $borders = 'grid', bool $headerRow = false, bool $cantSplit = true): string
{
    $line = fn($v, $col = 'C9CED3') => $v ? 'w:val="single" w:sz="4" w:color="' . $col . '"' : 'w:val="nil"';
    [$outer, $h, $v] = match ($borders) {
        'none' => [false, false, false],
        'rows' => [true, true, false],
        default => [true, true, true],
    };
    $b = '<w:tblBorders><w:top ' . $line($outer) . '/><w:left ' . $line($outer && $v) . '/><w:bottom ' . $line($outer) . '/><w:right ' . $line($outer && $v) . '/>'
        . '<w:insideH ' . $line($h, 'DDE1E4') . '/><w:insideV ' . $line($v) . '/></w:tblBorders>';
    $grid = implode('', array_map(fn($w) => '<w:gridCol w:w="' . $w . '"/>', $widths));
    $out = '<w:tbl><w:tblPr><w:tblW w:w="' . array_sum($widths) . '" w:type="dxa"/><w:tblLayout w:type="fixed"/>' . $b . '</w:tblPr><w:tblGrid>' . $grid . '</w:tblGrid>';
    foreach ($rows as $n => $cells) {
        $trpr = ($cantSplit ? '<w:cantSplit/>' : '') . ($headerRow && $n === 0 ? '<w:tblHeader/>' : '');
        $out .= "<w:tr><w:trPr>$trpr</w:trPr>$cells</w:tr>";
    }
    return $out . '</w:tbl>';
}

function dx_cards(int $g, int $a, int $r): string
{
    return dx_run('● ', ['color' => '2E9E4F', 'size' => 16]) . dx_run(fmt_dur($g) . '  ', ['size' => 16])
        . dx_run('● ', ['color' => 'F0A400', 'size' => 16]) . dx_run(fmt_dur($a) . '  ', ['size' => 16])
        . dx_run('● ', ['color' => 'D0312D', 'size' => 16]) . dx_run(fmt_dur($r), ['size' => 16]);
}

function dx_holders(array $holders, ?string $role): string
{
    return $role ? implode(', ', $holders[$role] ?? []) : '';
}

/**
 * $b keys: meeting, club, officers, computed, speeches, holders, rules (timing rules by segment).
 * Returns the .docx file contents.
 */
function build_docx(array $b): string
{
    $m = $b['meeting'];
    $c = $b['club'];
    $comp = $b['computed'];
    $holders = $b['holders'] ?? [];
    $rules = $b['rules'] ?? [];
    $W = 10466; // A4 width minus 0.5" margins, in twips
    $side = 2750;
    $main = $W - $side;

    // Header band
    $hdrLeft = dx_p(dx_run($c['name'] ?? '', ['b' => true, 'size' => 30, 'color' => 'FFFFFF']), ['after' => 0])
        . dx_p(dx_run('Club No. ' . ($c['club_no'] ?? '') . '  ·  Area ' . ($c['area'] ?? '') . '  ·  District ' . ($c['district'] ?? ''), ['size' => 17, 'color' => 'FFFFFF']), ['after' => 0]);
    $hdrRight = dx_p(dx_run('Meeting ' . $m['number'], ['b' => true, 'size' => 26, 'color' => 'FFFFFF']), ['align' => 'right', 'after' => 0])
        . dx_p(dx_run($m['meeting_type'] . ' meeting', ['size' => 18, 'color' => 'FFFFFF']), ['align' => 'right', 'after' => 0]);
    $body = dx_table([6466, 4000], [dx_cell($hdrLeft, 6466, ['fill' => DOCX_MAROON]) . dx_cell($hdrRight, 4000, ['fill' => DOCX_MAROON])], 'none');
    if (!empty($m['theme'])) {
        $body .= dx_p(dx_run($m['theme'], ['b' => true, 'size' => 34, 'color' => DOCX_MAROON]), ['align' => 'center', 'before' => 80, 'after' => 80]);
    }

    // Sidebar
    $label = fn($t, $before = 0) => dx_p(dx_run($t, ['b' => true, 'size' => 16, 'color' => DOCX_NAVY]), ['before' => $before, 'after' => 20]);
    $sb = $label('DATE')
        . dx_p(dx_run(date('l, j F Y', strtotime($m['meeting_date'])), ['b' => true, 'size' => 19]), ['after' => 40])
        . dx_p(dx_run(fmt_time(parse_clock($m['start_time'])) . ' – ' . fmt_time($comp['end_sec']), ['size' => 18]), ['after' => 160])
        . $label('CLUB OFFICERS');
    foreach ($b['officers'] ?? [] as $o) {
        if (trim((string)$o['display_name']) === '') continue;
        $sb .= dx_p(dx_run($o['title'], ['b' => true, 'size' => 15, 'color' => DOCX_MAROON])
            . dx_run("\n" . $o['display_name'] . (!empty($o['phone']) ? "\n" . $o['phone'] : ''), ['size' => 16]), ['after' => 70]);
    }
    if (!empty($c['meeting_schedule'])) {
        $sb .= $label('MEETING SCHEDULE', 100) . dx_p(dx_run($c['meeting_schedule'], ['size' => 16]), ['after' => 60]);
    }
    $note = trim((string)($c['attendance_note'] ?? '') . (!empty($m['online_allowed']) ? ' Online attendance is available.' : ''));
    if ($note !== '') {
        $sb .= dx_p(dx_run($note, ['size' => 16, 'i' => true]), ['after' => 100]);
    }
    if (!empty($c['mission'])) {
        $sb .= $label('CLUB MISSION', 60) . dx_p(dx_run($c['mission'], ['size' => 15]), ['after' => 100]);
    }
    $sb .= dx_p(dx_run(($c['website_url'] ?? '') ?: 'www.toastmasters.org', ['size' => 15, 'color' => DOCX_NAVY]));

    // Agenda table, nested in the main column
    $aw = [950, $main - 950 - 900 - 2150 - 180, 900, 2150];
    $hdrCell = fn($t, $w) => dx_cell(dx_p(dx_run($t, ['b' => true, 'size' => 16, 'color' => 'FFFFFF']), ['after' => 0]), $w, ['fill' => DOCX_NAVY]);
    $rows = [$hdrCell('Time', $aw[0]) . $hdrCell('Agenda item', $aw[1]) . $hdrCell('Duration', $aw[2]) . $hdrCell('Role holder', $aw[3])];
    foreach (flatten_items($comp['items']) as $it) {
        $title = dx_run($it['title'], ['size' => 17, 'b' => $it['depth'] === 0]);
        if (!empty($it['card_segment']) && isset($rules[$it['card_segment']])) {
            $r = $rules[$it['card_segment']];
            $title .= '<w:r><w:br/></w:r>' . dx_cards((int)$r['green_sec'], (int)$r['amber_sec'], (int)$r['red_sec']);
        }
        $rows[] = dx_cell(dx_p(dx_run(fmt_time($it['start_sec']), ['size' => 17]), ['after' => 0]), $aw[0])
            . dx_cell(dx_p($title, ['after' => 0, 'indent' => $it['depth'] ? 240 : 0]), $aw[1])
            . dx_cell(dx_p(dx_run($it['duration_sec'] ? fmt_dur($it['duration_sec']) : '—', ['size' => 17]), ['after' => 0]), $aw[2])
            . dx_cell(dx_p(dx_run(dx_holders($holders, $it['role_code']), ['size' => 17]), ['after' => 0]), $aw[3]);
        foreach ($it['speeches'] ?? [] as $n => $s) {
            $t = dx_run('Speech ' . ($n + 1) . ': ', ['size' => 17]) . dx_run($s['speaker_name'], ['size' => 17, 'b' => true])
                . dx_run("\n" . trim($s['pathway'] . ' · ' . $s['level_project'], ' ·') . ' · ' . $s['min_minutes'] . '–' . $s['max_minutes'] . ' min', ['size' => 15, 'color' => '5D6670'])
                . '<w:r><w:br/></w:r>' . dx_cards($s['cards']['green'], $s['cards']['amber'], $s['cards']['red']);
            $rows[] = dx_cell(dx_p(dx_run(fmt_time($s['start_sec']), ['size' => 17]), ['after' => 0]), $aw[0])
                . dx_cell(dx_p($t, ['after' => 0, 'indent' => 240]), $aw[1])
                . dx_cell(dx_p(dx_run(fmt_dur($s['max_minutes'] * 60), ['size' => 17]), ['after' => 0]), $aw[2])
                . dx_cell(dx_p(dx_run($s['evaluators'] ? 'Evaluator: ' . implode(', ', array_column($s['evaluators'], 'name')) : '—', ['size' => 16]), ['after' => 0]), $aw[3]);
        }
    }
    $rows[] = dx_cell(dx_p(dx_run(fmt_time($comp['end_sec']), ['b' => true, 'size' => 17]), ['after' => 0]), $aw[0])
        . dx_cell(dx_p(dx_run('End of meeting', ['b' => true, 'size' => 17]), ['after' => 0]), $aw[1] + $aw[2] + $aw[3], ['span' => 3]);
    $agenda = dx_table($aw, $rows, 'rows', true);

    $body .= dx_table([$side, $main], [dx_cell($sb, $side, ['fill' => DOCX_SIDEBAR]) . dx_cell($agenda . '<w:p/>', $main)], 'none', false, false);

    // Speaker table
    if (!empty($b['speeches'])) {
        $sw = [2300, 2300, 1500, 1300, 3066];
        $body .= dx_p(dx_run('Prepared speeches', ['b' => true, 'size' => 24, 'color' => DOCX_MAROON]), ['pagebreak' => true, 'after' => 80]);
        $srows = [$hdrCell('Speaker', $sw[0]) . $hdrCell('Pathway', $sw[1]) . $hdrCell('Project', $sw[2]) . $hdrCell('Time', $sw[3]) . $hdrCell('Evaluator', $sw[4])];
        $cell = fn($t, $w) => dx_cell(dx_p(dx_run($t, ['size' => 18]), ['after' => 0]), $w);
        foreach ($b['speeches'] as $s) {
            $srows[] = $cell($s['speaker_name'] . ($s['title'] ? "\n“" . $s['title'] . '”' : ''), $sw[0]) . $cell($s['pathway'], $sw[1]) . $cell($s['level_project'], $sw[2])
                . $cell($s['min_minutes'] . '–' . $s['max_minutes'] . ' min', $sw[3])
                . $cell($s['evaluators'] ? implode(', ', array_column($s['evaluators'], 'name')) : '—', $sw[4]);
        }
        $body .= dx_table($sw, $srows, 'grid', true);
    }

    // Page 2: language corner
    if (!empty($m['word_of_day']) || !empty($m['phrase_of_day'])) {
        $half = intdiv($W, 2);
        $w = '';
        if (!empty($m['word_of_day'])) {
            $w = dx_p(dx_run('Word of the Day', ['caps' => true, 'b' => true, 'size' => 18, 'color' => DOCX_NAVY]), ['after' => 40])
                . dx_p(dx_run($m['word_of_day'], ['b' => true, 'size' => 36, 'color' => DOCX_MAROON]) . dx_run(!empty($m['word_pos']) ? '  (' . $m['word_pos'] . ')' : '', ['i' => true, 'size' => 20]), ['after' => 80])
                . dx_p(dx_run((string)$m['word_meaning'], ['size' => 20]), ['after' => 80])
                . (!empty($m['word_example']) ? dx_p(dx_run('“' . $m['word_example'] . '”', ['i' => true, 'size' => 20]), ['after' => 0]) : '');
        }
        $p = '';
        if (!empty($m['phrase_of_day'])) {
            $p = dx_p(dx_run('Phrase of the Day', ['caps' => true, 'b' => true, 'size' => 18, 'color' => DOCX_NAVY]), ['after' => 40])
                . dx_p(dx_run($m['phrase_of_day'], ['b' => true, 'size' => 32, 'color' => DOCX_MAROON]) . dx_run(!empty($m['phrase_type']) ? '  (' . $m['phrase_type'] . ')' : '', ['i' => true, 'size' => 20]), ['after' => 80])
                . dx_p(dx_run((string)$m['phrase_meaning'], ['size' => 20]), ['after' => 80]);
            foreach (array_filter([$m['phrase_example1'] ?? '', $m['phrase_example2'] ?? '']) as $ex) {
                $p .= dx_p(dx_run('“' . $ex . '”', ['i' => true, 'size' => 20]), ['after' => 40]);
            }
        }
        $body .= dx_p(dx_run('Language corner', ['b' => true, 'size' => 28, 'color' => DOCX_MAROON]), ['pagebreak' => empty($b['speeches']), 'before' => 280, 'after' => 160]);
        $body .= dx_table([$half, $W - $half], [dx_cell($w, $half, ['fill' => DOCX_SIDEBAR]) . dx_cell($p, $W - $half, ['fill' => DOCX_SIDEBAR])], 'none');
    }
    if (!empty($c['instagram_url'])) {
        $body .= dx_p(dx_run('Follow us on Instagram: ' . $c['instagram_url'], ['size' => 18, 'color' => DOCX_NAVY]), ['before' => 240]);
    }

    $venue = ($m['venue'] ?? '') ?: ($c['venue_address'] ?? '');
    $fr = '<w:rPr><w:sz w:val="16"/></w:rPr>';
    $field = fn($code, $ph) => "<w:r>$fr<w:fldChar w:fldCharType=\"begin\"/></w:r><w:r>$fr<w:instrText xml:space=\"preserve\"> $code </w:instrText></w:r>"
        . "<w:r>$fr<w:fldChar w:fldCharType=\"separate\"/></w:r><w:r>$fr<w:t>$ph</w:t></w:r><w:r>$fr<w:fldChar w:fldCharType=\"end\"/></w:r>";
    $footer = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:ftr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
        . '<w:p><w:pPr><w:pBdr><w:top w:val="single" w:sz="6" w:space="4" w:color="' . DOCX_MAROON . '"/></w:pBdr><w:tabs><w:tab w:val="right" w:pos="' . $W . '"/></w:tabs></w:pPr>'
        . dx_run($venue, ['size' => 16, 'color' => '5D6670']) . "<w:r>$fr<w:tab/><w:t xml:space=\"preserve\">Page </w:t></w:r>" . $field('PAGE', '1')
        . "<w:r>$fr<w:t xml:space=\"preserve\"> of </w:t></w:r>" . $field('NUMPAGES', '2') . '</w:p></w:ftr>';

    $sect = '<w:sectPr><w:footerReference w:type="default" r:id="rIdFooter"/><w:pgSz w:w="11906" w:h="16838"/>'
        . '<w:pgMar w:top="720" w:right="720" w:bottom="720" w:left="720" w:header="360" w:footer="360" w:gutter="0"/></w:sectPr>';
    $document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . "<w:body>$body$sect</w:body></w:document>";

    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
        . '<w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:cs="Calibri" w:eastAsia="Calibri"/><w:sz w:val="20"/><w:szCs w:val="20"/><w:lang w:val="en-GB"/></w:rPr></w:rPrDefault>'
        . '<w:pPrDefault><w:pPr><w:spacing w:after="40" w:line="252" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults>'
        . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/></w:style></w:styles>';
    $types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
        . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
        . '<Override PartName="/word/footer1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml"/>'
        . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/></Types>';
    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/></Relationships>';
    $docRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rIdStyles" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '<Relationship Id="rIdFooter" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/footer" Target="footer1.xml"/></Relationships>';
    $core = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
        . '<dc:title>' . dx(($c['name'] ?? '') . ' — Meeting ' . $m['number'] . ' agenda') . '</dc:title><dc:creator>' . dx($c['name'] ?? '') . '</dc:creator>'
        . '<dcterms:created xsi:type="dcterms:W3CDTF">' . gmdate('Y-m-d\TH:i:s\Z') . '</dcterms:created></cp:coreProperties>';

    $tmp = tempnam(sys_get_temp_dir(), 'agd');
    $z = new ZipArchive();
    if ($z->open($tmp, ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Cannot create the Word file.');
    }
    foreach (['[Content_Types].xml' => $types, '_rels/.rels' => $rels, 'docProps/core.xml' => $core, 'word/document.xml' => $document,
                 'word/styles.xml' => $styles, 'word/footer1.xml' => $footer, 'word/_rels/document.xml.rels' => $docRels] as $name => $xml) {
        $z->addFromString($name, $xml);
    }
    $z->close();
    $bytes = file_get_contents($tmp);
    unlink($tmp);
    return $bytes;
}
