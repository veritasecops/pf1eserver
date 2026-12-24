<?php
echo '<dialog class="treasure-dialog" id="add-treasure-dialog" aria-labelledby="add-treasure-title">
<form id="add-treasure-form">
<h2 id="add-treasure-title">Add Coins</h2>
<label class="field"><span>Coin Type</span><select name="coin">';
$old0 = $c; $items0 = seq(($c['coin_types'] ?? null));
foreach (array_values($items0) as $i0 => [$c['coin'], $c['label'], $c['gp']]) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '<option value="';
    echo escaped(($c['coin'] ?? null));
    echo '" ';
    if (truth((op('Eq', ($c['coin'] ?? null), 'gp')))) {
        echo 'selected';
    }
    echo '>';
    echo escaped($c['sheet_label'](($c['label'] ?? null)));
    echo ' (';
    echo escaped(($c['coin'] ?? null));
    echo ') · ';
    echo escaped(($c['gp'] ?? null));
    echo ' gp each</option>';
}
$c = $old0;
echo '</select></label>
<label class="field"><span>Number Of Coins To Add</span><input type="number" name="amount" min="1" max="1000000000" step="1" value="1" required inputmode="numeric"></label>
<p id="add-treasure-error" role="alert" hidden></p>
<div class="treasure-dialog-actions"><button class="button" type="button" id="cancel-add-treasure">Cancel</button><button class="button primary" type="submit">Add Coins</button></div>
</form></dialog>';
