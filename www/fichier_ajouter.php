<?php
require_once('../cgi-bin/config/config_general.php');
require_once('../cgi-bin/config/fonctions_general.php');
require_once('../metier/fichiers.php');

/* TEST CONNEXION IDENTIFIANT */
if (!gestionIdentification($connexion))
{
	header("Location:index.php");
	exit();
}

if (!empty($_FILES['inputfile']) AND $_SESSION["droit"]==1 AND isset($_FILES["inputfile"]["name"][0]))
{
	$nom_origine = $_FILES["inputfile"]["name"][0];
	$erreur = FichierVerifierTeleversement($nom_origine, $_FILES["inputfile"]["tmp_name"][0], $_FILES["inputfile"]["size"][0], $_FILES["inputfile"]["error"][0]);
	if ($erreur !== null)
	{
		echo json_encode(['error'=>$erreur]);
		exit();
	}

	/* Nom enregistré : assaini, extension en minuscules, jamais écrasé */
	$extension_fichier = strtolower(pathinfo($nom_origine, PATHINFO_EXTENSION));
	$nom_fichier = FichierNomLibre('fichiers', FichierNomSur(pathinfo($nom_origine, PATHINFO_FILENAME)), $extension_fichier);
	$target = "fichiers/".$nom_fichier.".".$extension_fichier;

	if (!move_uploaded_file($_FILES['inputfile']['tmp_name'][0], $target))
	{
		echo json_encode(['error'=>"Le fichier n'a pas pu être enregistré."]);
		exit();
	}

	$poids_fichier = $_FILES["inputfile"]["size"][0];
	$id_menu_fichier = intval($_POST["id_menu"] ?? 0);
	$id_parent_fichier = intval($_POST["id_parent"] ?? 0);

	$type_mime_fichier = mime_content_type($target);
	$largeur_fichier = 0;
	$hauteur_fichier = 0;
	if(substr($type_mime_fichier, 0,5)=="image")
	{
		$exif_image_temp = @getimagesize($target);
		if ($exif_image_temp) { $largeur_fichier = $exif_image_temp[0]; $hauteur_fichier = $exif_image_temp[1]; }
	}

	/* Insertion du fichier dans la BDD */
	$sql=$connexion->prepare("INSERT INTO fichiers (id_menu, id_parent, nom_fichier, poids, largeur, hauteur, extension, type_mime, date_creation, id_membre_auteur) VALUES (:id_menu, :id_parent, :nom_fichier, :poids, :largeur, :hauteur, :extension, :type_mime, :date_creation, :id_membre_auteur)");

	$sql_exec=$sql->execute([":id_menu"=>$id_menu_fichier, ":id_parent"=>$id_parent_fichier, ":nom_fichier"=>$nom_fichier, ":poids"=>$poids_fichier, ":largeur"=>$largeur_fichier, ":hauteur"=>$hauteur_fichier, ":extension"=>$extension_fichier, ":type_mime"=>$type_mime_fichier, ":date_creation"=>date("Y-m-d"), ":id_membre_auteur"=>$_SESSION["id_utilisateur"]]);

	if(!$sql_exec)
	{
		@unlink($target);
		echo json_encode(['error'=>"Pb d'accès à la table fichiers."]);
		exit();
	}
	echo json_encode(['uploaded' => "[".$target."]"]);
}
else
{
	echo json_encode(['error'=>'Aucun fichier à importer.']);
}
