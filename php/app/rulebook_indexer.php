<?php

function rulebook_indexer__enqueue($db, $book_id, $force_ocr = false) {
    $job = method($db, 'get', model('RulebookIndex'), $book_id, ...['with_for_update' => true]);
    if (truth(((truth($_v = $job)) ? op('In', attr($job, 'status'), new Bag(['queued', 'indexing'], 'set')) : $_v))) {
        if (truth(op('Eq', attr($job, 'status'), 'queued'))) {
            $job->force_ocr = ((truth($_v = attr($job, 'force_ocr'))) ? $_v : $force_ocr);
        }
        return false;
    }
    if (truth(($job === null))) {
        $job = recordOf('RulebookIndex', ...['book_id' => $book_id]);
        method($db, 'add', $job);
    } else {
        method($db, 'execute', method(pk_delete(model('RulebookPage')), 'where', op('Eq', attr(model('RulebookPage'), 'book_id'), $book_id), op('NotEq', attr(model('RulebookPage'), 'generation'), ((truth($_v = attr($job, 'active_generation'))) ? $_v : ''))));
    }
    $job->generation = attr(pk_uuid4(), 'hex');
    [$job->status, $job->force_ocr] = new Bag(['queued', $force_ocr], 'list');
    $job->completed_pages = $job->total_pages = $job->failed_pages = $job->attempts = 0;
    [$job->retry_at, $job->error] = new Bag([pk_utcnow(), ''], 'list');
    $job->lease_until = $job->lease_token = null;
    $job->fingerprint = null;
    $job->pipeline_version = setting('rulebook_indexer_PIPELINE_VERSION');
    return true;
}
