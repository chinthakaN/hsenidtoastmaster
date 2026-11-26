<h1>Members</h1>
<nav class="tabs" aria-label="Filter">
  <?php foreach (['all' => 'All', 'pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $k => $label): ?>
    <a href="<?= e(url('admin_users', ['status' => $k])) ?>"<?= $filter === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
<?php if (!$users): ?>
  <p class="muted">No members in this list.</p>
<?php else: ?>
<div class="table-wrap"><table class="table">
  <tr><th>Name</th><th>Email</th><th>Phone</th><th>Status</th><th>Role</th><th>Actions</th></tr>
  <?php foreach ($users as $u): $self = (int)$u['id'] === (int)$me['id']; ?>
    <tr>
      <td><?= e($u['name']) ?><?= $self ? ' <span class="muted">(you)</span>' : '' ?></td>
      <td><?= e($u['email']) ?></td>
      <td><?= e($u['phone']) ?></td>
      <td><span class="badge badge-<?= e($u['status']) ?>"><?= e(ucfirst($u['status'])) ?></span></td>
      <td><?= $u['role'] === 'admin' ? '<span class="badge badge-admin">Admin</span>' : 'Member' ?></td>
      <td>
        <form method="post" class="inline-form">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
          <?php if ($u['status'] !== 'approved'): ?><button class="btn btn-small" name="action" value="approve">Approve</button><?php endif; ?>
          <?php if ($u['status'] !== 'rejected' && !$self): ?><button class="btn btn-small btn-secondary" name="action" value="reject">Reject</button><?php endif; ?>
          <?php if ($u['status'] === 'approved' && $u['role'] === 'member'): ?><button class="btn btn-small btn-secondary" name="action" value="make_admin">Make admin</button><?php endif; ?>
          <?php if ($u['role'] === 'admin'): ?><button class="btn btn-small btn-secondary" name="action" value="make_member">Remove admin</button><?php endif; ?>
          <?php if (!$self): ?><button class="btn btn-small btn-danger" name="action" value="delete" data-confirm="Delete <?= e($u['name']) ?>? This cannot be undone.">Delete</button><?php endif; ?>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>
