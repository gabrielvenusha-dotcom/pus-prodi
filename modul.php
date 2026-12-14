<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$u = require_login();
$all = entities();
$key = (string)($_GET['e'] ?? '');
if (!isset($all[$key])) { http_response_code(404); page_head('Tidak ditemukan', 'app'); echo '<div class="card empty"><h2>Modul tidak ditemukan</h2></div>'; page_foot('app'); exit; }

$E = $all[$key];
$role = $u['role'];
$perm = $E['perms'][$role] ?? '';
if ($perm === '') forbid();
$can = fn(string $c): bool => str_contains($perm, $c);
$pdo = db();
$act = (string)($_GET['a'] ?? 'list');
$id = (int)($_GET['id'] ?? 0);
$ownCol = in_array($role, $E['own_roles'] ?? [], true) ? ($E['own'] ?? null) : null;
$self = url('modul.php?e=' . $key);

// ---------- util ----------
function field_ok(array $f, string $role, string $mode): bool {
    if (isset($f['roles']) && !in_array($role, $f['roles'], true)) return false;
    if (isset($f['only']) && $f['only'] !== $mode) return false;
    return true;
}
function load_options(array $f, $current = null): array {
    if (isset($f['options'])) return $f['options'];
    $r = $f['ref'];
    $where = $r['where'] ?? '1=1';
    $params = [];
    if ($current !== null && $current !== '') { $where = "($where) OR {$r['value']} = ?"; $params[] = $current; }
    $rows = all("SELECT {$r['value']} AS v, {$r['label']} AS l FROM {$r['table']} WHERE $where ORDER BY l ASC", $params);
    return array_column($rows, 'l', 'v');
}
function find_row(array $E, int $id, ?string $ownCol, array $u): ?array {
    $sql = $E['sql'] . ' WHERE t.id = ?';
    $p = [$id];
    if ($ownCol) { $sql .= " AND t.$ownCol = ?"; $p[] = $u['id']; }
    return one($sql, $p);
}
function cell(array $E, array $col, array $row): string {
    [$n, , $fmt] = $col + [2 => 'text'];
    $v = $row[$n] ?? null;
    if ($v === null || $v === '') return '<span class="muted">-</span>';
    return match ($fmt) {
        'badge' => badge((string)$v),
        'date'  => e(fmt_date($v)),
        'trunc' => e(mb_strimwidth((string)$v, 0, 70, '…')),
        'link'  => '<a href="' . e($v) . '" target="_blank" rel="noopener">Buka ↗</a>',
        'active' => $v ? '<span class="badge b-ok">Aktif</span>' : '<span class="badge b-muted">Nonaktif</span>',
        default => e($v),
    };
}

// ---------- validasi & simpan ----------
function collect(array $E, string $role, string $mode, ?array $row, array $post, array &$err): array {
    $data = [];
    foreach ($E['fields'] as $f) {
        if (!field_ok($f, $role, $mode)) continue;
        $n = $f['name']; $col = $f['column'] ?? $n;
        $raw = trim((string)($post[$n] ?? ''));
        $label = $f['label'];
        if ($f['type'] === 'password' && $mode === 'edit' && $raw === '') continue;
        if ($raw === '') {
            if (!empty($f['required']) || ($f['type'] === 'password' && $mode === 'new')) { $err[$n] = "$label wajib diisi."; continue; }
            $data[$col] = null; continue;
        }
        if (isset($f['max']) && mb_strlen($raw) > $f['max']) { $err[$n] = "$label maksimal {$f['max']} karakter."; continue; }
        switch ($f['type']) {
            case 'email': if (!filter_var($raw, FILTER_VALIDATE_EMAIL)) { $err[$n] = "Format $label tidak valid."; continue 2; } break;
            case 'url': if (!preg_match('#^https?://#i', $raw) || !filter_var($raw, FILTER_VALIDATE_URL)) { $err[$n] = "$label harus diawali http:// atau https://"; continue 2; } break;
            case 'number':
                if (!preg_match('/^-?\d+$/', $raw)) { $err[$n] = "$label harus berupa angka bulat."; continue 2; }
                if (isset($f['min']) && (int)$raw < $f['min']) { $err[$n] = "$label minimal {$f['min']}."; continue 2; }
                if (isset($f['maxv']) && (int)$raw > $f['maxv']) { $err[$n] = "$label maksimal {$f['maxv']}."; continue 2; }
                break;
            case 'date':
                $d = DateTime::createFromFormat('Y-m-d', $raw);
                if (!$d || $d->format('Y-m-d') !== $raw) { $err[$n] = "Tanggal $label tidak valid."; continue 2; }
                if (!empty($f['min_today']) && $raw < date('Y-m-d')) { $err[$n] = "$label tidak boleh sebelum hari ini."; continue 2; }
                break;
            case 'password': if (mb_strlen($raw) < ($f['min'] ?? 6)) { $err[$n] = "$label minimal " . ($f['min'] ?? 6) . ' karakter.'; continue 2; } break;
            case 'select':
                $opts = load_options($f, $row[$col] ?? null);
                if (!array_key_exists($raw, $opts)) { $err[$n] = "Pilihan $label tidak valid."; continue 2; }
                break;
        }
        if (isset($f['pattern']) && !preg_match($f['pattern'], $raw)) { $err[$n] = "Format $label tidak valid."; continue; }
        if (!empty($f['unique'])) {
            $c = (int)val("SELECT COUNT(*) FROM {$E['table']} WHERE $col = ? AND id <> ?", [$raw, $row['id'] ?? 0]);
            if ($c) { $err[$n] = "$label sudah dipakai."; continue; }
        }
        $data[$col] = $f['type'] === 'password' ? password_hash($raw, PASSWORD_DEFAULT) : $raw;
    }
    return $data;
}

// ---------- POST: simpan / hapus / aksi ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    if ($act === 'delete') {
        $row = $can('d') ? find_row($E, $id, $ownCol, $u) : null;
        if (!$row) forbid();
        if (isset($E['can_delete']) && !$E['can_delete']($row, $u)) { flash('err', 'Data ini tidak bisa dihapus pada kondisi sekarang.'); redirect("modul.php?e=$key"); }
        try {
            q("DELETE FROM {$E['table']} WHERE id = ?", [$id]);
            flash('ok', ucfirst($E['singular']) . ' berhasil dihapus.');
        } catch (PDOException $ex) {
            flash('err', 'Data tidak bisa dihapus karena masih dipakai data lain.');
        }
        redirect("modul.php?e=$key");
    }

    if ($act === 'do') {
        $row = find_row($E, $id, $ownCol, $u);
        $a = null;
        foreach ($E['actions'] ?? [] as $x) if ($x['key'] === ($_GET['k'] ?? '')) $a = $x;
        if (!$row || !$a || !in_array($role, $a['roles'], true) || !$a['when']($row)) forbid();
        [$ok, $msg] = $a['do']($pdo, $row);
        flash($ok ? 'ok' : 'err', $msg);
        redirect("modul.php?e=$key");
    }

    if ($act === 'new' || $act === 'edit') {
        $mode = $act;
        $row = null;
        if ($mode === 'new' && !$can('c')) forbid();
        if ($mode === 'edit') {
            $row = $can('u') ? find_row($E, $id, $ownCol, $u) : null;
            if (!$row) forbid();
            if (isset($E['can_edit']) && !$E['can_edit']($row, $u)) { flash('err', 'Data ini tidak bisa diubah pada kondisi sekarang.'); redirect("modul.php?e=$key"); }
        }
        $err = [];
        $data = collect($E, $role, $mode, $row, $_POST, $err);
        if ($mode === 'new' && $ownCol) $data[$ownCol] = $u['id'];
        if (!$err && isset($E['unique_together'])) {
            [$cols, $msg] = $E['unique_together'];
            $vals = array_map(fn($c) => $data[$c] ?? ($row[$c] ?? null), $cols);
            $c = (int)val("SELECT COUNT(*) FROM {$E['table']} WHERE {$cols[0]} = ? AND {$cols[1]} = ? AND id <> ?", [$vals[0], $vals[1], $row['id'] ?? 0]);
            if ($c) $err[$cols[1]] = $msg;
        }
        if (!$err) {
            if ($mode === 'new') {
                foreach ($E['defaults'] ?? [] as $c => $v) $data[$c] ??= ($v === '@uid' ? $u['id'] : $v);
                $data['created_at'] = date('Y-m-d H:i:s');
                $cols = array_keys($data);
                try {
                    q("INSERT INTO {$E['table']} (" . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($data));
                    flash('ok', ucfirst($E['singular']) . ' berhasil ditambahkan.');
                    redirect("modul.php?e=$key");
                } catch (PDOException $ex) { $err['_'] = 'Data gagal disimpan. Periksa kembali isian kamu.'; }
            } else {
                if ($data) {
                    $sets = implode(', ', array_map(fn($c) => "$c = ?", array_keys($data)));
                    try {
                        q("UPDATE {$E['table']} SET $sets WHERE id = ?", [...array_values($data), $id]);
                        flash('ok', ucfirst($E['singular']) . ' berhasil diperbarui.');
                        redirect("modul.php?e=$key");
                    } catch (PDOException $ex) { $err['_'] = 'Data gagal disimpan. Periksa kembali isian kamu.'; }
                } else { redirect("modul.php?e=$key"); }
            }
        }
        $form_vals = $_POST; $form_err = $err;
    }
}

// ---------- GET: tampilan ----------
if ($act === 'new' || $act === 'edit') {
    $mode = $act;
    if ($mode === 'new' && !$can('c')) forbid();
    $row = null;
    if ($mode === 'edit') {
        $row = $can('u') ? find_row($E, $id, $ownCol, $u) : null;
        if (!$row) forbid();
        if (isset($E['can_edit']) && !$E['can_edit']($row, $u)) { flash('err', 'Data ini tidak bisa diubah pada kondisi sekarang.'); redirect("modul.php?e=$key"); }
    }
    $vals = $form_vals ?? [];
    $errs = $form_err ?? [];
    if (!$vals) {
        foreach ($E['fields'] as $f) {
            $n = $f['name'];
            if ($mode === 'edit') { $vals[$n] = $f['type'] === 'password' ? '' : ($row[$f['column'] ?? $n] ?? ''); continue; }
            $vals[$n] = $_GET[$n] ?? (isset($f['default_fn']) ? $f['default_fn']() : ($f['default'] ?? ''));
        }
    }
    page_head(($mode === 'new' ? 'Tambah ' : 'Ubah ') . $E['singular'], 'app', $key);
    ?>
    <div class="pagehead"><h1><?= $mode === 'new' ? 'Tambah' : 'Ubah' ?> <?= e($E['singular']) ?></h1>
      <a class="btn ghost sm" href="<?= e($self) ?>">← Kembali</a></div>
    <form method="post" class="card form" novalidate>
      <?= csrf_field() ?>
      <?php if (!empty($errs['_'])): ?><div class="alert a-err"><?= e($errs['_']) ?></div><?php endif; ?>
      <?php foreach ($E['fields'] as $f):
          if (!field_ok($f, $role, $mode)) continue;
          $n = $f['name']; $v = $vals[$n] ?? ''; $fid = $f['id'] ?? 'f_' . $n;
          $req = !empty($f['required']) || ($f['type'] === 'password' && $mode === 'new'); ?>
        <div class="field <?= isset($errs[$n]) ? 'has-err' : '' ?>">
          <label for="<?= e($fid) ?>"><?= e($f['label']) ?><?= $req ? ' <b class="req">*</b>' : '' ?></label>
          <?php if ($f['type'] === 'textarea'): ?>
            <textarea id="<?= e($fid) ?>" name="<?= e($n) ?>" rows="4"><?= e($v) ?></textarea>
          <?php elseif ($f['type'] === 'select'): $opts = load_options($f, $v); ?>
            <select id="<?= e($fid) ?>" name="<?= e($n) ?>">
              <?php if (!isset($f['options']) || empty($f['required'])): ?><option value="">— pilih —</option><?php endif; ?>
              <?php foreach ($opts as $ov => $ol): ?><option value="<?= e($ov) ?>" <?= (string)$ov === (string)$v ? 'selected' : '' ?>><?= e($ol) ?></option><?php endforeach; ?>
            </select>
          <?php else: ?>
            <div class="inline">
              <input id="<?= e($fid) ?>" name="<?= e($n) ?>" type="<?= e($f['type']) ?>" value="<?= $f['type'] === 'password' ? '' : e($v) ?>"
                     <?= isset($f['max']) ? 'maxlength="' . (int)$f['max'] . '"' : '' ?> <?= $f['type'] === 'password' ? 'autocomplete="new-password"' : '' ?>>
              <?php if ($key === 'books' && $n === 'isbn'): ?><button type="button" class="btn ghost" id="olFill">Isi otomatis (Open Library)</button><?php endif; ?>
            </div>
          <?php endif; ?>
          <?php if (isset($errs[$n])): ?><small class="err"><?= e($errs[$n]) ?></small>
          <?php elseif (!empty($f['hint'])): ?><small><?= e($f['hint']) ?></small><?php endif; ?>
        </div>
      <?php endforeach; ?>
      <?php if ($key === 'books'): ?><small id="olMsg" class="olmsg"></small><?php endif; ?>
      <div class="actions"><button class="btn" type="submit">Simpan</button><a class="btn ghost" href="<?= e($self) ?>">Batal</a></div>
    </form>
    <?php
    page_foot('app');
    exit;
}

// ----- daftar -----
$qs = trim((string)($_GET['q'] ?? ''));
$where = ' WHERE 1=1'; $par = [];
if ($ownCol) { $where .= " AND t.$ownCol = ?"; $par[] = $u['id']; }
if ($qs !== '') {
    $likes = array_map(fn($c) => "$c LIKE ?", $E['search']);
    $where .= ' AND (' . implode(' OR ', $likes) . ')';
    foreach ($E['search'] as $_) $par[] = "%$qs%";
}
$total = (int)val("SELECT COUNT(*) FROM (" . $E['sql'] . $where . ') x', $par);
[$page, $pages, $off] = paginate($total, 10, (int)($_GET['p'] ?? 1));
$rows = all($E['sql'] . $where . ' ORDER BY ' . $E['order'] . " LIMIT 10 OFFSET $off", $par);

page_head($E['title'], 'app', $key);
?>
<div class="pagehead">
  <div><h1><?= e($E['title']) ?></h1><p class="sub"><?= $total ?> data<?= $ownCol ? ' milik kamu' : '' ?></p></div>
  <?php if ($can('c')): ?><a class="btn" href="<?= e($self . '&a=new') ?>"><?= icon('plus') ?>Tambah <?= e($E['singular']) ?></a><?php endif; ?>
</div>
<form class="card search" method="get">
  <input type="hidden" name="e" value="<?= e($key) ?>">
  <input type="search" name="q" value="<?= e($qs) ?>" placeholder="Cari <?= e(strtolower($E['title'])) ?>…">
  <button class="btn" type="submit">Cari</button>
  <?php if ($qs !== ''): ?><a class="btn ghost" href="<?= e($self) ?>">Reset</a><?php endif; ?>
</form>
<div class="card tablewrap">
<?php if (!$rows): ?>
  <div class="empty"><p>Belum ada data<?= $qs !== '' ? ' yang cocok dengan pencarian' : '' ?>.</p></div>
<?php else: ?>
<table>
  <thead><tr><?php foreach ($E['list'] as $c): ?><th><?= e($c[1]) ?></th><?php endforeach; ?><th class="r">Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r):
      $canEdit = $can('u') && (!isset($E['can_edit']) || $E['can_edit']($r, $u)) && (!$ownCol || (int)$r[$ownCol] === (int)$u['id']);
      $canDel  = $can('d') && (!isset($E['can_delete']) || $E['can_delete']($r, $u)) && (!$ownCol || (int)$r[$ownCol] === (int)$u['id']); ?>
    <tr>
      <?php foreach ($E['list'] as $c): ?><td><?= cell($E, $c, $r) ?></td><?php endforeach; ?>
      <td class="r acts">
        <?php foreach ($E['actions'] ?? [] as $a): if (!in_array($role, $a['roles'], true) || !$a['when']($r)) continue; ?>
          <form method="post" action="<?= e($self . '&a=do&k=' . $a['key'] . '&id=' . $r['id']) ?>"><?= csrf_field() ?><button class="btn sm <?= e($a['class']) ?>"><?= e($a['label']) ?></button></form>
        <?php endforeach; ?>
        <?php if ($canEdit): ?><a class="btn ghost sm" href="<?= e($self . '&a=edit&id=' . $r['id']) ?>">Ubah</a><?php endif; ?>
        <?php if ($canDel): ?>
          <form method="post" action="<?= e($self . '&a=delete&id=' . $r['id']) ?>" data-confirm="Hapus <?= e($E['singular']) ?> ini?"><?= csrf_field() ?><button class="btn danger sm">Hapus</button></form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
</div>
<?= pager($page, $pages, ['e' => $key, 'q' => $qs]) ?>
<?php page_foot('app');
