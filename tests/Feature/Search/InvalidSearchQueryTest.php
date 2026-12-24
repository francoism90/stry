<?php

declare(strict_types=1);

use Domain\Users\Models\User;
use Foxws\ScoutBuilder\Exceptions\UnsupportedEngineFeature;
use Illuminate\Support\Facades\Route;
use Modules\Web\Home\Controllers\HomeController;

it('answers an invalid search query with a bad request', function (array $query) {
    $this->actingAs(User::factory()->create())
        ->get(action(HomeController::class, $query))
        ->assertBadRequest();
})->with([
    'unknown filter' => [['filter' => ['unknown' => '1']]],
    'several values for one filter' => [['filter' => ['captioned' => 'a,b']]],
    'unknown sort' => [['sort' => 'unknown']],
]);

it('keeps an unsupported search engine a server error', function () {
    Route::get('/unsupported-engine', fn () => throw UnsupportedEngineFeature::featureNotSupported('field_sort', 'other', ['typesense']));

    $this->get('/unsupported-engine')->assertInternalServerError();
});
