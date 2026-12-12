<?php

return [

    /*
    | Limits on study material. They keep one upload within the free AI quota
    | and within the memory of a free hosting instance.
    */
    'max_upload_kb' => 20480,
    'max_pages' => 60,
    'min_characters' => 200,
    'max_characters' => 200_000,

];
