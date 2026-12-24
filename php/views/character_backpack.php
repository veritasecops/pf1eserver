<?php
echo '<dialog class="pw-weapon-picker character-backpack" id="character-backpack" aria-labelledby="backpack-title" data-endpoint="/characters/';
echo escaped(viewAttr(($c['character'] ?? null), 'id'));
echo '/backpack">
  <div class="pw-weapon-picker-form">
    <header class="pw-weapon-picker-heading">
      <div><h2 id="backpack-title">Backpack</h2><p>Browse carried items or record your own.</p></div>
      <button class="icon-button" type="button" data-close-backpack aria-label="Close Backpack">×</button>
    </header>
    <div class="pw-equipment-tabs" role="tablist" aria-label="Backpack Item Groups">
      ';
$old0 = $c; $items0 = seq(pk_list([pk_list(['all', 'All Items']), pk_list(['material', 'Special Materials']), pk_list(['misc', 'Miscellaneous'])]));
foreach (array_values($items0) as $i0 => [$c['key'], $c['label']]) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '
      <button type="button" role="tab" id="backpack-tab-';
    echo escaped(($c['key'] ?? null));
    echo '" data-backpack-tab="';
    echo escaped(($c['key'] ?? null));
    echo '" aria-controls="backpack-results" aria-selected="';
    echo escaped((truth(viewAttr(($c['loop'] ?? null), 'first')) ? 'true' : 'false'));
    echo '"';
    if (truth(!truth(viewAttr(($c['loop'] ?? null), 'first')))) {
        echo ' tabindex="-1"';
    }
    echo '>';
    echo escaped(($c['label'] ?? null));
    echo '</button>
      ';
}
$c = $old0;
echo '
    </div>
    <div id="backpack-results" role="tabpanel" aria-labelledby="backpack-tab-all">
      <div class="pw-weapon-filters backpack-filters">
        <label>Search By Name<input type="search" id="backpack-search" autocomplete="off" autofocus></label>
        <label>Category<select id="backpack-category"><option value="">All Categories</option></select></label>
      </div>
      <p class="pw-weapon-result-count" id="backpack-status" role="status"></p>
      <div id="backpack-list" class="pw-weapon-results" tabindex="0" role="region" aria-label="Backpack Items">
        <table>
          <thead><tr><th scope="col">Item</th><th scope="col">Qty</th><th scope="col">Value Each</th><th scope="col">Total Value</th><th scope="col">Actions</th></tr></thead>
          <tbody></tbody>
        </table>
      </div>
    </div>
    <form id="backpack-add" class="pw-weapon-picker-footer">
      <div class="backpack-fields">
        <label class="field"><span>Item Name</span><input name="name" maxlength="150" required></label>
        <label class="field"><span>Quantity</span><input name="quantity" type="number" min="1" max="1000000" step="1" value="1" required></label>
        <label class="field"><span>Value Per Item (gp)</span><input name="value" type="number" min="0" max="1000000" step="0.01" required></label>
      </div>
      <p class="pw-weapon-submit-error" id="backpack-error" role="alert" hidden></p>
      <div class="pw-weapon-picker-actions"><button class="button primary" type="submit">Add Item</button></div>
    </form>
  </div>
  <script type="application/json" id="backpack-items">';
echo escaped(viewFilter('tojson', ($c['backpack_items'] ?? null)));
echo '</script>
</dialog>';
