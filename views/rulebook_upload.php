<?php
$macros = viewFile('rulebook_fields.html', $c, [], true);
$c['category_choice'] = $macros['category_choice'];
$c['role_choices'] = $macros['role_choices'];
$blocks['extra_head'] ??= function($c) use (&$blocks) {
    echo '<link rel="stylesheet" href="/static/rulebooks.css?v=upload-progress">';
};
$blocks['page_scripts'] ??= function($c) use (&$blocks) {
    echo '<script type="module" src="/static/rulebook-upload.js?v=task-cleanup"></script>';
};
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
<header class="page-header">
  <div><h1>Upload rulebook</h1><p>Upload a PDF and choose one or more roles that can see it in the library.</p></div>
  <a class="button" href="/rulebooks">Back to library</a>
</header>
';
    if (truth(($c['error'] ?? null))) {
        echo '<div class="alert error" role="alert">';
        echo escaped(($c['error'] ?? null));
        echo '</div>';
    }
    echo '
';
    viewFile('rulebook_upload_form.html', $c);
    echo '
';
    if (truth(($c['managed_books'] ?? null))) {
        echo '
<section aria-labelledby="rulebook-access-heading">
  <h2 id="rulebook-access-heading">Manage rulebooks</h2>
  ';
        $old2 = $c; $items2 = seq(($c['managed_books'] ?? null));
        foreach (array_values($items2) as $i2 => [$c['book'], $c['roles']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '
  <details class="card form-card">
    <summary>';
            echo escaped(viewAttr(($c['book'] ?? null), 'title'));
            echo ' <span class="secondary-text">· ';
            echo escaped(method(($c['categories'] ?? null), 'get', viewAttr(($c['book'] ?? null), 'category'), 'Uncategorized'));
            echo ' · ';
            $old3 = $c; $items3 = seq(($c['roles'] ?? null));
            foreach (array_values($items3) as $i3 => $c['role']) {
                $c["loop"] = (object)["index0"=>$i3,"index"=>$i3+1,"first"=>$i3===0,"last"=>$i3+1===count($items3)];
                echo escaped(viewAttr(($c['access_roles'] ?? null), ($c['role'] ?? null)));
                if (truth(!truth(viewAttr(($c['loop'] ?? null), 'last')))) {
                    echo ', ';
                }
            }
            $c = $old3;
            echo '</span></summary>
    ';
            $c['index'] = method(($c['indexes'] ?? null), 'get', viewAttr(($c['book'] ?? null), 'id'));
            echo '
    ';
            viewFile('rulebook_index_status.html', $c);
            echo '
    ';
            if (truth(((truth($_v = ($c['index'] ?? null))) ? viewAttr(($c['index'] ?? null), 'error') : $_v))) {
                echo '<p>';
                echo escaped(viewAttr(($c['index'] ?? null), 'error'));
                echo '</p>';
            }
            echo '
    ';
            viewFile('rulebook_reindex_form.html', $c);
            echo '
    <form method="post" action="/rulebooks/';
            echo escaped(viewAttr(($c['book'] ?? null), 'id'));
            echo '/access">
      ';
            echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
            echo '
      <input type="hidden" name="previous_mask" value="';
            echo escaped(viewAttr(($c['book'] ?? null), 'access_mask'));
            echo '">
      <input type="hidden" name="previous_category" value="';
            echo escaped(((truth($_v = viewAttr(($c['book'] ?? null), 'category'))) ? $_v : ''));
            echo '">
      ';
            echo escaped($c['category_choice'](viewAttr(($c['book'] ?? null), 'category')));
            echo '
      ';
            echo escaped($c['role_choices'](($c['roles'] ?? null)));
            echo '
      <button class="button" type="submit">Save settings</button>
      <a class="button danger" href="/rulebooks/';
            echo escaped(viewAttr(($c['book'] ?? null), 'id'));
            echo '/delete">Delete PDF</a>
    </form>
  </details>
  ';
        }
        $c = $old2;
        echo '
</section>
';
    }
    echo '
';
};
viewFile('base.html', $c, $blocks);
