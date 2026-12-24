<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['empty'] = $macros['empty'];
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '<div class="page-heading"><div><span class="overline">THE PEOPLE IN YOUR STORIES</span><h1>Characters</h1><p>';
    echo escaped((truth((op('Eq', viewAttr(($c['user'] ?? null), 'role'), 'admin'))) ? 'All characters on this instance.' : (truth((op('Eq', viewAttr(($c['user'] ?? null), 'role'), 'gm'))) ? 'Your characters and campaign characters you are allowed to manage.' : 'All the characters you own, across your campaigns.')));
    echo '</p></div><a class="button primary" href="/characters/new">';
    echo escaped($c['icon']('plus'));
    echo 'Add character</a></div><form method="get" class="filter-bar standalone"><label class="search-input">';
    echo escaped($c['icon']('search'));
    echo '<input name="q" value="';
    echo escaped(($c['search'] ?? null));
    echo '" placeholder="Search character or class" aria-label="Search characters"></label><button class="button">Search</button>';
    if (truth(($c['search'] ?? null))) {
        echo '<a href="/characters" class="text-button">Clear</a>';
    }
    echo '</form>
';
    if (truth(($c['characters'] ?? null))) {
        if (truth(($c['drafts'] ?? null))) {
            echo '<div class="section-heading"><h2>Saved characters</h2></div>';
        }
        echo '<div class="three-grid">';
        $old2 = $c; $items2 = seq(($c['characters'] ?? null));
        foreach (array_values($items2) as $i2 => [$c['character'], $c['owner_name'], $c['campaign_name']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<a class="card character-tile" href="/characters/';
            echo escaped(viewAttr(($c['character'] ?? null), 'id'));
            echo '"><div class="row"><span class="avatar large">';
            echo escaped(viewFilter('initials', viewAttr(($c['character'] ?? null), 'name')));
            echo '</span><div><h3>';
            echo escaped(viewAttr(($c['character'] ?? null), 'name'));
            echo '</h3><p>';
            echo escaped(((truth($_v = viewAttr(($c['character'] ?? null), 'ancestry'))) ? $_v : 'Adventurer'));
            echo '</p></div></div><div class="character-class">';
            echo escaped(((truth($_v = viewAttr(($c['character'] ?? null), 'class_name'))) ? $_v : 'Class unassigned'));
            echo ' <span class="badge">Level ';
            echo escaped(viewAttr(($c['character'] ?? null), 'level'));
            echo '</span></div><footer><span>';
            echo escaped(((truth($_v = ($c['campaign_name'] ?? null))) ? $_v : 'No campaign'));
            echo '<span class="secondary-text">Owner: ';
            echo escaped(($c['owner_name'] ?? null));
            echo '</span></span>';
            echo escaped($c['icon']('arrow'));
            echo '</footer></a>';
        }
        $c = $old2;
        echo '</div>';
    } elseif (truth(!truth(($c['drafts'] ?? null)))) {
        echo '<section class="card">';
        echo escaped($c['empty']('A hero waiting to happen.', 'Create your first character, or adjust your search.', 'user'));
        echo '</section>';
    }
    echo '
';
    if (truth(($c['drafts'] ?? null))) {
        echo '
<section aria-labelledby="draft-characters-title">
  <div class="section-heading';
        if (truth(($c['characters'] ?? null))) {
            echo ' space-top';
        }
        echo '"><div><h2 id="draft-characters-title">Draft characters</h2><p>Continue an unfinished character, or add a new one.</p></div></div>
  <div class="three-grid">
    ';
        $old2 = $c; $items2 = seq(($c['drafts'] ?? null));
        foreach (array_values($items2) as $i2 => $c['draft']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '
    ';
            $c['draft_name'] = ((truth($_v = method(viewAttr(($c['draft'] ?? null), 'data'), 'get', 'name'))) ? $_v : 'Unnamed character');
            echo '
    <a class="card character-tile draft-tile" href="/characters/drafts/';
            echo escaped(viewAttr(($c['draft'] ?? null), 'id'));
            echo '">
      <div class="row"><span class="avatar large">';
            echo escaped(viewFilter('initials', ($c['draft_name'] ?? null)));
            echo '</span><div><h3>';
            echo escaped(($c['draft_name'] ?? null));
            echo '</h3><p>';
            echo escaped(method(method(($c['draft_races'] ?? null), 'get', method(viewAttr(($c['draft'] ?? null), 'data'), 'get', 'race'), new Bag([])), 'get', 'name', 'Race unassigned'));
            echo '</p></div></div>
      <div class="character-class">';
            echo escaped(method(method(($c['draft_classes'] ?? null), 'get', method(viewAttr(($c['draft'] ?? null), 'data'), 'get', 'class_id'), new Bag([])), 'get', 'name', 'Class unassigned'));
            echo ' <span class="badge">Draft</span></div>
      <footer><span>Continue editing<span class="secondary-text">Last saved ';
            echo escaped(viewFilter('date', viewAttr(($c['draft'] ?? null), 'updated_at')));
            echo '</span></span>';
            echo escaped($c['icon']('edit'));
            echo '</footer>
    </a>
    ';
        }
        $c = $old2;
        echo '
  </div>
</section>
';
    }
    echo '
';
};
viewFile('base.html', $c, $blocks);
