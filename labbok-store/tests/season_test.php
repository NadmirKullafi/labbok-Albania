<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
require __DIR__ . '/../includes/helpers.php';

echo "season_for_month\n";
t_eq('dimer',    season_for_month(1),  'January is Dimër');
t_eq('dimer',    season_for_month(2),  'February is Dimër');
t_eq('pranvere', season_for_month(3),  'March is Pranverë');
t_eq('pranvere', season_for_month(4),  'April is Pranverë');
t_eq('pranvere', season_for_month(5),  'May is Pranverë');
t_eq('vere',     season_for_month(6),  'June is Verë');
t_eq('vere',     season_for_month(7),  'July is Verë');
t_eq('vere',     season_for_month(8),  'August is Verë');
t_eq('vjeshte',  season_for_month(9),  'September is Vjeshtë');
t_eq('vjeshte',  season_for_month(10), 'October is Vjeshtë');
t_eq('vjeshte',  season_for_month(11), 'November is Vjeshtë');
t_eq('dimer',    season_for_month(12), 'December is Dimër');
t_eq('dimer',    season_for_month(0),  'month 0 clamps to a valid season');
t_eq('dimer',    season_for_month(13), 'month 13 clamps to a valid season');

echo "\nseason_hero\n";
// Build a throwaway asset root so the test never depends on real files.
$root = sys_get_temp_dir() . '/labbok_hero_' . bin2hex(random_bytes(4));
mkdir($root . '/assets/stock', 0777, true);
mkdir($root . '/assets/videos', 0777, true);

t_eq(['photo' => null, 'video' => null], season_hero('vere', $root),
     'no assets at all yields nulls');

file_put_contents($root . '/assets/videos/hero.mp4', 'x');
t_eq(['photo' => null, 'video' => 'assets/videos/hero.mp4'], season_hero('vere', $root),
     'falls back to the shared video');

file_put_contents($root . '/assets/stock/season-vere.jpg', 'x');
t_eq(['photo' => 'assets/stock/season-vere.jpg', 'video' => null], season_hero('vere', $root),
     'legacy season-<key>.jpg beats the video');

file_put_contents($root . '/assets/stock/hero-vere.jpg', 'x');
t_eq(['photo' => 'assets/stock/hero-vere.jpg', 'video' => null], season_hero('vere', $root),
     'hero-<key>.jpg wins over everything');

t_eq(['photo' => null, 'video' => null], season_hero('nosuchseason', $root),
     'unknown season key is rejected');
t_eq(['photo' => null, 'video' => null], season_hero('../../../etc/passwd', $root),
     'path traversal in the key is rejected');

// Clean up.
array_map('unlink', glob($root . '/assets/stock/*') ?: []);
array_map('unlink', glob($root . '/assets/videos/*') ?: []);
@rmdir($root . '/assets/stock'); @rmdir($root . '/assets/videos');
@rmdir($root . '/assets'); @rmdir($root);

t_done();
