<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Mail\PasswordTemporaryMail;
use Carbon\Carbon;

class UserController extends Controller
{
    /**
     * Handle the incoming request.
     */
    //Liste des utilisateurs
    public function listUsers()
    {
        $users = User::all();
        return response()->json($users, 200);
    }

    //Récupération d'un utilisateur par son ID
    public function getUser($id)
    {
        $user = User::findOrFail($id);
        return response()->json([
            'id' => $user->id,
            'nom' => $user->nom,
            'prenom' => $user->prenom,
            'email' => $user->email,
            'role' => $user->role,
        ], 200);
    }
    //Création d'un utilisateur avec mot de passe temporaire
    public function createUser(Request $request)
    {
        $user_infos = $request->validate([
            'nom' => 'required|string',
            'prenom' => 'required|string',
            'role' => 'required|in:Directeur,Responsable,Utilisateur',
            'email' => 'required|email',
        ]);
        $mot_de_passe_temporaire = Str::random(8);

        $user = User::create([
            'nom' => $user_infos['nom'],
            'prenom' => $user_infos['prenom'],
            'role' => $user_infos['role'],
            'email' => $user_infos['email'],
            'password' => Hash::make($mot_de_passe_temporaire),
            'must_change_password' => true,
            'temporary_password_expires_at' => Carbon::now()->addHours(1),
        ]);
        Mail::to($user->email)->send(new passwordTemporaryMail($user, $mot_de_passe_temporaire));
        return response()->json([
            'message' => 'Utilisateur créé avec succès.',
            'user' => $user,
            'Mot de passe temporaire' => $mot_de_passe_temporaire
        ], 201);
    }

    //Mofication d'un utilisateur
    public function updateUser(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $user_infos = $request->validate([
            'nom' => 'sometimes|required|string',
            'prenom' => 'sometimes|required|string',
            'role' => 'sometimes|required|in:Directeur,Responsable,Utilisateur',
            'email' => 'sometimes|required|email',
        ]);
        $user->update($user_infos);
        return response()->json([
            'message' => 'Utilisateur mis à jour avec succès.',
            'user' => $user,
        ], 200);    
    }

    //Activation ou désactivation d'un utilisateur
    public function toggleUserStatus($id)
    {
        $user = User::findOrFail($id);
        $user->is_active = !$user->is_active;
        $user->save();
        $status = $user->is_active ? 'activé' : 'désactivé';
        return response()->json([
            'message' => "Utilisateur $status avec succès.",
            'user' => $user,
        ], 200);    
    }


    //Supression d'un utilisateur
    public function deleteUser($id)
    {
        $user = User::findOrFail($id);
        $user->delete();
        return response()->json([
            'message' => 'Utilisateur supprimé avec succès.',
        ], 200);   
    }

    //Authentification d'un utilisateur
    public function authenticateUser(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);
        $user = User::where('email', $credentials['email'])->first();
        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return response()->json(['message' => 'Identifiants invalides.'], 401);
        }
        if($user->must_change_password) {
            return response()->json(['message' => 'Changement de mot de passe requis.'], 403);
        }
        
        $token = $user->createToken('auth_token')->plainTextToken;
        return response()->json([
            'message' => 'Authentification réussie.',
            'user' => $user,
            'access_token' => $token,
            'token_type' => 'Bearer',
        ], 200);
    }

    //Changement de mot de passe temporaire
    public function changeTemporaryPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'temporary_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ]);
        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response()->json(['message' => 'Utilisateur non trouvé.'], 404);
        }
        if (!Hash::check($request->temporary_password, $user->password)) {
            return response()->json(['message' => 'Le mot de passe temporaire est incorrect.'], 400);
        }
        if ($user->temporary_password_expires_at < now()) {
            return response()->json(['message' => 'Le mot de passe temporaire a expiré.'], 400);
        }
        $user->password = Hash::make($request->new_password);
        $user->must_change_password = false;
        $user->temporary_password_expires_at = null;
        $user->save();
        return response()->json([
            'message' => 'Mot de passe changé avec succès.',
        ], 200);
    }

    //Changement de mot de passe
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ]);
        $user = $request->user();
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['message' => 'Le mot de passe actuel est incorrect.'], 400);
        }
        $user->password = Hash::make($request->new_password);
        $user->must_change_password = false;
        $user->temporary_password_expires_at = null;
        $user->save();
        return response()->json([
            'message' => 'Mot de passe changé avec succès.',
        ], 200);    
    }

    //Changement de profil
    public function changeProfile(Request $request)
    {
        $user = $request->user();
        $profile_infos = $request->validate([
            'nom' => 'sometimes|required|string',
            'prenom' => 'sometimes|required|string',
        ]);
        $user->update($profile_infos);
        return response()->json([
            'message' => 'Profil mis à jour avec succès.',
            'user' => $user,
        ], 200);    
    }

    //Profil d'un utilisateur authentifié
    public function getProfileUser(Request $request)
    {
        return response()->json($request->user(), 200);
    }

    //Déconnexion d'un utilisateur
    public function logoutUser(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json([
            'message' => 'Déconnexion réussie.',
        ], 200);    
    }



}
