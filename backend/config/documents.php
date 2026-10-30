<?php

/*
|--------------------------------------------------------------------------
| Email and PDF documents
|--------------------------------------------------------------------------
| 'style' picks the look of branded emails and PDF documents: 'modern' (white, one column, hairlines) or
| 'classic' (teal header band, boxed totals). The admin preview pages can show either regardless of this value.
*/
return [
    'style' => env('DOCUMENTS_STYLE', 'modern'),
];
