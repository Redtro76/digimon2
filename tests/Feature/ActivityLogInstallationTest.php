<?php

test('activity log records an activity', function () {
    activity()->log('Activity log installed');

    $this->assertDatabaseHas('activity_log', [
        'description' => 'Activity log installed',
        'event' => null,
    ]);
});
