<?php

declare(strict_types=1);

namespace Modules\Web\Transcodes\Controllers;

use Domain\Transcodes\Models\Transcode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Gate;
use Modules\Api\Transcodes\Requests\TranscodeBulkDeleteRequest;

class TranscodeBulkDeleteController implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            new Middleware('verified'),
        ];
    }

    public function __invoke(TranscodeBulkDeleteRequest $request): RedirectResponse
    {
        $transcodes = Transcode::query()
            ->whereUlid($request->transcodeIds())
            ->get();

        $transcodes->each(fn (Transcode $transcode) => Gate::authorize('delete', $transcode));

        // Delete the transcodes
        $transcodes->each(fn (Transcode $transcode) => $transcode->deleteOrFail());

        // Notify the user
        toast(
            title: trans_choice(':count transcode|:count transcodes', $transcodes->count()),
            description: __('The transcodes have been deleted.'),
            type: 'warning',
        );

        return back();
    }
}
