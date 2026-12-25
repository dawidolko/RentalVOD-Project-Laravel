<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendFriendRequest;
use App\Models\Friendship;
use App\Models\User;
use App\Enums\FriendshipStatus;
use Illuminate\Support\Facades\Auth;

class FriendshipController extends Controller
{
    /** Addresses the sender typed during this visit, for the profile. */
    public const SENT = 'sent_invitations';

    /**
     * The answer and the list of sent invitations are the same whether the
     * address belongs to a customer, an administrator, a friend or nobody, so
     * the form cannot be used to check who has an account.
     */
    public function sendRequest(SendFriendRequest $request)
    {
        $email = $request->validated('email');
        $friend = User::where('email', $email)->where('role_id', '!=', 1)->whereKeyNot(Auth::id())->first();

        if ($friend && ! $this->areLinked(Auth::id(), $friend->id)) {
            Friendship::create([
                'user_id' => Auth::id(),
                'friend_id' => $friend->id,
                'status' => FriendshipStatus::Pending
            ]);
        }

        $request->session()->put(self::SENT, collect($request->session()->get(self::SENT, []))
            ->push($email)->unique(fn ($sent) => mb_strtolower($sent))->take(-20)->values()->all());

        return back()->with('success', __('invitation_sent'));
    }

    private function areLinked(int $one, int $other): bool
    {
        return Friendship::whereIn('status', [FriendshipStatus::Pending, FriendshipStatus::Accepted])
            ->where(fn ($query) => $query
                ->where(fn ($pair) => $pair->where('user_id', $one)->where('friend_id', $other))
                ->orWhere(fn ($pair) => $pair->where('user_id', $other)->where('friend_id', $one)))
            ->exists();
    }

    public function acceptRequest($friendshipId)
    {
        $friendship = $this->invitation($friendshipId);
        $friendship->status = FriendshipStatus::Accepted;
        $friendship->save();

        Friendship::updateOrCreate(
            ['user_id' => $friendship->friend_id, 'friend_id' => $friendship->user_id],
            ['status' => FriendshipStatus::Accepted]
        );

        return back()->with('success', 'Zaakceptowano zaproszenie do znajomych.');
    }

    public function declineRequest($friendshipId)
    {
        $this->invitation($friendshipId)->delete();

        return back()->with('success', 'Odrzucono zaproszenie do znajomych.');
    }

    /** An open invitation sent to the signed-in person; anybody else's does not exist for them. */
    private function invitation($id): Friendship
    {
        return Friendship::where('friend_id', Auth::id())->where('status', FriendshipStatus::Pending)->findOrFail($id);
    }

    public function removeFriend($friendId)
    {
        $user = Auth::id();

        Friendship::where('user_id', $user)->where('friend_id', $friendId)->delete();
        Friendship::where('user_id', $friendId)->where('friend_id', $user)->delete();

        return back()->with('success', 'Usunięto znajomego.');
    }
}
