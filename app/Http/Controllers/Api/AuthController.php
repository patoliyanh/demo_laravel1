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
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'fname' => 'required|string|max:255',
            'lname' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'phone' => 'nullable|string',
            'dob' => 'nullable|date',
            'gender'=>'nullable|in:male,female',
            'image' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('uploads', 'public');
        }

        $validated['password'] = bcrypt($validated['password']);

        $user = User::create($validated);
        // $user->image=$user->image?asset('storage/uploads'.$user->image):null;

        try { SendWelcomeEmail::dispatch($user); } catch (\Exception $e){}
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
    public function index(){
        return response()->json(User::all());
    }
    public function update(Request $request,$user)
    {

        $data = $request->all();
        \Log::info($data);
        \Log::info($user);


        $validated = $request->validate([
            'fname' => 'required',
        ]);

        // if(!$validated){
        //     return response()->json(['success' => false]);

        // }

        // try {
        //     \Log::info($validated);

        // } catch (\Exception $e) {
        //     \Log::info('1111111111');
        //     \Log::info( $e->getMessage());
        // }

        return response()->json(['success' => true]);

        // if($request->hasFile('image')){
        //     if($user->image) Storage::disk('public')->delete($user->image);
        //     $validated['image'] = $request->file('image')->store('uploads','public');
        // }

        // if(isset($validated['password'])) $validated['password'] = bcrypt($validated['password']);
        // else unset($validated['password']);

        //  \Log::info($validated);
        // $user->update($request->all());


    }

    public function destroy(User $user){
        if($user->image) Storage::disk('public')->delete($user->image);
        $user->delete();
        return response()->json(['message'=>'User deleted']);
    }
}
