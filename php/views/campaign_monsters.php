<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['empty'] = $macros['empty'];
$c['csrf_input'] = $macros['csrf_input'];
echo '
<section class="card" id="monster-index" aria-labelledby="monster-index-title">
  <div class="card-heading">
    <h2 id="monster-index-title">Monster Index</h2>
    <a class="button primary small" href="/campaigns/';
echo escaped(viewAttr(($c['campaign'] ?? null), 'id'));
echo '/monsters/catalog">';
echo escaped($c['icon']('plus'));
echo 'Add monsters</a>
  </div>
  ';
if (truth(($c['monster_entries'] ?? null))) {
    echo '
  <div class="table-scroll" role="region" aria-labelledby="monster-index-title" tabindex="0">
    <table aria-labelledby="monster-index-title">
      <thead><tr><th scope="col">Monster</th><th scope="col">CR</th><th scope="col">Type</th><th scope="col">Environment</th><th scope="col">Notes</th><th scope="col">Actions</th></tr></thead>
      <tbody>
      ';
    $old1 = $c; $items1 = seq(($c['monster_entries'] ?? null));
    foreach (array_values($items1) as $i1 => [$c['copy'], $c['entry']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '
        ';
        $c['detail_url'] = (viewString('/campaigns/') . viewString(viewAttr(($c['campaign'] ?? null), 'id')) . viewString('/monsters/roster/') . viewString(viewAttr(($c['copy'] ?? null), 'id')));
        echo '
        <tr>
          <th scope="row"><a class="text-button" href="';
        echo escaped(($c['detail_url'] ?? null));
        echo '">';
        echo escaped(viewAttr(($c['entry'] ?? null), 'name'));
        echo '</a></th>
          <td>';
        echo escaped(((truth($_v = viewAttr(($c['entry'] ?? null), 'cr'))) ? $_v : '—'));
        echo '</td><td>';
        echo escaped(((truth($_v = viewAttr(($c['entry'] ?? null), 'type'))) ? $_v : '—'));
        echo '</td><td>';
        echo escaped(((truth($_v = viewAttr(($c['entry'] ?? null), 'environment'))) ? $_v : '—'));
        echo '</td>
          <td class="monster-roster-notes">
            ';
        if (truth(viewAttr(viewAttr(($c['copy'] ?? null), 'stat_block'), 'notes'))) {
            echo '<div class="monster-notes">';
            echo escaped(viewAttr(viewAttr(($c['copy'] ?? null), 'stat_block'), 'notes'));
            echo '</div>';
        }
        echo '
            <details>
              <summary>';
        echo escaped((truth(viewAttr(viewAttr(($c['copy'] ?? null), 'stat_block'), 'notes')) ? 'Edit notes' : 'Add notes'));
        echo '</summary>
              <form class="stack" method="post" action="';
        echo escaped(($c['detail_url'] ?? null));
        echo '/notes">
                ';
        echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
        echo '
                <input type="hidden" name="version" value="';
        echo escaped(viewAttr(($c['copy'] ?? null), 'version'));
        echo '">
                <textarea name="notes" rows="3" maxlength="20000" aria-label="Notes for ';
        echo escaped(viewAttr(($c['entry'] ?? null), 'name'));
        echo '">';
        echo escaped(viewAttr(viewAttr(($c['copy'] ?? null), 'stat_block'), 'notes'));
        echo '</textarea>
                <button class="button small" type="submit">Save notes</button>
              </form>
            </details>
          </td>
          <td>
            <form class="row" method="post" action="/campaigns/';
        echo escaped(viewAttr(($c['campaign'] ?? null), 'id'));
        echo '/monsters/remove">
              ';
        echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
        echo '<input type="hidden" name="monster_id" value="';
        echo escaped(viewAttr(($c['copy'] ?? null), 'id'));
        echo '">
              <a class="button small" href="';
        echo escaped(($c['detail_url'] ?? null));
        echo '/edit" aria-label="Edit ';
        echo escaped(viewAttr(($c['entry'] ?? null), 'name'));
        echo '">Edit</a>
              <button class="button small" aria-label="Remove ';
        echo escaped(viewAttr(($c['entry'] ?? null), 'name'));
        echo '">Remove</button>
            </form>
          </td>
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
    echo escaped($c['empty']('No monsters added yet.', 'Choose monsters from the catalog to build this campaign’s index.', 'book'));
    echo '
  ';
}
echo '
</section>';
