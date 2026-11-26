<?php
require_admin();
require_once APP_ROOT . '/app/meeting_repo.php';
require_once APP_ROOT . '/app/views/_pickers.php';

$id = get_int('id');
$tabs = ['details' => 'Details', 'agenda' => 'Agenda items', 'roles' => 'Roles', 'speeches' => 'Speeches', 'language' => 'Word & phrase'];
$tab = $_GET['tab'] ?? 'details';
if (!isset($tabs[$tab])) {
    $tab = 'details';
}
$bundle = load_meeting_bundle($id);
if (!$bundle) {
    not_found();
}
$errors = [];

if (is_post()) {
    $section = post('section');
    try {
        switch ($section) {
            case 'details':
                $num = (int)post('number');
                $date = post('meeting_date');
                $start = post('start_time');
                if ($num < 1) {
                    throw new InvalidArgumentException('Enter the meeting number.');
                }
                if (q_val('SELECT id FROM meetings WHERE number = ? AND id <> ?', [$num, $id])) {
                    throw new InvalidArgumentException("Meeting $num already exists.");
                }
                if (!DateTime::createFromFormat('Y-m-d', $date) || !preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $start)) {
                    throw new InvalidArgumentException('Enter a valid date and start time.');
                }
                if (post('online_link') !== '' && !is_http_url(post('online_link'))) {
                    throw new InvalidArgumentException('The online meeting link must start with https:// (or http://).');
                }
                $banner = save_upload('banner_image');
                q('UPDATE meetings SET number = ?, meeting_date = ?, start_time = ?, meeting_type = ?, theme = ?, venue = ?, online_allowed = ?, online_link = ? WHERE id = ?', [
                    $num, $date, $start, post('meeting_type') ?: 'Regular', post('theme') ?: null, post('venue') ?: null,
                    post('online_allowed') === '1' ? 1 : 0, post('online_link') ?: null, $id,
                ]);
                if ($banner) {
                    q('UPDATE meetings SET banner_image = ? WHERE id = ?', [$banner, $id]);
                } elseif (post('remove_banner') === '1') {
                    q('UPDATE meetings SET banner_image = NULL WHERE id = ?', [$id]);
                }
                break;
            case 'agenda':
                save_item_rows('meeting_items', 'meeting_id', $id, post_arr('items'));
                break;
            case 'roles':
                save_assignments($id, post_arr('r'));
                break;
            case 'speeches':
                save_speeches($id, post_arr('s'));
                break;
            case 'language':
                $img = save_upload('theme_image');
                $f = ['word_of_day', 'word_pos', 'word_meaning', 'word_example', 'phrase_of_day', 'phrase_type', 'phrase_meaning', 'phrase_example1', 'phrase_example2'];
                $vals = array_map(fn($k) => post($k) ?: null, $f);
                q('UPDATE meetings SET ' . implode(', ', array_map(fn($k) => "$k = ?", $f)) . ' WHERE id = ?', [...$vals, $id]);
                if ($img) {
                    q('UPDATE meetings SET theme_image = ? WHERE id = ?', [$img, $id]);
                } elseif (post('remove_theme_image') === '1') {
                    q('UPDATE meetings SET theme_image = NULL WHERE id = ?', [$id]);
                }
                break;
            case 'publish':
                if (has_errors($bundle['warnings'])) {
                    throw new InvalidArgumentException('Fix the problems marked in red before publishing.');
                }
                q("UPDATE meetings SET status = 'published' WHERE id = ?", [$id]);
                flash('success', 'Meeting published. It now shows on the public website.');
                redirect('admin_meeting_edit', ['id' => $id, 'tab' => $tab]);
            case 'unpublish':
                q("UPDATE meetings SET status = 'draft' WHERE id = ?", [$id]);
                flash('info', 'Meeting moved back to draft and hidden from the public website.');
                redirect('admin_meeting_edit', ['id' => $id, 'tab' => $tab]);
            case 'save_template':
                $name = post('template_name') ?: 'From meeting ' . $bundle['meeting']['number'];
                save_meeting_as_template($id, mb_substr($name, 0, 120));
                flash('success', "Saved the agenda as template “{$name}”.");
                redirect('admin_meeting_edit', ['id' => $id, 'tab' => 'agenda']);
            case 'delete':
                q('DELETE FROM meetings WHERE id = ?', [$id]);
                flash('info', 'Meeting deleted.');
                redirect('admin_meetings');
            default:
                throw new InvalidArgumentException('Unknown action.');
        }
        flash('success', 'Saved.');
        redirect('admin_meeting_edit', ['id' => $id, 'tab' => $tab]);
    } catch (InvalidArgumentException $ex) {
        $errors[] = $ex->getMessage();
    }
}

$rows = q_all('SELECT * FROM meeting_items WHERE meeting_id = ? ORDER BY sort_order, id', [$id]);
render('admin_meeting_edit', $bundle + compact('tab', 'tabs', 'errors', 'rows'), 'Meeting ' . $bundle['meeting']['number'], 'admin_layout');
