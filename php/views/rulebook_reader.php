<?php
$blocks['extra_head'] ??= function($c) use (&$blocks) {
    echo '<link rel="stylesheet" href="/static/rulebooks.css?v=search">';
};
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
<header class="page-header">
  <h1>';
    echo escaped(viewAttr(($c['book'] ?? null), 'title'));
    echo '</h1>
  <div class="row">
    <a class="button" href="/rulebooks">Back to library</a>
    ';
    if (truth((op('Eq', viewAttr(($c['user'] ?? null), 'role'), 'admin')))) {
        echo '<a class="button danger" href="/rulebooks/';
        echo escaped(viewAttr(($c['book'] ?? null), 'id'));
        echo '/delete" aria-label="Delete ';
        echo escaped(viewAttr(($c['book'] ?? null), 'title'));
        echo '">Delete PDF</a>';
    }
    echo '
  </div>
</header>
<p class="secondary-text">';
    echo escaped(method(($c['categories'] ?? null), 'get', viewAttr(($c['book'] ?? null), 'category'), 'Uncategorized'));
    echo ' · PDF</p>
<form method="get" action="/rulebooks/search" class="filter-bar standalone">
  <input type="hidden" name="book" value="';
    echo escaped(viewAttr(($c['book'] ?? null), 'id'));
    echo '">
  <input type="search" name="q" maxlength="200" aria-label="Search this rulebook" placeholder="Search this rulebook" required>
  <button class="button" type="submit">Search</button>
</form>
';
    viewFile('rulebook_index_status.html', $c);
    echo '
';
    if (truth((op('Eq', viewAttr(($c['user'] ?? null), 'role'), 'admin')))) {
        echo '
';
        $c['reader_return_page'] = ($c['page'] ?? null);
        echo '
';
        viewFile('rulebook_reindex_form.html', $c);
        echo '
';
    }
    echo '
<nav class="row rulebook-reader-controls" aria-label="Rulebook pages">
  ';
    if (truth((op('Gt', ($c['page'] ?? null), 1)))) {
        echo '<a class="button" rel="prev" href="?page=';
        echo escaped(op('Sub', ($c['page'] ?? null), 1));
        echo '">Previous</a>';
    }
    echo '
  <form method="get" class="row">
    <label for="rulebook-page">Page</label>
    <input id="rulebook-page" type="number" name="page" min="1" max="';
    echo escaped(($c['pages'] ?? null));
    echo '" value="';
    echo escaped(($c['page'] ?? null));
    echo '" required>
    <span>of ';
    echo escaped(($c['pages'] ?? null));
    echo '</span>
    <button class="button" type="submit">Go</button>
  </form>
  ';
    if (truth((op('Lt', ($c['page'] ?? null), ($c['pages'] ?? null))))) {
        echo '<a class="button" rel="next" href="?page=';
        echo escaped(op('Add', ($c['page'] ?? null), 1));
        echo '">Next</a>';
    }
    echo '
</nav>
<img class="rulebook-reader-page" src="/rulebooks/';
    echo escaped(viewAttr(($c['book'] ?? null), 'id'));
    echo '/pages/';
    echo escaped(($c['page'] ?? null));
    echo '" alt="Page ';
    echo escaped(($c['page'] ?? null));
    echo ' of ';
    echo escaped(viewAttr(($c['book'] ?? null), 'title'));
    echo '" decoding="async">
';
};
viewFile('base.html', $c, $blocks);
