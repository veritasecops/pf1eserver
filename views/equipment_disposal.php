<?php
echo '<dialog id="equipment-disposal-dialog" class="equipment-disposal-dialog" aria-labelledby="equipment-disposal-title">
<header><h2 id="equipment-disposal-title">Remove Item</h2><button type="button" class="button" id="close-equipment-disposal" aria-label="Close Item Action">×</button></header>
<p id="equipment-disposal-summary"></p>
<form id="equipment-disposal-form">
<fieldset id="equipment-sale-coins"><legend>Total Sale Proceeds For The Entire Entry</legend><div class="form-grid">';
$old0 = $c; $items0 = seq(($c['coin_types'] ?? null));
foreach (array_values($items0) as $i0 => [$c['coin'], $c['label'], $c['_']]) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '<label class="field"><span>';
    echo escaped($c['sheet_label'](($c['label'] ?? null)));
    echo '</span><input type="number" id="sale-';
    echo escaped(($c['coin'] ?? null));
    echo '" data-sale-coin="';
    echo escaped(($c['coin'] ?? null));
    echo '" min="0" max="1000000000" step="1" value="0" required></label>';
}
$c = $old0;
echo '</div><p id="equipment-sale-total" role="status">Total: 0 gp</p></fieldset>
<p class="error" id="equipment-disposal-error" role="alert" hidden></p>
<div class="row"><button type="button" class="button" id="cancel-equipment-disposal">Cancel</button><button type="submit" class="button primary" id="confirm-equipment-disposal">Remove Item</button></div>
</form></dialog>';
