<?php

declare(strict_types=1);

namespace Modules\Web\Users\Controllers;

use Domain\Users\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Gate;
use Modules\Api\Users\Requests\UserBulkDeleteRequest;

class UserBulkDeleteController implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            new Middleware('verified'),
        ];
    }

    public function __invoke(UserBulkDeleteRequest $request, #[CurrentUser] User $currentUser): RedirectResponse
    {
        $users = User::query()
            ->whereUlid($request->userIds())
            ->get();

        $users->each(fn (User $user) => Gate::authorize('delete', $user));

        abort_if($users->contains($currentUser), 403, __('You cannot delete your own account.'));

        // Delete the users
        $users->each(fn (User $user) => $user->deleteOrFail());

        // Notify the user
        toast(
            title: trans_choice(':count user|:count users', $users->count()),
            description: __('The users have been deleted.'),
            type: 'warning',
        );

        return back();
    }
}
