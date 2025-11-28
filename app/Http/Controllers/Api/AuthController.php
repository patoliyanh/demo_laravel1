<?php

namespace App\Http\Controllers\Api;


use App\Models\User;
use Illuminate\Http\Request;
use App\Jobs\SendWelcomeEmail;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {

        $validated = $request->validate([
            'fname' => 'required|string|max:255',
            'lname' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'phone' => 'required|numeric|digits:10',
            'dob' => 'required|date',
            'gender' => 'required|in:male,female',
            'image' => 'required|mimes:png,jpg,jpeg|image|max:2048',
        ]);


        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('uploads', 'public');
        }

        $validated['password'] = bcrypt($validated['password']);

        $user = User::create($validated);

        try {
            SendWelcomeEmail::dispatch($user);
        } catch (\Exception $e) {
        }
        return response()->json([
            'message' => 'User registered successfully',
            'user' => $user,
        ], 201);
    }
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);
        $user = User::where('email', $validated['email'])->first();
        if (!$user || !Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credential are incorrect'],
            ]);
        }


        $token = $user->createToken('api_token')->plainTextToken;
        return response()->json([
            'message' => 'Login successfully',
            'token' => $token,
            'user' => $user,
        ]);
    }
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out successfully']);
    }
    public function index()
    {
        return response()->json(User::all());
    }
    public function edit(User $user){

        return response()->json($user);

    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'fname'   => 'required|string',
            'lname'   => 'required|string',
            'email'   => 'required|email|unique:users,email,' . $user->id,
            'phone'   => 'required|string',
            'dob'     => 'required|date',
            'gender'  => 'required|in:female,male',
            'image'   => 'nullable|image|max:2048',
            'password'=> 'nullable|string|min:6',
        ]);

        if ($request->hasFile('image')) {
            if ($user->image) {
                Storage::disk('public')->delete($user->image);
            }

            $validated['image'] = $request->file('image')->store('uploads', 'public');
        }
        if (!empty($validated['password'])) {
            $validated['password'] = bcrypt($validated['password']);
        } else {
            unset($validated['password']);
        }
        $user->update($validated);

        return response()->json(['success' => true]);
    }

    public function destroy(User $user)
    {
        if ($user->image) Storage::disk('public')->delete($user->image);
        $user->delete();
        return response()->json(['message' => 'User deleted']);
    }
}
