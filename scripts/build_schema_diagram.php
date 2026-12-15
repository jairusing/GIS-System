<?php
declare(strict_types=1);

// Builds docs/DEFENSE/schema-diagram.svg (minimal black-on-white physical schema).
// Usage: php scripts/build_schema_diagram.php

const W = 342, ROW = 16, HEAD = 24, GAP_Y = 24, STRIDE = 392, X0 = 16, Y0 = 16;

// column => [type, notnull(1/0), tags, fk target]
$T = [
 'staff_users' => [0, [
  ['user_id','bigint',1,'PK',''],['username','varchar',1,'UQ',''],['full_name','varchar',1,'',''],
  ['password_hash','text',1,'',''],['role','varchar',1,'',''],['is_active','boolean',1,'',''],
  ['must_change_password','boolean',1,'',''],['last_login_at','timestamptz',0,'',''],
  ['password_changed_at','timestamptz',0,'',''],['created_at','timestamptz',1,'',''],['updated_at','timestamptz',1,'','']],
  ['UQ also on lower(username)']],
 'audit_logs' => [0, [
  ['audit_id','bigint',1,'PK',''],['actor_user_id','bigint',0,'FK','staff_users.user_id'],['actor_username','varchar',1,'',''],
  ['action','varchar',1,'',''],['entity_type','varchar',1,'',''],['entity_id','bigint',0,'',''],
  ['details','jsonb',1,'',''],['created_at','timestamptz',1,'','']], []],
 'activity_sessions' => [3, [
  ['session_id','bigint',1,'PK',''],['activity_id','bigint',1,'FK','activities.activity_id'],['starts_at','timestamptz',1,'',''],
  ['ends_at','timestamptz',1,'',''],['created_at','timestamptz',1,'',''],['updated_at','timestamptz',1,'','']],
  ['UQ (activity_id, starts_at)']],
 'activity_status_history' => [3, [
  ['history_id','bigint',1,'PK',''],['activity_id','bigint',1,'FK','activities.activity_id'],['from_status','varchar',0,'',''],
  ['to_status','varchar',1,'',''],['note','text',0,'',''],['changed_by_user_id','bigint',0,'FK','staff_users.user_id'],
  ['changed_at','timestamptz',1,'','']],
  ['Partial UQ (activity_id) WHERE from_status IS NULL']],
 'activity_posters' => [3, [
  ['poster_id','bigint',1,'PK',''],['activity_id','bigint',1,'FK UQ','activities.activity_id'],['storage_key','text',1,'UQ',''],
  ['original_name','varchar',1,'',''],['mime_type','varchar',1,'',''],['size_bytes','integer',1,'',''],
  ['uploaded_by_user_id','bigint',1,'FK','staff_users.user_id'],['uploaded_at','timestamptz',1,'',''],['updated_at','timestamptz',1,'','']], []],
 'activity_categories' => [2, [
  ['category_id','bigint',1,'PK',''],['name','varchar',1,'UQ',''],['is_active','boolean',1,'',''],
  ['created_at','timestamptz',1,'',''],['updated_at','timestamptz',1,'','']], ['UQ also on lower(name)']],
 'organizing_offices' => [2, [
  ['office_id','bigint',1,'PK',''],['name','varchar',1,'UQ',''],['is_active','boolean',1,'',''],
  ['created_at','timestamptz',1,'',''],['updated_at','timestamptz',1,'','']], ['UQ also on lower(name)']],
 'activity_reference_counters' => [2, [
  ['reference_year','integer',1,'PK',''],['last_number','integer',1,'',''],['updated_at','timestamptz',1,'','']], []],
 'activities' => [2, [
  ['activity_id','bigint',1,'PK',''],['reference','varchar(15)',1,'UQ',''],['title','varchar(120)',1,'',''],
  ['description','text',1,'',''],['category_id','bigint',1,'FK','activity_categories.category_id'],
  ['organizing_office_id','bigint',1,'FK','organizing_offices.office_id'],['location','varchar',1,'',''],
  ['participation_type','varchar',1,'',''],['attendee_capacity','integer',0,'',''],['volunteer_capacity','integer',0,'',''],
  ['registration_deadline','timestamptz',0,'',''],['requires_identity_document','boolean',1,'',''],
  ['creator_name','varchar',0,'',''],['poster_required','boolean',1,'',''],['status','varchar',1,'',''],
  ['created_by_user_id','bigint',1,'FK','staff_users.user_id'],['updated_by_user_id','bigint',1,'FK','staff_users.user_id'],
  ['created_at','timestamptz',1,'',''],['updated_at','timestamptz',1,'','']], []],
 'registrations' => [1, [
  ['registration_id','bigint',1,'PK',''],['reference','varchar(20)',1,'UQ',''],['activity_id','bigint',1,'FK','activities.activity_id'],
  ['resident_id','bigint',1,'FK','residents.resident_id'],['resident_account_id','bigint',0,'FK','resident_accounts.resident_account_id'],
  ['participation_role','varchar',1,'',''],['status','varchar',1,'',''],['is_walk_in','boolean',1,'',''],
  ['decision_note','text',0,'',''],['decided_by_user_id','bigint',0,'FK','staff_users.user_id'],['decided_at','timestamptz',0,'',''],
  ['encoded_by_user_id','bigint',0,'FK','staff_users.user_id'],['created_at','timestamptz',1,'',''],['updated_at','timestamptz',1,'','']],
  ['Partial UQ (activity_id, resident_id)',
   '  WHERE status IN (pending, approved)',
   'Partial UQ (activity_id, resident_account_id)',
   '  WHERE resident_account_id IS NOT NULL',
   '  AND status IN (pending, approved)']],
 'residents' => [1, [
  ['resident_id','bigint',1,'PK',''],['full_name','varchar',1,'',''],['contact_number','varchar',1,'',''],
  ['normalized_contact','varchar',1,'',''],['purok_address','varchar',0,'',''],['age','smallint',0,'',''],
  ['created_at','timestamptz',1,'',''],['updated_at','timestamptz',1,'','']],
  ['UQ (lower(btrim(full_name)), normalized_contact)']],
 'registration_reference_counters' => [1, [
  ['reference_year','integer',1,'PK',''],['last_number','integer',1,'',''],['updated_at','timestamptz',1,'','']], []],
 'resident_accounts' => [0, [
  ['resident_account_id','bigint',1,'PK',''],['username','varchar',1,'UQ',''],['full_name','varchar',1,'',''],
  ['contact_number','varchar',0,'',''],['normalized_contact','varchar',0,'UQ*',''],['password_hash','text',1,'',''],
  ['is_active','boolean',1,'',''],['is_demo','boolean',1,'',''],['verification_status','varchar',1,'',''],
  ['verified_by_user_id','bigint',0,'FK','staff_users.user_id'],['verified_at','timestamptz',0,'',''],
  ['verification_note','varchar',0,'',''],['last_login_at','timestamptz',0,'',''],['created_at','timestamptz',1,'',''],
  ['updated_at','timestamptz',1,'','']],
  ['UQ also on lower(username)', '* partial UQ (normalized_contact) WHERE NOT NULL']],
 'registration_status_history' => [1, [
  ['history_id','bigint',1,'PK',''],['registration_id','bigint',1,'FK','registrations.registration_id'],['from_status','varchar',0,'',''],
  ['to_status','varchar',1,'',''],['note','text',0,'',''],['changed_by_user_id','bigint',0,'FK','staff_users.user_id'],
  ['changed_at','timestamptz',1,'','']], []],
 'attendance' => [1, [
  ['attendance_id','bigint',1,'PK',''],['registration_id','bigint',1,'FK UQ','registrations.registration_id'],['status','varchar',1,'',''],
  ['recorded_by_user_id','bigint',1,'FK','staff_users.user_id'],['recorded_at','timestamptz',1,'',''],['updated_at','timestamptz',1,'','']], []],
 'privacy_consents' => [0, [
  ['consent_id','bigint',1,'PK',''],['resident_account_id','bigint',0,'FK','resident_accounts.resident_account_id'],
  ['registration_id','bigint',0,'FK','registrations.registration_id'],['consent_context','varchar(40)',1,'',''],
  ['notice_version','varchar(20)',1,'',''],['consented_at','timestamptz',1,'','']],
  ['CHECK: resident_account_id OR registration_id IS NOT NULL']],
];

// Layout
$colY = array_fill(0, 5, Y0);
$pos = [];
foreach ($T as $name => [$col, $rows, $notes]) {
    $h = HEAD + count($rows) * ROW + (count($notes) ? count($notes) * 13 + 8 : 0) + 4;
    $pos[$name] = ['x' => X0 + $col * STRIDE, 'y' => $colY[$col], 'h' => $h, 'col' => $col];
    $colY[$col] += $h + GAP_Y;
}

$e = static fn (string $s): string => htmlspecialchars($s, ENT_XML1);
$svg = '';
$lines = '';
$rowY = static fn (string $t, int $i): float => $GLOBALS['pos'][$t]['y'] + HEAD + $i * ROW + ROW / 2;

// Tables
foreach ($T as $name => [$col, $rows, $notes]) {
    ['x' => $x, 'y' => $y, 'h' => $h] = $pos[$name];
    $svg .= "<rect x=\"$x\" y=\"$y\" width=\"" . W . "\" height=\"$h\" fill=\"#fff\" stroke=\"#000\"/>";
    $svg .= "<rect x=\"$x\" y=\"$y\" width=\"" . W . "\" height=\"" . HEAD . "\" fill=\"#000\"/>";
    $svg .= "<text x=\"" . ($x + 8) . "\" y=\"" . ($y + 16) . "\" fill=\"#fff\" font-weight=\"bold\" font-size=\"13\">" . $e($name) . "</text>";
    foreach ($rows as $i => [$c, $type, $nn, $tags, $fk]) {
        $ty = $y + HEAD + $i * ROW + 12;
        $svg .= "<text x=\"" . ($x + 6) . "\" y=\"$ty\" font-weight=\"bold\">" . $e($tags) . "</text>";
        $svg .= "<text x=\"" . ($x + 49) . "\" y=\"$ty\">" . $e($c) . "</text>";
        $svg .= "<text x=\"" . ($x + 230) . "\" y=\"$ty\">" . $e($type) . "</text>";
        if (!$nn) {
            $svg .= "<text x=\"" . ($x + 308) . "\" y=\"$ty\" font-style=\"italic\">NULL</text>";
        }
    }
    $ny = $y + HEAD + count($rows) * ROW + 14;
    foreach ($notes as $n) {
        $svg .= "<text x=\"" . ($x + 6) . "\" y=\"$ny\" font-size=\"10\" font-style=\"italic\">" . $e($n) . "</text>";
        $ny += 13;
    }
}

// Connectors (FKs to staff_users are annotated inline only, to keep the page readable)
$k = 0;
foreach ($T as $src => [$col, $rows]) {
    foreach ($rows as $i => [$c, , , , $fk]) {
        if ($fk === '' || str_starts_with($fk, 'staff_users.')) {
            continue;
        }
        [$dst, $dcol] = explode('.', $fk);
        $di = null;
        foreach ($T[$dst][1] as $j => $r) {
            if ($r[0] === $dcol) {
                $di = $j;
            }
        }
        $sy = $rowY($src, $i);
        $dy = $rowY($dst, $di);
        $sx0 = $pos[$src]['x'];
        $dx0 = $pos[$dst]['x'];
        if ($pos[$src]['col'] === $pos[$dst]['col']) {
            $bx = $sx0 + W + 14 + ($k++ % 3) * 8;
            $d = "M" . ($sx0 + W) . ",$sy H$bx V$dy H" . ($dx0 + W);
        } elseif ($pos[$dst]['col'] > $pos[$src]['col']) {
            $d = "M" . ($sx0 + W) . ",$sy L$dx0,$dy";
        } else {
            $d = "M$sx0,$sy L" . ($dx0 + W) . ",$dy";
        }
        $lines .= "<path d=\"$d\" fill=\"none\" stroke=\"#000\" marker-end=\"url(#a)\"/>";
    }
}

// Security + legend panel under column 0
$px = X0 + 3 * STRIDE;
$py = $colY[3];
$panel = [
 'POSTGRESQL SECURITY ARCHITECTURE',
 'Owner: tulonggis_owner',
 'App role: tulonggis_app',
 ' - SELECT + EXECUTE on SECURITY DEFINER',
 '   sp_* procedures only',
 ' - NO direct INSERT/UPDATE/DELETE grants',
 ' - privacy_consents and the *_reference_',
 '   counters: REVOKE ALL from PUBLIC and',
 '   tulonggis_app',
 '',
 'LEGEND',
 'PK primary key  FK foreign key  UQ unique',
 'No mark = NOT NULL;  NULL = nullable',
 'Arrow: FK column -> referenced primary key',
 'FK with no arrow -> staff_users.user_id',
];
$ph = count($panel) * 15 + 14;
$svg .= "<rect x=\"$px\" y=\"$py\" width=\"" . W . "\" height=\"$ph\" fill=\"#fff\" stroke=\"#000\"/>";
foreach ($panel as $i => $t) {
    $w = ($i === 0 || $t === 'LEGEND') ? ' font-weight="bold"' : '';
    $svg .= "<text x=\"" . ($px + 8) . "\" y=\"" . ($py + 20 + $i * 15) . "\"$w>" . $e($t) . "</text>";
}

// Fit A4 landscape (297x210 mm): pad the canvas to that ratio so it prints full-page.
$width = X0 * 2 + 3 * STRIDE + W;
$height = (int) max(max($colY), $py + $ph) + 16;
$ratio = 297 / 210;
if ($width / $height > $ratio) {
    $height = (int) ceil($width / $ratio);
} else {
    $width = (int) ceil($height * $ratio);
}
$out = "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"297mm\" height=\"210mm\" viewBox=\"0 0 $width $height\" "
    . "font-family=\"Consolas, 'Courier New', monospace\" font-size=\"12\">"
    . "<defs><marker id=\"a\" markerWidth=\"8\" markerHeight=\"8\" refX=\"7\" refY=\"4\" orient=\"auto\"><path d=\"M0,0 L8,4 L0,8 z\"/></marker></defs>"
    . "<rect width=\"100%\" height=\"100%\" fill=\"#fff\"/>"
    . $lines . $svg . "</svg>";

$target = __DIR__ . '/../docs/DEFENSE/schema-diagram.svg';
file_put_contents($target, $out);
echo "Wrote $target ({$width}x{$height})\n";
