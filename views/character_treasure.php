<?php
echo '<dialog class="treasure-dialog character-treasure" id="character-treasure" aria-labelledby="treasure-title">
<div class="treasure-modal-heading"><h2 id="treasure-title">Treasure</h2><button class="treasure-close" type="button" id="close-treasure" aria-label="Close Treasure">×</button></div>
<p class="treasure-balance">On Hand <output id="treasure-total" tabindex="0" data-sheet-formula="On-hand value in gold pieces = copper pieces ÷ 100 + silver pieces ÷ 10 + gold pieces + platinum pieces × 10." title="On-hand value in gold pieces = copper pieces ÷ 100 + silver pieces ÷ 10 + gold pieces + platinum pieces × 10.">';
echo escaped((truth(!truth((($c['treasure_gp'] ?? null) === null))) ? (viewString(($c['treasure_gp'] ?? null)) . viewString(' gp')) : 'Check coin amounts'));
echo '</output></p>
<div class="treasure-content">
<div class="treasure-coins">
';
$old0 = $c; $items0 = seq(($c['coin_types'] ?? null));
foreach (array_values($items0) as $i0 => [$c['coin'], $c['label'], $c['gp']]) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '<div class="treasure-coin" data-treasure-coin="';
    echo escaped(($c['coin'] ?? null));
    echo '"><label for="ds-money.';
    echo escaped(($c['coin'] ?? null));
    echo '">';
    echo escaped($c['sheet_label'](($c['label'] ?? null)));
    echo ' <span>(';
    echo escaped(($c['coin'] ?? null));
    echo ')</span></label><div class="treasure-coin-controls"><input id="ds-money.';
    echo escaped(($c['coin'] ?? null));
    echo '" name="money.';
    echo escaped(($c['coin'] ?? null));
    echo '" type="number" value="';
    echo escaped(((truth($_v = method(($c['deluxe'] ?? null), 'get', (viewString('money.') . viewString(($c['coin'] ?? null))), ''))) ? $_v : '0'));
    echo '" min="0" max="1000000000" step="any" aria-label="';
    echo escaped($c['sheet_label'](($c['label'] ?? null)));
    echo ' (';
    echo escaped(($c['coin'] ?? null));
    echo ')" readonly><button type="button" class="treasure-remove" data-remove-coins="';
    echo escaped(($c['coin'] ?? null));
    echo '" aria-label="Remove All ';
    echo escaped($c['sheet_label'](($c['label'] ?? null)));
    echo '" title="Remove All ';
    echo escaped($c['sheet_label'](($c['label'] ?? null)));
    echo '">×</button></div><span class="treasure-rate">1 ';
    echo escaped(($c['coin'] ?? null));
    echo ' = ';
    echo escaped(($c['gp'] ?? null));
    echo ' gp</span></div>';
}
$c = $old0;
echo '
</div>
<div class="treasure-footer"><a href="https://www.aonprd.com/Rules.aspx?ID=107" target="_blank" rel="noopener noreferrer">Coin Exchange Table ↗</a>';
echo escaped($c['source_note']('https://www.aonprd.com/Rules.aspx?ID=107'));
echo '<div class="treasure-actions"><button type="button" class="button small" id="add-treasure">Add Coins</button></div></div>
<p id="treasure-validation" class="treasure-validation" role="status" hidden></p>
</div></dialog>';
