<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
echo '
<dialog id="character-dice-dialog" class="character-dice-dialog" aria-labelledby="character-dice-title" data-endpoint="/dice/roll" data-csrf="';
echo escaped(($c['csrf'] ?? null));
echo '"><header class="character-dice-heading"><h2 id="character-dice-title">Dice Tray</h2><button class="button" type="button" id="close-character-dice" aria-label="Close Dice Tray">×</button></header>
';
$save = $c;
$c['dice_prefix'] = 'floating';
viewFile('dice_tray.html', $c);
$c = $save;
echo '
<details class="character-dice-history"><summary>Recent rolls <span id="character-roll-count">0</span></summary><ol id="character-roll-history"></ol><p>Rolls from this page.</p></details>
</dialog>';
