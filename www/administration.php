<?php
require_once('../cgi-bin/config/config_general.php');
require_once('../cgi-bin/config/fonctions_general.php');
require_once('../metier/commun.php');
require_once('../metier/clients.php');
require_once('../metier/administration.php');

// GESTION DE L'IDENTIFICATION
if (!gestionIdentification($connexion))
{
	header("Location:index.php");
	exit();
}

// RESERVE AUX ADMINISTRATEURS (groupe 1)
if ($_SESSION["id_utilisateur_groupe"] != 1)
{
	header("Location:accueil.php");
	exit();
}

// GESTION DU MENU
$_SESSION["id_admin_menu_selectionne"] = 6;
$smarty->assign('id_admin_menu_selectionne',$_SESSION["id_admin_menu_selectionne"]);
$smarty->assign('liste_items_menu',gestionMenu($connexion));

// GESTION DES DROITS UTILISATEURS SUR CE MENU
GestionMenusDroits($connexion);

$_SESSION['breadcrumb'] = "Administration";
$_SESSION['titre_page_fr'] = "Administration";

$message_formulaire = '';
$erreur = '';
$resultat = null;

// PARAMETRES DE LA PERIODE (par défaut : l'exercice fiscal en cours, jusqu'à aujourd'hui)
$aujourdhui_iso = date("Y-m-d");
$exercice_courant = AdministrationExercice($aujourdhui_iso);
$date_debut = $_POST["date_debut"] ?? ("01-10-".$exercice_courant);
$date_fin = $_POST["date_fin"] ?? date("d-m-Y");
$montant_cotisation = isset($_POST["montant_cotisation"]) ? str_replace(',', '.', trim($_POST["montant_cotisation"])) : '5';
$action = $_POST["action"] ?? '';

if ($action == 'analyser' OR $action == 'appliquer')
{
	$debut_iso = AdministrationDateIso($date_debut);
	$fin_iso = AdministrationDateIso($date_fin);
	if ($debut_iso === false OR $fin_iso === false) $erreur = "Dates invalides : utiliser le format jj-mm-aaaa.";
	elseif ($debut_iso > $fin_iso) $erreur = "La date de début est postérieure à la date de fin.";
	elseif (!is_numeric($montant_cotisation) OR $montant_cotisation < 0) $erreur = "Montant de cotisation invalide.";
	else
	{
		$montant_cotisation = floatval($montant_cotisation);
		// Année de cotisation : par défaut l'exercice fiscal contenant la date de fin ; modifiable.
		$annee_defaut = AdministrationExercice($fin_iso);
		$annee_cotisation = (isset($_POST["annee_cotisation"]) AND ctype_digit($_POST["annee_cotisation"]) AND $_POST["annee_cotisation"] !== '') ? intval($_POST["annee_cotisation"]) : $annee_defaut;
		if ($annee_cotisation < 2000 OR $annee_cotisation > 2100) $erreur = "Année de cotisation invalide.";
	}

	if ($erreur == '')
	{
		// APPLICATION : seuls les clients cochés ET présents dans l'analyse courante sont modifiés.
		if ($action == 'appliquer')
		{
			$ids_coches = array_map('intval', (array)($_POST["clients"] ?? array()));
			$liste = AdministrationDonsPeriode($connexion, $debut_iso, $fin_iso, $annee_cotisation, $montant_cotisation);
			if ($liste === false) $erreur = "Pb d'accès aux tables clients / reservations / clients_adhesions";
			else
			{
				$nb_ok = 0;
				$nb_echecs = 0;
				foreach ($liste as $client)
				{
					if ($client["statut"] == 'dispense' OR !in_array(intval($client["id_client"]), $ids_coches, true)) continue;
					if (AdministrationCotisationAppliquer($connexion, $client["id_client"], $annee_cotisation, $montant_cotisation, $_SESSION["id_membre_auteur"])) $nb_ok++;
					else $nb_echecs++;
				}
				$message_formulaire = $nb_ok." cotisation(s) fixée(s) à ".$montant_cotisation." € pour ".$annee_cotisation." - ".($annee_cotisation+1).($nb_echecs ? " ; ".$nb_echecs." échec(s)." : ".");
			}
		}
		if ($erreur == '')
		{
			$resultat = AdministrationDonsPeriode($connexion, $debut_iso, $fin_iso, $annee_cotisation, $montant_cotisation);
			if ($resultat === false) { $erreur = "Pb d'accès aux tables clients / reservations / clients_adhesions"; $resultat = null; }
			else
			{
				$nb_a_corriger = 0;
				$nb_a_jour = 0;
				$nb_dispenses = 0;
				$total_dons = 0;
				foreach ($resultat as $client) { $total_dons += $client["total_don"]; if ($client["statut"] == 'conforme') $nb_a_jour++; elseif ($client["statut"] == 'dispense') $nb_dispenses++; else $nb_a_corriger++; }
				$smarty->assign('nb_a_corriger',$nb_a_corriger);
				$smarty->assign('nb_a_jour',$nb_a_jour);
				$smarty->assign('nb_dispenses',$nb_dispenses);
				$smarty->assign('total_dons',$total_dons);
				$smarty->assign('annee_cotisation_analysee',$annee_cotisation);
			}
		}
	}
}

$smarty->assign('message_formulaire',$message_formulaire);
$smarty->assign('erreur',$erreur);
$smarty->assign('resultat',$resultat);
$smarty->assign('date_debut',$date_debut);
$smarty->assign('date_fin',$date_fin);
$smarty->assign('montant_cotisation',$montant_cotisation);
$smarty->assign('annee_cotisation',preg_match('/^\d{4}$/', $_POST["annee_cotisation"] ?? '') ? $_POST["annee_cotisation"] : '');
$smarty->display('administration.tpl');

?>
