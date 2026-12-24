<?php
$macros = viewFile('components.html', $c, [], true);
$c['csrf_input'] = $macros['csrf_input'];
echo '
<dialog class="campaign-character-dialog card padded" id="campaign-character-dialog" aria-labelledby="campaign-character-title">
  <h2 id="campaign-character-title">Add character</h2>
  ';
if (truth(($c['character_options'] ?? null))) {
    echo '
  <form class="stack" method="post" action="/campaigns/';
    echo escaped(viewAttr(($c['campaign'] ?? null), 'id'));
    echo '/characters">
    ';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo '
    <fieldset class="campaign-character-options">
      <legend>Choose an existing character</legend>
      ';
    $old1 = $c; $items1 = seq(($c['character_options'] ?? null));
    foreach (array_values($items1) as $i1 => [$c['character'], $c['owner_name']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '
      <label class="list-row">
        <input type="radio" name="character_id" value="';
        echo escaped(viewAttr(($c['character'] ?? null), 'id'));
        echo '" required>
        <span><strong>';
        echo escaped(viewAttr(($c['character'] ?? null), 'name'));
        echo '</strong><span class="secondary-text">';
        echo escaped(((truth($_v = viewAttr(($c['character'] ?? null), 'class_name'))) ? $_v : 'Adventurer'));
        echo ' ';
        echo escaped(viewAttr(($c['character'] ?? null), 'level'));
        echo ' · ';
        echo escaped(($c['owner_name'] ?? null));
        echo '</span></span>
      </label>
      ';
    }
    $c = $old1;
    echo '
    </fieldset>
    <div class="form-actions">
      <button class="button" type="submit" form="cancel-campaign-character">Cancel</button>
      <button class="button primary" type="submit">Add character</button>
    </div>
  </form>
  <form method="dialog" id="cancel-campaign-character"></form>
  ';
} else {
    echo '
  <p class="hint">No unassigned characters are available to add.</p>
  <form method="dialog" class="form-actions"><button class="button">Close</button></form>
  ';
}
echo '
</dialog>';
