<?php

return [

    'back_home' => 'Go to the home page',
    'reload' => 'Go back and try again',

    '403' => ['title' => 'You do not have access', 'text' => 'Your role does not allow this page or action. Ask your company administrator if you need it.'],
    '404' => ['title' => 'Page not found', 'text' => 'This page does not exist, or you have no access to the company it belongs to.'],
    '409' => ['title' => 'The active company has changed', 'text' => 'This page was opened for another company. Nothing has been changed.'],
    '419' => ['title' => 'This page has expired', 'text' => 'The page was open for too long, so the form was not saved. Go back, reload it and submit it again.'],
    '429' => ['title' => 'Too many attempts', 'text' => 'Wait one minute and try again.'],
    '500' => ['title' => 'Something went wrong', 'text' => 'The error has been recorded. Try again in a moment.'],
    '503' => ['title' => 'Maintenance in progress', 'text' => 'The system will be available again soon.'],

];
