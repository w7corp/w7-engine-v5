<?php

test('the API health endpoint reports that the application is up', function () {
    $this->getJson('/up')->assertOk()->assertJsonPath('status', 'up');
});
