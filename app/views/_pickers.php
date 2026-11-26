<?php
// Form widgets shared by the admin editors.

/** Member dropdown with a "Guest…" option that reveals a name box. */
function holder_picker(string $name, ?int $uid, ?string $guest, string $label = 'Person'): string
{
    $id = 'g-' . preg_replace('/[^A-Za-z0-9_]/', '-', $name); // keeps __IDX__ so cloned rows get unique ids
    $isGuest = !$uid && trim((string)$guest) !== '';
    $h = '<span class="picker"><select name="' . e($name) . '[pick]" data-guest="' . $id . '" aria-label="' . e($label) . '">';
    $h .= '<option value="">— none —</option>';
    $found = false;
    foreach (approved_members() as $m) {
        $sel = (int)$uid === (int)$m['id'];
        $found = $found || $sel;
        $h .= '<option value="' . (int)$m['id'] . '"' . ($sel ? ' selected' : '') . '>' . e($m['name']) . '</option>';
    }
    if ($uid && !$found && ($name = member_name((int)$uid)) !== null) {
        // Keep people who are no longer approved, so saving the form doesn't silently drop them.
        $h .= '<option value="' . (int)$uid . '" selected>' . e($name) . ' (no longer active)</option>';
    }
    $h .= '<option value="guest"' . ($isGuest ? ' selected' : '') . '>Guest / not on website…</option></select>';
    $h .= '<input id="' . $id . '" name="' . e($name) . '[guest]" value="' . e($guest) . '" placeholder="Guest name"' . ($isGuest ? '' : ' hidden') . ' aria-label="' . e($label) . ' name" style="margin-top:4px"></span>';
    return $h;
}

/** Speech evaluator pickers use flat field names (eval1_pick / eval1_guest). */
function eval_picker(string $prefix, int $k, ?array $ev): string
{
    $h = holder_picker("{$prefix}[eval{$k}]", $ev['user_id'] ?? null, $ev['guest_name'] ?? null, "Evaluator $k");
    return str_replace(["{$prefix}[eval{$k}][pick]", "{$prefix}[eval{$k}][guest]"], ["{$prefix}[eval{$k}_pick]", "{$prefix}[eval{$k}_guest]"], $h);
}

function role_select(string $name, ?string $value, bool $includeSpeech = true): string
{
    $h = '<select name="' . e($name) . '" aria-label="Role"><option value="">—</option>';
    foreach (role_types() as $r) {
        if (!$includeSpeech && in_array($r['code'], SPEECH_ROLES, true)) {
            continue;
        }
        $h .= '<option value="' . e($r['code']) . '"' . ($value === $r['code'] ? ' selected' : '') . '>' . e($r['name']) . '</option>';
    }
    return $h . '</select>';
}

function dur_value(?int $sec): string
{
    return $sec === null ? '' : fmt_dur($sec);
}
