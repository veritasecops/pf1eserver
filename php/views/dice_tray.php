<?php
echo '      <section class="pw-dice-tray"><div class="pw-dice-title"><span>';
echo escaped($c['icon']('spark'));
echo 'DICE TRAY</span><span class="pw-live-dot"></span></div>
        <canvas id="';
echo escaped(viewFilter('default', ($c['dice_prefix'] ?? null), 'pw'));
echo '-dice-canvas" aria-hidden="true"></canvas>
        <div class="pw-dice-result" id="';
echo escaped(viewFilter('default', ($c['dice_prefix'] ?? null), 'pw'));
echo '-dice-result" role="status" aria-live="polite"><strong>Ready to roll</strong><span class="secondary-text">Choose your dice below.</span></div>
        <div class="pw-dice-types" id="';
echo escaped(viewFilter('default', ($c['dice_prefix'] ?? null), 'pw'));
echo '-dice-types" aria-label="Dice types">';
$old0 = $c; $items0 = seq(pk_list([4, 6, 8, 10, 12, 20, 100]));
foreach (array_values($items0) as $i0 => $c['sides']) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '<button type="button" data-die="';
    echo escaped(($c['sides'] ?? null));
    echo '" aria-pressed="';
    echo escaped((truth((op('Eq', ($c['sides'] ?? null), 20))) ? 'true' : 'false'));
    echo '">d';
    echo escaped(($c['sides'] ?? null));
    echo '</button>';
}
$c = $old0;
echo '</div>
        <div class="pw-dice-controls"><label>Dice<input type="number" id="';
echo escaped(viewFilter('default', ($c['dice_prefix'] ?? null), 'pw'));
echo '-dice-count" value="1" min="1" max="20" aria-label="Number of dice" required></label><label>Modifier<input type="number" id="';
echo escaped(viewFilter('default', ($c['dice_prefix'] ?? null), 'pw'));
echo '-dice-modifier" value="0" min="-1000" max="1000" aria-label="Dice modifier" required></label></div>
        <button class="button primary full-button" type="button" id="';
echo escaped(viewFilter('default', ($c['dice_prefix'] ?? null), 'pw'));
echo '-roll">Roll 1d20</button><p class="pw-percentile-note">d100 uses tens and units dice. 00 + 0 means 100.</p>
      </section>';
