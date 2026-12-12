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

    /*
    | A spoken answer lasts up to 90 seconds, which is far below this size.
    */
    'max_recording_kb' => 2048,

    /*
    | Limits per learner, so that nobody uses up the free AI quota everyone shares.
    */
    'ai_actions_per_minute' => 15,
    'ai_actions_per_day' => 150,
    'uploads_per_day' => 10,

    /*
    | Guests who stay away this long are deleted, with everything they added.
    */
    'guest_retention_days' => 7,

];
