<?php

function help__inline($value) {
    $value = pk_html_escape($value);
    $value = pk_re_sub('`([^`]+)`', '<code>\\1</code>', $value);
    $value = pk_re_sub('\\*\\*([^*]+)\\*\\*', '<strong>\\1</strong>', $value);
    return pk_re_sub('\\[([^\\]]+)\\]\\((/help/[a-z-]+)\\)', '<a href="\\2">\\1</a>', $value);
}

function help__markdown($value) {
    [$result, $toc, $paragraph, $code, $used] = new Bag([new Bag([], 'list'), new Bag([], 'list'), new Bag([], 'list'), null, mapping([])], 'list');
    $in_list = false;
    $flush = function() use (&$paragraph, &$result) {
        if (truth($paragraph)) {
            method($result, 'append', op('Add', op('Add', '<p>', help__inline(method(' ', 'join', $paragraph))), '</p>'));
            method($paragraph, 'clear');
        }
    };
    foreach (seq(method($value, 'splitlines')) as $line) {
        if (truth(method($line, 'startswith', '```'))) {
            $flush();
            if (truth($in_list)) {
                method($result, 'append', '</ul>');
                $in_list = false;
            }
            if (truth(($code === null))) {
                $code = new Bag([], 'list');
            } else {
                method($result, 'append', op('Add', op('Add', '<pre><code>', pk_html_escape(method('
', 'join', $code))), '</code></pre>'));
                $code = null;
            }
            continue;
        }
        if (truth(($code !== null))) {
            method($code, 'append', $line);
            continue;
        }
        if (truth(method($line, 'startswith', '- '))) {
            $flush();
            if (truth(!truth($in_list))) {
                method($result, 'append', '<ul>');
                $in_list = true;
            }
            method($result, 'append', op('Add', op('Add', '<li>', help__inline(sliceOf($line, 2, null, null))), '</li>'));
            continue;
        }
        if (truth($in_list)) {
            method($result, 'append', '</ul>');
            $in_list = false;
        }
        if (truth(method($line, 'startswith', '## '))) {
            $flush();
            $title = sliceOf($line, 3, null, null);
            $slug = ((truth($_v = method(pk_re_sub('[^a-z0-9]+', '-', method($title, 'lower')), 'strip', '-'))) ? $_v : 'section');
            $used[$slug] = op('Add', method($used, 'get', $slug, 0), 1);
            $anchor = op('Add', $slug, (truth(op('Gt', at($used, $slug), 1)) ? ('-' . fmt(at($used, $slug), null)) : ''));
            method($result, 'append', ('<h2 id="' . fmt($anchor, null) . '">' . fmt(help__inline($title), null) . '</h2>'));
            method($toc, 'append', new Bag([$anchor, $title], 'list'));
        } else {
            if (truth(!truth(method($line, 'strip')))) {
                $flush();
            } else {
                method($paragraph, 'append', method($line, 'strip'));
            }
        }
    }
    $flush();
    if (truth($in_list)) {
        method($result, 'append', '</ul>');
    }
    if (truth(($code !== null))) {
        method($result, 'append', op('Add', op('Add', '<pre><code>', pk_html_escape(method('
', 'join', $code))), '</code></pre>'));
    }
    return new Bag([method('
', 'join', $result), $toc], 'list');
}

function help__public_help($request, ...$_kw) {
    $data = new Bag(array_filter($_kw, "is_string", ARRAY_FILTER_USE_KEY));
    return pk_templates_TemplateResponse(...['request' => $request, 'name' => 'help.html', 'context' => mapping([['user', null], ['csrf', ''], ['flash', null], ['limited', false], ['path', attr(attr($request, 'url'), 'path')], ['title', 'Help & guides'], ['guides', help__articles()], ['guide', null], ['query', ''], $data])]);
}

function help__help_index($request) {
    $query = method(sliceOf(method(attr($request, 'query_params'), 'get', 'q', ''), null, 100, null), 'strip');
    $guides = help__articles();
    if (truth($query)) {
        $terms = pk_re_findall('\\w+', method($query, 'casefold'));
        $ranked = new Bag([], 'list');
        foreach (seq($guides) as $article) {
            $haystack = method(op('Add', op('Add', op('Add', op('Add', at($article, 'title'), ' '), at($article, 'summary')), ' '), at($article, 'text')), 'casefold');
            $hits = pk_sum((function() use (&$haystack, &$terms) { $_out = new Bag([], 'list'); foreach (seq($terms) as $term) { $_out[] = op('In', $term, $haystack); } return $_out; })());
            if (truth($hits)) {
                $score = op('Add', op('Add', $hits, (truth(op('Eq', $hits, pk_len($terms))) ? 100 : 0)), pk_sum((function() use (&$article, &$terms) { $_out = new Bag([], 'list'); foreach (seq($terms) as $term) { if (!truth(op('In', $term, method(at($article, 'title'), 'casefold')))) continue; $_out[] = 10; } return $_out; })()));
                method($ranked, 'append', new Bag([$score, $article], 'list'));
            }
        }
        $guides = (function() use (&$ranked) { $_out = new Bag([], 'list'); foreach (seq(pk_sorted($ranked, ...['key' => fn($pair) => -(at($pair, 0))])) as [$_, $article]) { $_out[] = $article; } return $_out; })();
    }
    return help__public_help($request, ...['title' => 'Help & guides', 'results' => $guides, 'query' => $query]);
}

function help__manual() {
    $content = '# Pathkeeper administration & authentication manual

';
    $content = op('Add', $content, method('

---

', 'join', (function() { $_out = new Bag([], 'list'); foreach (seq(help__articles()) as $article) { $_out[] = ('# ' . fmt(at($article, 'title'), null) . '

' . fmt(at($article, 'text'), null)); } return $_out; })()));
    return pk_PlainTextResponse($content, ...['headers' => mapping([['Content-Disposition', 'attachment; filename="pathkeeper-manual.md"']])]);
}

function help__manual_print($request) {
    return help__public_help($request, ...['title' => 'Pathkeeper manual', 'manual' => (function() { $_out = new Bag([], 'list'); foreach (seq(help__articles()) as $article) { $_out[] = new Bag([$article, at(help__markdown(at($article, 'text')), 0)], 'list'); } return $_out; })()]);
}

function help__help_article($slug, $request) {
    $article = pk_next((function() use (&$slug) { $_out = new Bag([], 'list'); foreach (seq(help__articles()) as $article) { if (!truth(op('Eq', at($article, 'slug'), $slug))) continue; $_out[] = $article; } return $_out; })(), null);
    if (truth(!truth($article))) {
        throw pk_HTTPException(404, 'Help article not found.');
    }
    [$body, $toc] = help__markdown(at($article, 'text'));
    return help__public_help($request, ...['title' => at($article, 'title'), 'guide' => $article, 'body' => $body, 'toc' => $toc]);
}
