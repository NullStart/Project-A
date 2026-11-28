<?php
/**
 * applies presentation-only changes to the current local project.
 * backs up changed files and checks PHP syntax before writing.
 */
if (PHP_SAPI !== 'cli'){
    http_response_code(403);
    exit();
}

$root = realpath($argv[1] ?? getcwd());
if (!$root || !is_file($root . '/includes/admin.php') || !is_dir($root . '/admin')){
    fwrite(STDERR, "Supply the Project-A root directory.\n");
    exit(1);
}

$pages = [
    'index.php' => 'dashboard', 'items.php' => 'items', 'monsters.php' => 'monsters',
    'zones.php' => 'zones', 'skills.php' => 'skills', 'classes.php' => 'classes',
    'players.php' => 'players', 'logs.php' => 'logs', 'data.php' => 'data',
    'edit_item.php' => 'items', 'edit_monster.php' => 'monsters',
    'edit_zone.php' => 'zones', 'edit_skill.php' => 'skills',
    'zone_monsters.php' => 'zones', 'monster_drops.php' => 'monsters',
    'class_skills.php' => 'classes', 'monster_skills.php' => 'monsters',
    'player_inventory.php' => 'players',
    'actions/export_data.php' => 'data', 'actions/refresh_data.php' => 'data',
    'actions/save_item.php' => 'items', 'actions/save_monster.php' => 'monsters',
    'actions/save_zone.php' => 'zones', 'actions/save_skill.php' => 'skills',
    'actions/save_zone_monsters.php' => 'zones', 'actions/save_monster_drops.php' => 'monsters',
    'actions/save_class_skills.php' => 'classes', 'actions/save_monster_skills.php' => 'monsters',
    'actions/grant_item.php' => 'players', 'actions/update_inventory.php' => 'players',
    'actions/update_character.php' => 'players'
];

function stylePage($source, $page, $active){
    $base = strpos($page, 'actions/') === 0 ? '../../' : '../';
    $editor = strpos($page, 'edit_') === 0;
    $source = str_replace("\r\n", "\n", $source);

    // replace only the known document shell, not application logic
    if (strpos($source, 'renderAdminHeader(') === false){
        $pattern = '~\?>\s*<!DOCTYPE html>\s*<html[^>]*>\s*<head>.*?</head>\s*<body[^>]*>\s*<h1>(.*?)</h1>~is';
        $source = preg_replace_callback($pattern, function($match) use ($active, $base){
            $heading = trim($match[1]);
            if ($heading === '<?php echo $title; ?>'){
                $title = '$title';
            }
            else if (strpos($heading, '<?') === false && strip_tags($heading) === $heading){
                $title = var_export($heading, true);
            }
            else {
                throw new RuntimeException('unrecognized page heading');
            }
            return "\nrequire_once __DIR__ . '/" . $base . "includes/admin_layout.php';\nrenderAdminHeader($title, '$active', '$base');\n?>";
        }, $source, 1, $count);
        if ($count !== 1){
            throw new RuntimeException('unrecognized HTML header');
        }
    }
    else {
        // refuse partially applied layouts rather than guessing
        if (preg_match('~<!DOCTYPE html>|<body\b|</head>~i', $source)){
            throw new RuntimeException('mixed old and new page headers');
        }
        $inside = false;
        foreach (token_get_all($source) as $token){
            if (is_array($token) && $token[0] === T_STRING && $token[1] === 'renderAdminHeader'){
                $inside = true;
            }
        }
        if (!$inside){
            throw new RuntimeException('header call is outside PHP');
        }
        if (strpos($source, 'admin_layout.php') === false){
            throw new RuntimeException('missing layout include');
        }
    }
    if (strpos($source, 'renderAdminFooter(') === false){
        $source = preg_replace('~</body>\s*</html>\s*$~i', '<?php renderAdminFooter(); ?>' . "\n", $source, 1, $count);
        if ($count !== 1){
            throw new RuntimeException('unrecognized HTML footer');
        }
    }
    else if (preg_match('~</body>|</html>~i', $source)){
        throw new RuntimeException('mixed old and new page footers');
    }

    // wrap each unstyled table without changing rows or PHP expressions
    $source = preg_replace_callback('~(?:<div class="table-container">\s*)?<table\b[^>]*>.*?</table>(?:\s*</div>(?=\s*(?:<|$)))?~is', function($match){
        $block = $match[0];
        if (strpos($block, '<div class="table-container">') === 0){
            return $block;
        }
        // do not consume a closing div belonging to the surrounding page
        $end = strpos($block, '</table>') + strlen('</table>');
        $tail = substr($block, $end);
        $table = substr($block, 0, $end);
        $table = preg_replace('~\s+(?:border|cellpadding|cellspacing)="[^"]*"~i', '', $table, -1);
        return '<div class="table-container">' . "\n" . $table . "\n</div>" . $tail;
    }, $source);

    // style create links and existing editor cancel links
    $source = preg_replace('~<a href="(edit_(?:item|monster|zone|skill)\.php)">(\s*Create\s+[^<]+)</a>~i', '<a class="button" href="$1">$2</a>', $source);
    if ($editor){
        if (strpos($source, 'editor-section') === false){
            $source = preg_replace('~<form\s+action=~i', '<form class="editor-form" action=', $source, 1);
            $start = strpos($source, '<h2>');
            $end = strpos($source, '<hr>', $start === false ? 0 : $start);
            if ($start === false || $end === false){
                throw new RuntimeException('unrecognized editor sections');
            }
            $fields = substr($source, $start, $end - $start);
            $first = true;
            $fields = preg_replace_callback('~<h2>([^<]+)</h2>~', function($match) use (&$first){
                $prefix = $first ? '' : "</div>\n</section>\n\n";
                $first = false;
                return $prefix . '<section class="editor-section">' . "\n    " . $match[0] . "\n    " . '<div class="form-grid">';
            }, $fields);
            $fields = preg_replace('~<p>\s*<label>Description:</label>\s*(?:<br>\s*)?~', '<p class="form-full">' . "\n    <label>Description:</label>\n    ", $fields);
            $fields = preg_replace('~<p>(Leave empty[^<]+|Example:[^<]+)</p>~', '<p class="form-full form-help">$1</p>', $fields);
            $source = substr($source, 0, $start) . $fields . "</div>\n</section>\n\n<div class=\"form-actions\">" . substr($source, $end + 4);
            $source = preg_replace('~</form>~', "</div>\n</form>", $source, 1);
        }
        $source = preg_replace('~<a href="((?:items|monsters|zones|skills)\.php)">\s*Cancel\s*</a>~', '<a class="button button-secondary" href="$1">Cancel</a>', $source);
    }
    return $source;
}

$changes = [];
$skipped = [];
foreach ($pages as $page => $active){
    $relative = 'admin/' . $page;
    $path = $root . '/' . $relative;
    if (!is_file($path)){
        $skipped[] = "$relative: not present";
        continue;
    }
    try {
        $source = file_get_contents($path);
        $updated = stylePage($source, $page, $active);
        if ($source !== $updated){
            $changes[$relative] = $updated;
        }
    }
    catch (Throwable $e){
        $skipped[] = "$relative: " . $e->getMessage();
    }
}
foreach (['css/admin.css', 'includes/admin_layout.php'] as $relative){
    $changes[$relative] = file_get_contents(__DIR__ . '/' . $relative);
}

// lint every candidate before writing to the project
foreach ($changes as $relative => $content){
    if (substr($relative, -4) !== '.php'){
        continue;
    }
    $temp = tempnam(sys_get_temp_dir(), 'admin_ui_');
    file_put_contents($temp, $content);
    $output = [];
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($temp) . ' 2>&1', $output, $status);
    unlink($temp);
    if ($status !== 0){
        fwrite(STDERR, "Syntax check failed: $relative\n" . implode("\n", $output) . "\nNo files changed.\n");
        exit(1);
    }
}

$backup = dirname($root) . '/Project-A-admin-ui-backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3));
foreach ($changes as $relative => $content){
    $path = $root . '/' . $relative;
    if (is_file($path)){
        $dest = $backup . '/' . $relative;
        if (!is_dir(dirname($dest)) && !mkdir(dirname($dest), 0777, true)){
            throw new RuntimeException('Cannot create backup directory.');
        }
        if (!copy($path, $dest)){
            throw new RuntimeException('Cannot back up ' . $relative);
        }
    }
}
foreach ($changes as $relative => $content){
    $path = $root . '/' . $relative;
    if (!is_dir(dirname($path)) && !mkdir(dirname($path), 0777, true)){
        throw new RuntimeException('Cannot create directory: ' . dirname($path));
    }
    if (file_put_contents($path, $content) === false){
        throw new RuntimeException('Cannot write ' . $relative . '. Backups: ' . $backup);
    }
    echo "Updated: $relative\n";
}
foreach ($skipped as $message){
    echo "Skipped: $message\n";
}
echo "Backup: $backup\n";
echo "Done. Reload the admin pages. No database operations were performed.\n";
