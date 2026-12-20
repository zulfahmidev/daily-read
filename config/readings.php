<?php

return [

    /*
    | Readings whose date is more than this many days ago are deleted by
    | POST /api/readings/prune. Empty = pruning disabled.
    */

    'retention_days' => env('READING_RETENTION_DAYS'),

    /*
    | Keep old readings that at least one reader liked (they are the taste
    | signal the AI learns from).
    */

    'prune_keep_liked' => (bool) env('READING_PRUNE_KEEP_LIKED', true),

];
