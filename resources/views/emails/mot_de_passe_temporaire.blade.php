<h1>Bonjour Mr {{ $user->prenom }},{{ $user->nom}} </h1>
<p>Votre compte Enterprise File Explorer a été créé avec succès.</p>
<p>Voici votre mot de passe temporaire : <strong>{{ $temporaryPassword }}</strong></p>
<p>Ce mot de passe expire le {{$user->temporary_password_expires_at}}</p>
<p>Vous devrez le changer lors de votre première connexion.</p>
<p>Merci.</p>
