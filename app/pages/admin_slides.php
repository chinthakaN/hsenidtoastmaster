<?php
// Admin: home page slides (photos and announcements).
require_admin();

$find = fn(int $id) => $id ? q_one('SELECT * FROM home_slides WHERE id = ?', [$id]) : null;
$textFields = ['heading', 'body', 'button_label', 'button_url', 'show_from', 'show_until'];
$errors = [];
$form = null;

if (is_post()) {
    $action = post('action');
    $id = (int)post('id');

    if ($action === 'delete' && ($s = $find($id))) {
        q('DELETE FROM home_slides WHERE id = ?', [$id]);
        delete_upload($s['image']);
        flash('success', 'Slide deleted.');
        redirect('admin_slides');
    }
    if ($action === 'toggle' && $find($id)) {
        q('UPDATE home_slides SET is_active = 1 - is_active WHERE id = ?', [$id]);
        redirect('admin_slides');
    }
    if ($action === 'order') {
        $ids = array_values(array_unique(array_filter(array_map('intval', post_arr('ids')))));
        // Slides missing from the posted list (added in another tab) keep their order after these.
        foreach (array_map('intval', array_column(q_all('SELECT id FROM home_slides ORDER BY sort_order, id'), 'id')) as $known) {
            if (!in_array($known, $ids, true)) {
                $ids[] = $known;
            }
        }
        foreach ($ids as $i => $sid) {
            q('UPDATE home_slides SET sort_order = ? WHERE id = ?', [($i + 1) * 10, $sid]);
        }
        flash('success', 'Order saved.');
        redirect('admin_slides');
    }
    if ($action === 'move' && $find($id)) {
        $ids = array_map('intval', array_column(q_all('SELECT id FROM home_slides ORDER BY sort_order, id'), 'id'));
        $pos = array_search($id, $ids, true);
        $to = post('dir') === 'up' ? $pos - 1 : $pos + 1;
        if ($pos !== false && isset($ids[$to])) {
            [$ids[$pos], $ids[$to]] = [$ids[$to], $ids[$pos]];
            foreach ($ids as $i => $sid) {
                q('UPDATE home_slides SET sort_order = ? WHERE id = ?', [($i + 1) * 10, $sid]);
            }
        }
        redirect('admin_slides');
    }
    if ($action === 'save') {
        $old = $find($id);
        if ($id && !$old) {
            not_found();
        }
        $v = [];
        foreach ($textFields as $f) {
            $v[$f] = post($f);
        }
        $v['is_active'] = post('is_active') === '1' ? 1 : 0;
        $errors = slide_errors($v);
        $image = null;
        if (!$errors) {
            try {
                $image = save_upload('image', SLIDE_MAX_BYTES, SLIDE_IMAGE_TYPES);
            } catch (InvalidArgumentException $ex) {
                $errors[] = $ex->getMessage();
            }
            if (!$errors && !$old && !$image) {
                $errors[] = 'Choose an image for the new slide.';
            }
        }
        if (!$errors) {
            $vals = [];
            foreach ($textFields as $f) {
                $vals[] = $v[$f] === '' ? null : $v[$f];
            }
            $vals[] = $v['is_active'];
            try {
                if ($old) {
                    q('UPDATE home_slides SET heading = ?, body = ?, button_label = ?, button_url = ?, show_from = ?, show_until = ?, is_active = ?, image = ? WHERE id = ?',
                        [...$vals, $image ?? $old['image'], $id]);
                } else {
                    $next = (int)q_val('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM home_slides');
                    q('INSERT INTO home_slides (heading, body, button_label, button_url, show_from, show_until, is_active, image, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                        [...$vals, $image, $next]);
                }
            } catch (Throwable $ex) {
                delete_upload($image); // don't leave an orphan file behind
                throw $ex;
            }
            if ($old && $image) {
                delete_upload($old['image']);
            }
            flash('success', $old ? 'Slide saved.' : 'Slide added.');
            redirect('admin_slides');
        }
        delete_upload($image);
        $form = $v + ['id' => $id, 'image' => $old['image'] ?? null];
    }
}

if ($form === null && isset($_GET['edit'])) {
    $form = $find(get_int('edit'));
    if (!$form) {
        not_found();
    }
}
$form ??= ['id' => 0, 'image' => null, 'is_active' => 1] + array_fill_keys($textFields, '');

$slides = q_all('SELECT * FROM home_slides ORDER BY sort_order, id');
render('admin_slides', ['slides' => $slides, 'form' => $form, 'errors' => $errors, 'today' => date('Y-m-d')], 'Home slides', 'admin_layout');
