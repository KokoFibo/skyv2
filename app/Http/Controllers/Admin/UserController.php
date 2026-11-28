<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\UserInviteMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class UserController extends Controller
{
    public function index()
    {
        return Inertia::render('Users/Index', [
            'users' => User::orderBy('name')->get()->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role,
                'is_active' => $u->is_active,
                'pending' => $u->email_verified_at === null,
                'created_at' => $u->created_at?->format('d M Y'),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(['super_admin', 'admin'])],
        ]);

        // Random password until the invited person sets their own
        $user = User::create($data + ['password' => Str::random(40), 'is_active' => true]);

        return $this->sendInvite($user, $request->user()->name, 'User created and invitation sent.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['super_admin', 'admin'])],
            'is_active' => ['boolean'],
        ]);

        if ($user->id === $request->user()->id && (($data['role'] !== 'super_admin') || ! ($data['is_active'] ?? true))) {
            return back()->with('error', 'You cannot demote or deactivate your own account.');
        }

        $user->update($data);

        return back()->with('success', 'User updated.');
    }

    public function invite(Request $request, User $user)
    {
        return $this->sendInvite($user, $request->user()->name, 'Invitation sent again.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return back()->with('success', 'User deleted.');
    }

    private function sendInvite(User $user, string $invitedBy, string $message)
    {
        try {
            $token = Password::broker()->createToken($user);
            Mail::to($user->email)->send(new UserInviteMail($user, $token, $invitedBy));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'The user was saved but the invitation email could not be sent: '.str($e->getMessage())->limit(140));
        }

        return back()->with('success', $message);
    }
}
