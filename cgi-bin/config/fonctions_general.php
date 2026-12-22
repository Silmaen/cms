<?php

function GestionHashage($mdp)
{
	$prefixe = 'azd12s5qsd558qs41qs4qsd62s8';
	$suffixe = '2s4hx5d8z4123cbdr31sdfqsd54';
	$mdp_hash = $prefixe.hash('sha256',$mdp).$suffixe;
	return $mdp_hash;
}

function GestionMenu($connexion)
{
	$liste_items_menu = array();
	$sql_menu="SELECT * FROM admin_menu ORDER BY ordre ASC";
	if(!$connexion->query($sql_menu)) echo "Pb d'accès à la table admin_menu";
	else
	{
		foreach ($connexion->query($sql_menu) as $row)
		{
			$row["id_admin_menu"]=$row["id_admin_menu"];
			$row["titre_fr"]=$row["titre_fr"];
			$row["url"]=$row["url"];
			$row["niveau"]=$row["niveau"];
			$row["id_parent"]=$row["id_parent"];
			$row["ordre"]=$row["ordre"];

			array_push($liste_items_menu,$row);
		}
	}
	return $liste_items_menu;
}

function GestionMenusDroits($connexion)
{
	$sql="SELECT id_utilisateur_groupe, id_admin_menu, droit FROM admin_menus_groupes WHERE (id_utilisateur_groupe='".$_SESSION["id_utilisateur_groupe"]."' AND id_admin_menu='".$_SESSION["id_admin_menu_selectionne"]."')";
	if(!$connexion->query($sql)) echo "Droits menus : Pb d'accès à la table admin_menus_groupes";
	else
	{
		foreach ($connexion->query($sql) as $row)
		{
			$_SESSION["droit"] = $row["droit"];
		}
	}
}

function GestionIdentification($connexion)
{
	if (!isset($_SESSION["id_utilisateur"]))
	{
		$sql=$connexion->prepare('SELECT t1.id_utilisateur_groupe, t1.id_utilisateur, t1.prenom_utilisateur, t1.nom_utilisateur, t1.items_par_page, t2.id_admin_menu, t2.droit FROM admin_utilisateurs AS t1 LEFT JOIN admin_menus_groupes AS t2 ON t2.id_utilisateur_groupe=t1.id_utilisateur_groupe WHERE (t1.email_utilisateur=:email_utilisateur AND t1.mdp_utilisateur=:mdp_utilisateur)');

		$sql_exec=$sql->execute([":email_utilisateur"=>$_POST["email"], ":mdp_utilisateur"=>GestionHashage($_POST["mdp"])]);
		if(!$sql_exec) echo "Pb d'accès à la table utilisateurs";
		$nombre_resultats = $sql->rowCount();

		if($nombre_resultats==0)
		{
			$_SESSION["id_utilisateur_groupe"] = '';
			$_SESSION["message_identification"]="Nous n'avons pas trouvé d'identifiant correspondant aux données saisies. Veuillez recommencer.";
			return false;
		}
		elseif($nombre_resultats >0)
		{
			while ($data=$sql->fetch())
			{
				$_SESSION["id_utilisateur_groupe"] = $data["id_utilisateur_groupe"];
				$_SESSION["id_utilisateur"] = $data["id_utilisateur"];
				$_SESSION["id_utilisateur_groupe"] = $data["id_utilisateur_groupe"];
				$_SESSION["id_membre_auteur"] = $data["id_utilisateur"];
				$_SESSION["nom_utilisateur"] = $data["nom_utilisateur"];
				$_SESSION["prenom_utilisateur"] = $data["prenom_utilisateur"];
				$_SESSION['items_par_page'] = $data["items_par_page"];
				$preferences = PreferencesLire($connexion, $data["id_utilisateur"]);
				$_SESSION['theme'] = $preferences['theme'];
				$_SESSION['interface'] = $preferences['interface'];
				return true;
			}
		}
	}
	else
	{
		return true;
	}
}

function GestionDate($date, $mode){

	if($date !='' AND $mode=='0'){
		$date = DateTime::createFromFormat('Y-m-d', $date);
		$resultat = $date->format('d-m-Y');
		return $resultat;
	}
	elseif($date !='' AND $mode=='1')
	{
		$date = DateTime::createFromFormat('d-m-Y', $date);
		$resultat = $date->format('Y-m-d');
		return $resultat;
	}
	else
	{
		return false;
	}
}

function GestionPagination($connexion, $id_table, $nom_table){

	$nombre_de_pages = 0;
	$nombre_resultats = 0;
	$sql_pagination="SELECT COUNT(".$id_table.") AS nombre_resultats FROM ".$nom_table;
	if(!$connexion->query($sql_pagination)) echo "Pagination - Pb d'accès à la table PAGINATION";
	else
	{
		$nombre_resultats = $connexion->query($sql_pagination)->fetchColumn();
		$_SESSION["nombre_de_pages"] = ceil($nombre_resultats / $_SESSION['items_par_page']);
	}
}

function GestionPaginationReservations($connexion, $id_table, $nom_table, $sql){

	$nombre_de_pages = 0;
	$nombre_resultats = 0;
	$sql_pagination=$sql;
	if(!$connexion->query($sql_pagination)) echo "Pagination - Pb d'accès à la table PAGINATION 2";
	else
	{
		$nombre_resultats = $connexion->query($sql_pagination)->fetchColumn();
		$_SESSION["nombre_de_pages"] = ceil($nombre_resultats / $_SESSION['items_par_page']);
	}
}

function GestionSuppression($connexion, $id_table, $nom_table, $id_item, $action, $nom_table_bis='')
{
	// Action inconnue : on n'écrit rien (sinon id_etat partait à NULL et la fiche
	// disparaissait de toutes les listes).
	$etats_par_action = array("activer"=>"1", "archiver"=>"2", "supprimer"=>"3", "supprimer-envoyer"=>"3");
	if(isset($id_item) AND isset($etats_par_action[$action]))
	{
		$id_etat = $etats_par_action[$action];

		$connexion->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_WARNING );

		$sql=$connexion->prepare("UPDATE ".$nom_table." SET id_etat=:id_etat, date_modification=:date_modification, id_membre_auteur=:id_membre_auteur WHERE (".$id_table."=:id_item)");
		$sql_exec=$sql->execute([":id_item"=>$id_item, ":id_etat"=>$id_etat, ":date_modification"=>date("Y-m-d"), ":id_membre_auteur"=>$_SESSION["id_membre_auteur"]]);
		if(!$sql_exec) echo "Supprimer-Archiver-Valider : Pb d'accès à la table item";
		else
		{
			if($action=="activer"){$_SESSION["message_formulaire"]="Activation enregistrée";	}
			if($action=="archiver"){$_SESSION["message_formulaire"]="Archivage enregistré";	}
			if($action=="supprimer" OR $action=="supprimer-envoyer"){$_SESSION["message_formulaire"]="Suppression enregistrée";	}
		}
	}
	else
	{
		$_SESSION["message_formulaire"]="Suppression annulée";
	}
}

function DupliquerSessionUtilisateur($connexion, $id_utilisateur_source, $id_utilisateur_nouveau)
{
	$sql_duplication = "INSERT INTO admin_utilisateurs_session (id_utilisateur, id_admin_menu, colonne, colonne_titre_fr, largeur, ordre, sens_tri, tri_utilisateur) SELECT ".$id_utilisateur_nouveau.", id_admin_menu, colonne, colonne_titre_fr, largeur, ordre, sens_tri, tri_utilisateur FROM admin_utilisateurs_session WHERE id_utilisateur = '".$id_utilisateur_source."'";

	if(!$connexion->query($sql_duplication))
	{
		echo "Duplication : Pb d'accès à la table admin_utilisateurs_session";
		return false;
	}
	else
	{
		return true;
	}
}

function GestionTri($connexion, $colonne, $sens_tri, $colonne_default, $items_par_page)
{
	if( ($colonne!='' AND $sens_tri!='') AND $items_par_page=='')
	{

		//ON REPASSE TOUS LES TRI_UTILISATEURS DE CE MENU A 0
		$sql_deselection=$connexion->prepare("UPDATE admin_utilisateurs_session SET tri_utilisateur=0 WHERE (id_utilisateur=:id_utilisateur AND id_admin_menu=:id_admin_menu)");

		$sql_exec=$sql_deselection->execute([":id_utilisateur"=>$_SESSION["id_utilisateur"], ":id_admin_menu"=>$_SESSION["id_admin_menu_selectionne"]]);
		if(!$sql_exec) {echo "Problème Gestion Tri Colonne désélection"; return false;}

		// ON MET A JOUR LA COLONNE ET LE SENS DE TRI
		$sql_selection=$connexion->prepare("UPDATE admin_utilisateurs_session SET sens_tri=:sens_tri, tri_utilisateur=1 WHERE (id_utilisateur=:id_utilisateur AND id_admin_menu=:id_admin_menu AND colonne=:colonne)");

		$sql_exec=$sql_selection->execute([":colonne"=>$colonne, ":sens_tri"=>$sens_tri, ":id_utilisateur"=>$_SESSION["id_utilisateur"], ":id_admin_menu"=>$_SESSION["id_admin_menu_selectionne"]]);
		if(!$sql_exec) {echo "Problème Gestion Tri Colonne sélection"; return false;}
	}
	else if ($colonne=='' AND $sens_tri=='' AND $items_par_page!='')
	{

		// ON MET A JOUR LES ITEMS PAR PAGE
		$sql=$connexion->prepare("UPDATE admin_utilisateurs_session SET items_par_page=:items_par_page WHERE (id_utilisateur=:id_utilisateur AND id_admin_menu=:id_admin_menu)");

		$sql_exec=$sql->execute([":items_par_page"=>$items_par_page, ":id_utilisateur"=>$_SESSION["id_utilisateur"], ":id_admin_menu"=>$_SESSION["id_admin_menu_selectionne"]]);

		if(!$sql_exec) {echo "Problème Gestion Tri Message"; return false;}
	}

	// ON CHERCHE LA COLONNE DE TRI CHOISIE PAR L'UTILISATEUR POUR CE MENU
	$sql_session=$connexion->prepare("SELECT colonne, sens_tri, items_par_page, tri_utilisateur FROM admin_utilisateurs_session WHERE (id_admin_menu=:id_admin_menu AND id_utilisateur=:id_utilisateur AND tri_utilisateur=1) ORDER BY ordre ASC LIMIT 1");
	if(!$sql_session->execute([":id_admin_menu"=>$_SESSION["id_admin_menu_selectionne"], ":id_utilisateur"=>$_SESSION["id_utilisateur"]])) {echo "Problème Gestion Tri Utilisateur"; return false;}

	$row = $sql_session->fetch(PDO::FETCH_ASSOC);
	if($row)
	{
		$_SESSION["colonne"] = $row["colonne"];
		$_SESSION["sens_tri"] = $row["sens_tri"];
		$_SESSION["tri_utilisateur"] = $row["tri_utilisateur"];
		$_SESSION["items_par_page"] = $row["items_par_page"];
	}
	else
	{
		// Aucun tri enregistré pour ce menu (utilisateur récent, tri remis à 0) : on prend la
		// colonne par défaut de l'écran, jamais celle du menu visité avant (qui n'existe pas ici).
		$_SESSION["colonne"] = $colonne_default;
		$_SESSION["sens_tri"] = "ASC";
		$_SESSION["tri_utilisateur"] = 0;
	}
}

function GestionUtilisateursEtats($id_utilisateur_groupe)
{
	if($id_utilisateur_groupe=='1'){$etat_utilisateur="99";} // Cet utilisateur a le droit de tout voir
	if($id_utilisateur_groupe=='2'){$etat_utilisateur="2";} // Cet utilisateur a le droit de voir les items ETAT=1 => Actif + Etat=2 => Archivé
	if($id_utilisateur_groupe=='3'){$etat_utilisateur="1";} // Cet utilisateur a le droit de voir les items ETAT=1 => Actif
	return $etat_utilisateur;
}

// En-têtes d'un e-mail HTML du site. Le nom d'expéditeur est encodé (RFC 2047) : un
// en-tête ne doit contenir que de l'ASCII. Pas de Subject ici : mail() l'ajoute.
function GestionEnTetesMail($copie_cachee=true)
{
	$header = "Content-Type: text/html; charset=utf-8\r\n";
	$header .= "From: ".mb_encode_mimeheader("Comité des Fêtes de Genay", "UTF-8", "B")." <no-reply@cdf-genay.com>\r\n";
	$header .= "MIME-Version: 1.0\r\n";
	$header .= "Content-Transfer-Encoding: 8bit\r\n";
	if($copie_cachee) $header .= "Bcc: no-reply@cdf-genay.com\r\n";
	$header .= "Date: ".date("r");
	return $header;
}

// Envoie un e-mail HTML ; renvoie false si mail() refuse l'envoi.
function GestionEnvoiMail($mail_to, $mail_subject, $mail_message, $copie_cachee=true)
{
	return mail($mail_to, mb_encode_mimeheader($mail_subject, "UTF-8", "B"), $mail_message, GestionEnTetesMail($copie_cachee));
}

// Page d'erreur ou d'information d'une impression, aux couleurs du site (en-tête, menu, thème
// clair/sombre, interface classique/moderne) : même gabarit que les autres écrans.
function GestionPagePdf($titre, $message, $detail = '', $code = 500, $aucune_donnee = false)
{
	global $smarty, $connexion;
	while (ob_get_level() > 0) ob_end_clean();
	http_response_code($code);
	error_log("PDF : ".$titre." - ".$message." ".strip_tags($detail));

	$_SESSION["id_admin_menu_selectionne"] = 0;
	$_SESSION['breadcrumb'] = "Impressions";
	$_SESSION['titre_page_fr'] = "Impressions";
	$smarty->assign('id_admin_menu_selectionne', 0);
	$smarty->assign('liste_items_menu', GestionMenu($connexion));
	$smarty->assign('message_formulaire', '');
	$smarty->assign('erreur_pdf_titre', $titre);
	$smarty->assign('erreur_pdf_message', $message);
	$smarty->assign('erreur_pdf_detail', trim(strip_tags($detail)));
	$smarty->assign('erreur_pdf_aucune_donnee', $aucune_donnee);
	$smarty->display('erreur_pdf.tpl');
	exit;
}

// Sortie d'un PDF avec diagnostic : un PDF vide ou corrompu vient presque toujours d'un texte
// (avertissement PHP, message d'erreur SQL) émis avant le document. On le génère en mémoire,
// on vérifie qu'il est valide, et sinon on affiche la cause au lieu d'envoyer un fichier vide.
function GestionSortiePdf($pdf, $nom_fichier)
{
	$parasite = '';
	while (ob_get_level() > 0) $parasite .= ob_get_clean();
	$erreur = '';
	$contenu = '';
	try
	{
		if ($pdf->getNumPages() < 1) $erreur = "Le document ne contient aucune page : aucune donnée à imprimer pour cette sélection.";
		else $contenu = $pdf->Output($nom_fichier, 'S');
	}
	catch (Throwable $e)
	{
		$erreur = "Erreur lors de la génération du PDF : ".$e->getMessage();
	}
	if ($erreur == '' AND strncmp($contenu, '%PDF', 4) !== 0) $erreur = "Le PDF généré est invalide ou vide.";
	if ($erreur == '' AND trim($parasite) != '') $erreur = "Du texte a été émis avant le PDF, ce qui le corrompt.";

	if ($erreur != '') GestionPagePdf("Impossible de générer le PDF", $erreur, $parasite);

	header('Content-Type: application/pdf');
	header('Content-Disposition: attachment; filename="'.str_replace('"', '', $nom_fichier).'"');
	header('Content-Length: '.strlen($contenu));
	header('Cache-Control: private, max-age=0, must-revalidate');
	echo $contenu;
	exit;
}

// État sans donnée : message clair au lieu d'un PDF sans page (TCPDF affiche sinon des avertissements).
function GestionPdfSansDonnees($message)
{
	GestionPagePdf("Aucune donnée à imprimer", $message, '', 404, true);
}

/**
 * Jeton signé d'un lien de PDF envoyé par e-mail (tâche planifiée) : valable pour un seul
 * écran et une seule date, calculé avec les identifiants BDD du serveur (jamais versionnés).
 */
function GestionJetonLienPdf($page, $date)
{
	$secret = (defined('serveur') ? serveur : '').'|'.(defined('bdd') ? bdd : '').'|'.(defined('mdp') ? mdp : '');
	return hash_hmac('sha256', $page.'|'.$date, $secret);
}

/**
 * Garde des écrans PDF : utilisateur connecté (sinon renvoi vers la connexion) et groupe
 * suffisant ($groupeMax : 1 = administrateurs, pour les éditions financières). Un lien signé
 * (`jeton`, voir GestionJetonLienPdf) remplace la connexion pour l'écran et la date visés.
 */
function GestionAccesPdf($connexion, $groupeMax = 3, $pageJeton = '', $dateJeton = '')
{
	if ($pageJeton !== '' AND $dateJeton !== '' AND isset($_GET["jeton"]) AND is_string($_GET["jeton"])
		AND hash_equals(GestionJetonLienPdf($pageJeton, $dateJeton), $_GET["jeton"]))
	{
		return true;
	}
	if (!isset($_SESSION["id_utilisateur"]))
	{
		header("Location:index.php");
		exit();
	}
	if (intval($_SESSION["id_utilisateur_groupe"] ?? 99) > $groupeMax)
	{
		GestionPagePdf("Accès refusé", "Vous n'avez pas les droits pour imprimer ce document.", "", 403);
		exit();
	}
	return true;
}
