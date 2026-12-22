<?php
//
// Logique métier : pièces jointes (table fichiers, dossier www/fichiers/).
//

// Extensions acceptées (liste blanche) et taille maximale d'un fichier.
const FICHIERS_EXTENSIONS_AUTORISEES = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'odt', 'ods', 'doc', 'docx', 'xls', 'xlsx'];
const FICHIERS_TAILLE_MAX = 10485760; // 10 Mo

/**
 * Nom de fichier sûr : sans chemin, sans accents ni caractères spéciaux (lettres, chiffres,
 * espace, tiret, souligné, parenthèses), jamais vide.
 */
function FichierNomSur($nom)
{
	$nom = basename(str_replace('\\', '/', (string)$nom));
	$nom = strtr($nom, ['à'=>'a','â'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i','ô'=>'o','ö'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','À'=>'A','É'=>'E','È'=>'E']);
	$nom = preg_replace('/[^A-Za-z0-9 _()\-]/', '', $nom);
	$nom = trim($nom);
	return $nom === '' ? 'fichier' : $nom;
}

/**
 * Contrôle un fichier téléversé (élément de $_FILES, index déjà choisi).
 *
 * @return string|null message d'erreur, ou null si le fichier est acceptable.
 */
function FichierVerifierTeleversement($nomOrigine, $tmp, $taille, $codeErreur)
{
	if ($codeErreur !== UPLOAD_ERR_OK) {
		return "Le fichier n'a pas pu être reçu (code ".$codeErreur.").";
	}
	if (!is_uploaded_file($tmp)) {
		return "Fichier invalide.";
	}
	if ($taille > FICHIERS_TAILLE_MAX) {
		return "Le fichier dépasse ".(FICHIERS_TAILLE_MAX / 1048576)." Mo.";
	}
	$extension = strtolower(pathinfo((string)$nomOrigine, PATHINFO_EXTENSION));
	if (!in_array($extension, FICHIERS_EXTENSIONS_AUTORISEES, true)) {
		return "Type de fichier non autorisé (".implode(', ', FICHIERS_EXTENSIONS_AUTORISEES).").";
	}
	// Une image doit réellement en être une (pas de script déguisé)
	if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) && @getimagesize($tmp) === false) {
		return "Le fichier n'est pas une image valide.";
	}
	return null;
}

/**
 * Nom de base libre dans le dossier : « nom », sinon « nom (2) », « nom (3) »…
 */
function FichierNomLibre($dossier, $base, $extension)
{
	$candidat = $base;
	$i = 2;
	while (file_exists($dossier.'/'.$candidat.'.'.$extension)) {
		$candidat = $base.' ('.$i.')';
		$i++;
	}
	return $candidat;
}
