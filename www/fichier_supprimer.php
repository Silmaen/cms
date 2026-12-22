<?php
require_once('../cgi-bin/config/config_general.php');
require_once('../cgi-bin/config/fonctions_general.php');

/* TEST CONNEXION IDENTIFIANT */
if (!gestionIdentification($connexion))
{
	header("Location:index.php");
	exit();
}

if ($_SESSION["droit"]!=1)
{
	echo json_encode(['error'=>"Droits insuffisants."]);
	exit();
}

$sql=$connexion->prepare("SELECT id_fichier, nom_fichier, extension FROM fichiers WHERE id_fichier=:id_fichier");
if(!$sql->execute([":id_fichier"=>intval($_POST["key"] ?? 0)]))
{
	echo json_encode(['error'=>'Supprimer : Pb d\'accès à la table fichiers.']);
	exit();
}
$row = $sql->fetch(PDO::FETCH_ASSOC);
if(!$row)
{
	echo json_encode(['error'=>'Aucun fichier à supprimer.']);
	exit();
}

/* Le fichier doit se trouver dans le dossier fichiers/ : jamais de chemin issu de la base tel quel */
$dossier = realpath('fichiers');
$fichier = realpath('fichiers/'.basename($row["nom_fichier"].".".$row["extension"]));
if ($fichier !== false AND $dossier !== false AND dirname($fichier) === $dossier)
{
	@unlink($fichier);
}

/* La ligne est supprimée même si le fichier avait déjà disparu du disque */
$sql=$connexion->prepare("DELETE FROM fichiers WHERE id_fichier=:id_fichier");
if(!$sql->execute([":id_fichier"=>$row["id_fichier"]]))
{
	echo json_encode(['error'=>"Supprimer : Pb d'accès à la table fichiers."]);
	exit();
}
echo json_encode(['supprime' => 'supprime']);
