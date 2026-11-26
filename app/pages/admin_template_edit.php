<?php
require_admin();
require_once APP_ROOT . '/app/meeting_repo.php';
require_once APP_ROOT . '/app/views/_pickers.php';

$id = get_int('id');
$template = q_one('SELECT * FROM agenda_templates WHERE id = ?', [$id]);
if (!$template) {
    not_found();
}
if (is_post()) {
    $name = post('name');
    if ($name !== '') {
        q('UPDATE agenda_templates SET name = ? WHERE id = ?', [mb_substr($name, 0, 120), $id]);
    }
    save_item_rows('template_items', 'template_id', $id, post_arr('items'));
    flash('success', 'Template saved.');
    redirect('admin_template_edit', ['id' => $id]);
}
$rows = q_all('SELECT * FROM template_items WHERE template_id = ? ORDER BY sort_order, id', [$id]);
// Preview with no speeches/people, starting at the club's usual time.
$computed = compute_agenda(parse_clock(club()['scheduled_start'] ?? '15:30'), array_map('item_row_for_compute', $rows), []);
render('admin_template_edit', compact('template', 'rows', 'computed'), 'Edit template', 'admin_layout');
