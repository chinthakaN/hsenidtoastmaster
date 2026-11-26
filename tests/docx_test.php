<?php
require_once __DIR__ . '/../app/agenda.php';
require_once __DIR__ . '/../app/docx.php';

function docx_bundle(): array
{
    $speeches = [speech(1, 4, 6, 'u:7', [['key' => 'u:4', 'name' => 'TM Adisha']])];
    $speeches[0]['speaker_name'] = 'TM Supipi Madara';
    $items = meeting66_items();
    return [
        'meeting' => ['number' => 66, 'meeting_date' => '2026-11-19', 'start_time' => '15:30:00', 'meeting_type' => 'Themed', 'theme' => 'Eau de Confidence',
            'venue' => null, 'online_allowed' => 1, 'word_of_day' => 'Poise', 'word_pos' => 'noun', 'word_meaning' => 'Graceful composure',
            'word_example' => 'She spoke with poise.', 'phrase_of_day' => 'Head held high', 'phrase_type' => 'idiom', 'phrase_meaning' => 'Proud',
            'phrase_example1' => 'Ex 1', 'phrase_example2' => '', 'banner_image' => null, 'theme_image' => null],
        'club' => ['name' => 'hSenid Toastmasters Club', 'club_no' => '07987754', 'area' => 'G4', 'district' => '82', 'mission' => 'Mission <text>',
            'meeting_schedule' => '3:30–5:00 PM', 'venue_address' => 'Colombo', 'attendance_note' => '', 'website_url' => 'https://www.toastmasters.org',
            'instagram_url' => '', 'instagram_qr_image' => null, 'logo_image' => null],
        'officers' => [['title' => 'President', 'display_name' => 'TM Melissa', 'phone' => '077 123 4567']],
        'computed' => compute_agenda(55800, $items, $speeches),
        'speeches' => $speeches,
        'holders' => ['tmod' => ['TM Gabriel Victor']],
        'rules' => ['evaluation' => ['green_sec' => 120, 'amber_sec' => 150, 'red_sec' => 180]],
    ];
}

t('test_docx_is_valid_zip_with_content', function () {
    $bytes = build_docx(docx_bundle());
    $tmp = tempnam(sys_get_temp_dir(), 'dx');
    file_put_contents($tmp, $bytes);
    $z = new ZipArchive();
    eq($z->open($tmp), true);
    foreach (['[Content_Types].xml', '_rels/.rels', 'word/document.xml', 'word/styles.xml'] as $part) {
        ok($z->locateName($part) !== false, "missing $part");
    }
    $xml = $z->getFromName('word/document.xml');
    $z->close();
    unlink($tmp);
    $dom = new DOMDocument();
    ok($dom->loadXML($xml) === true, 'document.xml is well-formed');
    $text = $dom->textContent;
    foreach (['Eau de Confidence', '3:30 PM', 'Word of the Day', 'Greetings & Fellowship', 'TM Supipi Madara', 'Mission <text>', '04:00', 'Meeting 66'] as $needle) {
        ok(str_contains($text, $needle), "document text lacks '$needle'");
    }
    ok(str_contains($xml, 'Greetings &amp; Fellowship'), '& is escaped in XML');
});
