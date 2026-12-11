<?php

namespace App\Http\Controllers;

use App\Events\FriendshipAdded;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FriendshipController extends Controller
{
    public function store(Request $request, User $user): RedirectResponse
    {
        $currentUser = $request->user();
        abort_if($currentUser->is($user), 422, 'Нельзя добавить себя в друзья.');

        DB::transaction(function () use ($currentUser, $user): void {
            DB::table('friendships')->insertOrIgnore([
                'user_id' => $currentUser->id,
                'friend_id' => $user->id,
            ]);

            event(new FriendshipAdded($currentUser->id, $user->id));
        }, attempts: 3);

        return redirect()->route('users.index')->with('status', 'Пользователь добавлен в друзья.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $currentUser = $request->user();
        abort_if($currentUser->is($user), 422, 'Укажите другого пользователя.');

        DB::table('friendships')
            ->where(['user_id' => $currentUser->id, 'friend_id' => $user->id])
            ->orWhere(['user_id' => $user->id, 'friend_id' => $currentUser->id])
            ->delete();

        return redirect()->route('users.index')->with('status', 'Дружба удалена.');
    }
}
