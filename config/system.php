<?php

return [

    'version' => is_file(base_path('VERSION'))
        ? trim(file_get_contents(base_path('VERSION')))
        : '0.0.0',

];
