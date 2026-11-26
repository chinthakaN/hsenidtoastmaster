<?php
require_admin();
require_once APP_ROOT . '/app/meeting_repo.php';

if (is_post()) {
    $action = post('action');
    if ($action === 'create') {
        $name = post('name');
        if ($name === '') {
            flash('error', 'Give the template a name.');
            redirect('admin_templates');
        }
        q('INSERT INTO agenda_templates (name) VALUES (?)', [mb_substr($name, 0, 120)]);
        redirect('admin_template_edit', ['id' => (int)db()->lastInsertId()]);
    }
    $id = (int)post('id');
    if ($action === 'duplicate' && $id) {
        $t = q_one('SELECT * FROM agenda_templates WHERE id = ?', [$id]);
        if ($t) {
            db()->beginTransaction();
            q('INSERT INTO agenda_templates (name) VALUES (?)', [mb_substr($t['name'] . ' (copy)', 0, 120)]);
            $nid = (int)db()->lastInsertId();
            copy_items(q_all('SELECT * FROM template_items WHERE template_id = ?', [$id]), 'template_items', 'template_id', $nid);
            db()->commit();
            flash('success', 'Template copied.');
        }
    }
    if ($action === 'delete' && $id) {
        q('DELETE FROM agenda_templates WHERE id = ?', [$id]);
        flash('info', 'Template deleted. Meetings already created from it are not affected.');
    }
    redirect('admin_templates');
}

$templates = q_all('SELECT t.*, (SELECT COUNT(*) FROM template_items i WHERE i.template_id = t.id) AS items FROM agenda_templates t ORDER BY t.name');
render('admin_templates', ['templates' => $templates], 'Agenda templates', 'admin_layout');
