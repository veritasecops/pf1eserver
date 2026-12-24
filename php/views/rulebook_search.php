<?php
$blocks['extra_head'] ??= function($c) use (&$blocks) {
    echo '<link rel="stylesheet" href="/static/rulebooks.css?v=search">';
};
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
<header class="page-header">
  <div><h1>';
    echo escaped((truth(($c['book'] ?? null)) ? (viewString('Search ') . viewString(viewAttr(($c['book'] ?? null), 'title'))) : 'Search rulebooks'));
    echo '</h1><p>Search words or put a phrase in quotes. Results use PDF page numbers.</p></div>
  <a class="button" href="';
    echo escaped((truth(($c['book'] ?? null)) ? (viewString('/rulebooks/') . viewString(viewAttr(($c['book'] ?? null), 'id')) . viewString('/read')) : '/rulebooks'));
    echo '">Back</a>
</header>
<form method="get" action="/rulebooks/search" class="filter-bar standalone">
  ';
    if (truth(($c['book'] ?? null))) {
        echo '<input type="hidden" name="book" value="';
        echo escaped(viewAttr(($c['book'] ?? null), 'id'));
        echo '">';
    }
    echo '
  <input type="search" name="q" value="';
    echo escaped(($c['query'] ?? null));
    echo '" maxlength="200" aria-label="Search rulebook text" placeholder="Search rulebook text" required>
  ';
    if (truth(!truth(($c['book'] ?? null)))) {
        echo '<select name="category" aria-label="Category"><option value="">All categories</option>';
        $old2 = $c; $items2 = seq(method(($c['categories'] ?? null), 'items'));
        foreach (array_values($items2) as $i2 => [$c['key'], $c['label']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<option value="';
            echo escaped(($c['key'] ?? null));
            echo '"';
            if (truth((op('Eq', ($c['key'] ?? null), ($c['category'] ?? null))))) {
                echo ' selected';
            }
            echo '>';
            echo escaped(($c['label'] ?? null));
            echo '</option>';
        }
        $c = $old2;
        echo '</select>';
    }
    echo '
  <button class="button" type="submit">Search</button>
</form>
';
    if (truth(($c['error'] ?? null))) {
        echo '<div class="alert error" role="alert">';
        echo escaped(($c['error'] ?? null));
        echo '</div>';
    }
    echo '
';
    if (truth(($c['pending'] ?? null))) {
        echo '<p class="secondary-text">';
        echo escaped(($c['pending'] ?? null));
        echo ' accessible ';
        echo escaped((truth((op('Eq', ($c['pending'] ?? null), 1))) ? 'rulebook has' : 'rulebooks have'));
        echo ' incomplete indexes. More matches may appear after indexing finishes.</p>';
    }
    echo '
';
    if (truth(($c['title_matches'] ?? null))) {
        echo '<section><h2>Matching titles</h2><ul>';
        $old2 = $c; $items2 = seq(($c['title_matches'] ?? null));
        foreach (array_values($items2) as $i2 => $c['match']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<li><a href="/rulebooks/';
            echo escaped(viewAttr(($c['match'] ?? null), 'id'));
            echo '/read">';
            echo escaped(viewAttr(($c['match'] ?? null), 'title'));
            echo '</a></li>';
        }
        $c = $old2;
        echo '</ul></section>';
    }
    echo '
';
    if (truth(((truth($_v = ($c['query'] ?? null))) ? !truth(($c['error'] ?? null)) : $_v))) {
        echo '
<p>';
        echo escaped(($c['total'] ?? null));
        echo ' matching ';
        echo escaped((truth((op('Eq', ($c['total'] ?? null), 1))) ? 'page' : 'pages'));
        echo '</p>
<ol class="rulebook-search-results">
  ';
        $old2 = $c; $items2 = seq(($c['results'] ?? null));
        foreach (array_values($items2) as $i2 => $c['result']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '
  <li class="card">
    <h2><a href="/rulebooks/';
            echo escaped(viewAttr(viewAttr(($c['result'] ?? null), 'book'), 'id'));
            echo '/read?page=';
            echo escaped(viewAttr(($c['result'] ?? null), 'page'));
            echo '">';
            echo escaped(viewAttr(viewAttr(($c['result'] ?? null), 'book'), 'title'));
            echo ' · Page ';
            echo escaped(viewAttr(($c['result'] ?? null), 'page'));
            echo '</a></h2>
    <p class="secondary-text">';
            echo escaped(method(($c['categories'] ?? null), 'get', viewAttr(viewAttr(($c['result'] ?? null), 'book'), 'category'), 'Uncategorized'));
            if (truth(viewAttr(($c['result'] ?? null), 'ocr'))) {
                echo ' · OCR text';
            }
            echo '</p>
    <p>';
            echo escaped(viewAttr(($c['result'] ?? null), 'snippet'));
            echo '</p>
  </li>
  ';
        }
        $c = $old2;
        if (!$items2) {
            echo '<li>No matching pages.</li>';
        }
        echo '
</ol>
';
        if (truth((op('Gt', ($c['pages'] ?? null), 1)))) {
            echo '<nav class="row" aria-label="Search result pages">';
            if (truth((op('Gt', ($c['page'] ?? null), 1)))) {
                echo '<a class="button" href="?';
                echo escaped(($c['pagination_query'] ?? null));
                echo '&amp;page=';
                echo escaped(op('Sub', ($c['page'] ?? null), 1));
                echo '">Previous</a>';
            }
            echo '<span>Page ';
            echo escaped(($c['page'] ?? null));
            echo ' of ';
            echo escaped(($c['pages'] ?? null));
            echo '</span>';
            if (truth((op('Lt', ($c['page'] ?? null), ($c['pages'] ?? null))))) {
                echo '<a class="button" href="?';
                echo escaped(($c['pagination_query'] ?? null));
                echo '&amp;page=';
                echo escaped(op('Add', ($c['page'] ?? null), 1));
                echo '">Next</a>';
            }
            echo '</nav>';
        }
        echo '
';
    }
    echo '
';
};
viewFile('base.html', $c, $blocks);
