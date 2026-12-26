<?php
echo '<section class="card" id="npcs" aria-labelledby="campaign-npcs-title">
  <div class="card-heading">
    <h2 id="campaign-npcs-title">Non-player characters</h2>
    <div class="row">
      <a class="button small" href="/campaigns/';
echo escaped(viewAttr(($c['campaign'] ?? null), 'id'));
echo '/npcs/catalog">';
echo escaped($c['icon']('plus'));
echo 'Add NPC</a>
      <a class="button primary small" href="/campaigns/';
echo escaped(viewAttr(($c['campaign'] ?? null), 'id'));
echo '/npcs/new">';
echo escaped($c['icon']('plus'));
echo 'Create NPC</a>
    </div>
  </div>
  ';
if (truth(((truth($_v = ($c['npcs'] ?? null))) ? $_v : ($c['npc_drafts'] ?? null)))) {
    echo '
  <div class="table-scroll" tabindex="0" role="region" aria-labelledby="campaign-npcs-title">
    <table aria-labelledby="campaign-npcs-title">
      <thead><tr><th scope="col">Name</th><th scope="col">Ancestry</th><th scope="col">Class</th><th scope="col">Level</th><th scope="col">Status</th></tr></thead>
      <tbody>
        ';
    $old1 = $c; $items1 = seq(($c['npcs'] ?? null));
    foreach (array_values($items1) as $i1 => $c['npc']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '
        <tr>
          <td><a class="text-button" href="/characters/';
        echo escaped(viewAttr(($c['npc'] ?? null), 'id'));
        echo '">';
        echo escaped(viewAttr(($c['npc'] ?? null), 'name'));
        echo '</a></td>
          <td>';
        echo escaped(((truth($_v = viewAttr(($c['npc'] ?? null), 'ancestry'))) ? $_v : '—'));
        echo '</td><td>';
        echo escaped(((truth($_v = viewAttr(($c['npc'] ?? null), 'class_name'))) ? $_v : '—'));
        echo '</td><td>';
        echo escaped(viewAttr(($c['npc'] ?? null), 'level'));
        echo '</td><td>Complete</td>
        </tr>
        ';
    }
    $c = $old1;
    echo '
        ';
    $old1 = $c; $items1 = seq(($c['npc_drafts'] ?? null));
    foreach (array_values($items1) as $i1 => $c['draft']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '
        <tr>
          <td><a class="text-button" href="/characters/drafts/';
        echo escaped(viewAttr(($c['draft'] ?? null), 'id'));
        echo '">';
        echo escaped(((truth($_v = viewAttr(viewAttr(($c['draft'] ?? null), 'data'), 'name'))) ? $_v : 'Unnamed NPC'));
        echo '</a></td>
          <td>';
        echo escaped(method(method(($c['draft_races'] ?? null), 'get', viewAttr(viewAttr(($c['draft'] ?? null), 'data'), 'race'), new Bag([])), 'get', 'name', '—'));
        echo '</td>
          <td>';
        echo escaped(method(method(($c['draft_classes'] ?? null), 'get', viewAttr(viewAttr(($c['draft'] ?? null), 'data'), 'class_id'), new Bag([])), 'get', 'name', '—'));
        echo '</td>
          <td>1</td><td><span class="badge">Draft</span></td>
        </tr>
        ';
    }
    $c = $old1;
    echo '
      </tbody>
    </table>
  </div>
  ';
} else {
    echo '
  ';
    echo escaped($c['empty']('No NPCs yet.', 'Add an NPC from the codex or create your own.', 'user'));
    echo '
  ';
}
echo '
</section>';
