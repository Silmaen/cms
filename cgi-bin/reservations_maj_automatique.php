<?php

// Identifiants BDD résolus par le mécanisme unifié (variables d'environnement
// CDF_DB_* en local, sinon config_secrets.php sur OVH).
require_once(__DIR__ . '/config/identifiants_bdd.php'); // définit serveur/bdd/utilisateur/mdp
// Après les identifiants : config_secrets.php peut déclarer CDF_ENV_SERVEUR (liens du mail).
require_once(__DIR__ . '/config/environnement.php');

$connexion="mysql:dbname=".bdd.";host=".serveur.";charset=utf8"; // charset : équivaut à SET NAMES utf8
try{
	// ERRMODE_SILENT : comportement de PHP 7 (PHP 8 lève des exceptions par défaut). Le code
	// teste le retour de execute()/query() et affiche son propre message d'erreur.
	$connexion=new PDO($connexion,utilisateur,mdp, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT));
}
catch(PDOException $e){
	printf("Échec de la connexion : %s\n", $e->getMessage());
	exit();
}

// Mise à niveau du schéma à chaud (base restaurée depuis une sauvegarde antérieure).
require_once(__DIR__ . '/../metier/schema.php');
require_once(__DIR__ . '/config/fonctions_general.php'); // GestionEnvoiMail()
SchemaMettreAJour($connexion);

$resultat_cron ="fichier appelé <br/>";

// CHANGEMENT DE L'ETAT DES RESERVATIONS DONT LA DATE DE RETOUR > AUJOURD'HUI
$sql=$connexion->prepare("SELECT id_reservation FROM reservations WHERE date_retour<='".date("Y-m-d")."' AND id_etat=1");
$sql_exec=$sql->execute();
if(!$sql_exec) echo "SELECT - DONNEES : Pb d'accès à la table reservations";
else
{

	foreach ($sql->fetchAll() as $row)
	{
		$sql_update=$connexion->prepare("UPDATE reservations SET id_etat=2 WHERE (id_reservation=:id_reservation AND id_etat=1)");
		$sql_exec=$sql_update->execute([":id_reservation"=>$row["id_reservation"]]);
		if(!$sql_exec)
		{
			$resultat_cron = "cron erreur BDD";
		}
		else
		{
			$sql_insert=$connexion->prepare("INSERT INTO log_cron (date, id_reservation) VALUES (:date, :id_reservation)");
			$sql_exec=$sql_insert->execute([":date"=>date("Y-m-d"), ":id_reservation"=>$row["id_reservation"]]);
			if(!$sql_exec) echo "Ajouter-Valider : Pb d'accès à la table log_cron";
			else
			{
				$resultat_cron .= "cron réussi : MAJ => ID_reservation = ".$row["id_reservation"]."<br />";
			}
		}
	}

	$mail_subject = "Cron du ".date("d-m-Y");
	$mail_to = "no-reply@cdf-genay.com";
	$mail_message =  $resultat_cron;
	$mail_message .= "<br /><br />";
	$mail_message .= "<br /><br />";
	$mail_message .= "<br />Télécharger le PDF avec les réservations au départ le ".date("d-m-Y")." en cliquant sur le lien suivant :<br />";
	$mail_message .= cdfUrlSite(CDF_ENV)."/impressions_automatique_reservations_jour.php?action=imprimer&date_depart_reservation=".date("Y-m-d")."&jeton=".GestionJetonLienPdf("impressions_automatique_reservations_jour.php", date("Y-m-d"));
	$mail_message .= "<br /><br />";
	$mail_message .= "<br />Télécharger le PDF avec les retours du ".date("d-m-Y")." en cliquant sur le lien suivant :<br />";
	$mail_message .= cdfUrlSite(CDF_ENV)."/impressions_reservations_retour.php?date_retour_reservation=".date("Y-m-d")."&jeton=".GestionJetonLienPdf("impressions_reservations_retour.php", date("Y-m-d"));

	// Pas de copie cachée : le destinataire est déjà no-reply.
	if(!GestionEnvoiMail($mail_to, $mail_subject, $mail_message, false)) echo "Envoi de l'e-mail du cron refusé par mail()\n";
}

?>
