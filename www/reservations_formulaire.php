<?php
require_once('../cgi-bin/config/config_general.php');
require_once('../cgi-bin/config/fonctions_general.php');
require_once('../metier/commun.php');
require_once('../metier/articles.php');
require_once('../metier/reservations.php');
require_once('../metier/periodes.php');

/* TEST CONNEXION IDENTIFIANT */
if (!gestionIdentification($connexion))
{
	header("Location:index.php");
	exit();
}

/* GESTION DU MENU */
$smarty->assign('id_admin_menu_selectionne',$_SESSION["id_admin_menu_selectionne"]);
$smarty->assign('nom_table','reservations');
$smarty->assign('titre_menu','Gestion d\'un reservation');
$smarty->assign('liste_items_menu',gestionMenu($connexion));

/* GESTION DU FIL D'ARIANNE */
$smarty->assign('breadcrumb',"Retour à la liste");

///////////////////////////
// GESTION DU FORMULAIRE //
///////////////////////////
/* TRAITEMENT DES VARIABLES */
if(isset($_GET["action"]))
{
	$action_selectionne=$_GET["action"];
	if(isset($_GET["id_reservation"]))
	{
		$id_reservation_selectionne=$_GET["id_reservation"];
	}
	else
	{
		$id_reservation_selectionne=0;
	}
}
elseif(isset($_POST["action"]))
{
	$action_selectionne=$_POST["action"];
	$id_reservation_selectionne=$_POST["id_reservation"];
}

if(isset($_POST["envoyer"]))
{
	$envoyer=$_POST["envoyer"];
}
else
{
	$envoyer="NULL";
}

if(isset($_POST["date_retour"]))
{

	$date_explosee = explode("-", $_POST["date_retour"]);

	$jour = $date_explosee[0];
	$mois = $date_explosee[1];
	$annee = $date_explosee[2];

	// NOUS TESTONS SI LA RESERVATION EST RENDUE AVANT OU APRES LA BASCULE D'ANNEE FISCALE
	if($mois>9)
	{
		$_POST["annee_reservation"] = $annee;
	}
	else
	{
		$_POST["annee_reservation"] = ($annee-1);
	}

}

// CALCUL DE L'ANNEE COURANTE

$date_courante = explode("-", date("d-m-Y"));
$jour_temp = $date_courante[0];
$mois_temp = $date_courante[1];
$annee_temp = $date_courante[2];
if($mois_temp>9)
{
	$annee_courante = $annee_temp;
}
else
{
	$annee_courante = ($annee_temp-1);
}

// message_formulaire par défaut
$message_formulaire="";

// CALCUL DU NOMBRE DE LIGNES DE RESERVATIONS A ENREGISTRER
$nb_articles_actifs =0;
foreach( $_POST as $cle=>$value )
{
	if (substr($cle, 0, 12)=='qtereservee_')
	{
		$nb_articles_actifs ++;
	}
}

// RECUPERATION DE L'INVENTAIRE LE PLUS RECENT
$sql=$connexion->prepare("SELECT id_inventaire FROM inventaires WHERE id_statut_inventaire=2 AND id_etat=1 ORDER BY date_inventaire DESC LIMIT 1");
$sql_exec=$sql->execute();
if(!$sql_exec) echo "INVENTAIRE : Pb d'accès à la table INVENTAIRES";
else
{
	foreach ($sql->fetchAll() as $row)
	{
		$id_inventaire_selectionne = $row["id_inventaire"];

	}
}

// CONTROLE DES PERIODES ET DES CONFLITS DE STOCK AVANT TOUT ENREGISTREMENT
// (création, duplication, modification). En cas de problème, rien n'est enregistré : on
// réaffiche le formulaire (cas « ajouter », « copier », « modifier »…) avec les valeurs saisies.
$erreurs_reservation = array();
$conflits_reservation = array();
$reaffichage_post = false;
$actions_valider = array("ajouter-valider"=>"ajouter", "copier-valider"=>"copier", "modifier-valider"=>"modifier", "modifier-valider-rc"=>"modifier-rc");
if(isset($action_selectionne) AND isset($actions_valider[$action_selectionne]) AND $_SESSION["droit"]==1)
{
	$depart_iso = PeriodeDateIso($_POST["date_depart"] ?? "");
	$retour_iso = PeriodeDateIso($_POST["date_retour"] ?? "");

	$quantites_demandees = array();
	for ($i=0; $i<$nb_articles_actifs; $i++)
	{
		if(isset($_POST["id_article_".$i])) $quantites_demandees[(int)$_POST["id_article_".$i]] = (int)($_POST["qtereservee_".$i] ?? 0);
	}

	// Totaux et désignations du dernier inventaire
	$totaux_articles = array();
	$noms_articles = array();
	if(isset($id_inventaire_selectionne))
	{
		$sql=$connexion->prepare("SELECT t2.id_article, t2.quantite_totale, t3.designation FROM inventaires_articles AS t2 LEFT JOIN articles AS t3 ON t3.id_article=t2.id_article WHERE t2.id_inventaire=:id_inventaire");
		if($sql->execute([":id_inventaire"=>$id_inventaire_selectionne]))
		{
			foreach ($sql->fetchAll() as $row)
			{
				$totaux_articles[(int)$row["id_article"]] = (int)$row["quantite_totale"];
				$noms_articles[(int)$row["id_article"]] = $row["designation"];
			}
		}
	}

	// Dates enregistrées (modification) : des dates inchangées ne sont pas re-contrôlées
	$ancien = null;
	$id_exclue = 0;
	if($action_selectionne=="modifier-valider" OR $action_selectionne=="modifier-valider-rc")
	{
		$id_exclue = (int)$id_reservation_selectionne;
		$existante = ReservationLire($connexion, $id_exclue);
		if($existante) $ancien = array("date_depart"=>$existante["date_depart"], "date_retour"=>$existante["date_retour"]);

		// Les lignes non affichées (hors liste « classique ») sont conservées à l'enregistrement :
		// celles d'articles encore à l'inventaire restent soumises au contrôle de stock
		$conservees = ReservationArticlesHorsListe($connexion, $id_exclue, array_keys($quantites_demandees));
		if($conservees!==false)
		{
			foreach ($conservees as $ligne)
			{
				if(isset($totaux_articles[(int)$ligne["id_article"]])) $quantites_demandees[(int)$ligne["id_article"]] = (int)$ligne["quantite_reservee"];
			}
		}
	}

	// Une réservation archivée ou supprimée ne consomme pas de stock
	if(($_POST["id_etat"] ?? 1) == 1)
	{
		if($depart_iso===null OR $retour_iso===null) $erreurs_reservation[] = "Dates de départ et de retour invalides.";
		else
		{
			$verif = ReservationVerifier($connexion, $depart_iso, $retour_iso, $quantites_demandees, $totaux_articles, $noms_articles, $id_exclue, $ancien);
			$erreurs_reservation = $verif["erreurs"];
			$conflits_reservation = $verif["conflits"];
		}
	}

	if($erreurs_reservation)
	{
		$action_selectionne = $actions_valider[$action_selectionne];
		$reaffichage_post = true;
	}
}

// CAS AJOUTER
if(isset($action_selectionne) AND $action_selectionne=="ajouter")
{
	$smarty->assign('id_reservation','0');
	$smarty->assign('id_client','0');
	$smarty->assign('association','');
	$smarty->assign('nom_client','');
	$smarty->assign('prenom_client','');
	$smarty->assign('ville_client','');
	$smarty->assign('association_client','');
	$smarty->assign('adresse1_client','');
	$smarty->assign('adresse2_client','');
	$smarty->assign('adresse3_client','');
	$smarty->assign('libelle_statut_client','');
	$smarty->assign('telephone_client','');
	$smarty->assign('email_client','');

	// Calcul de la date de départ par defaut => 0 = dimanche
	$aujourdhui = new DateTime(date("Y-m-d"));
	$date_depart = new DateTime(date("Y-m-d"));
	$date_retour = new DateTime(date("Y-m-d"));

	if ($aujourdhui->format('w')==0){$date_depart->add(new DateInterval('P1D')); $date_retour->add(new DateInterval('P5D'));}
	if ($aujourdhui->format('w')==1){$date_depart->add(new DateInterval('P0D')); $date_retour->add(new DateInterval('P4D'));}
	if ($aujourdhui->format('w')==2){$date_depart->add(new DateInterval('P3D')); $date_retour->add(new DateInterval('P6D'));}
	if ($aujourdhui->format('w')==3){$date_depart->add(new DateInterval('P2D')); $date_retour->add(new DateInterval('P5D'));}
	if ($aujourdhui->format('w')==4){$date_depart->add(new DateInterval('P1D')); $date_retour->add(new DateInterval('P4D'));}
	if ($aujourdhui->format('w')==5){$date_depart->add(new DateInterval('P0D')); $date_retour->add(new DateInterval('P3D'));}
	if ($aujourdhui->format('w')==6){$date_depart->add(new DateInterval('P2D')); $date_retour->add(new DateInterval('P6D'));}

	$smarty->assign('date_depart',$date_depart->format('d-m-Y'));
	$smarty->assign('date_retour',$date_retour->format('d-m-Y'));

	$smarty->assign('commentaire','');
	$smarty->assign('don','0');
	$smarty->assign('date_don',date("d-m-Y"));
	$smarty->assign('id_etat','1');
	$smarty->assign('libelle_etat','Actif');
	$smarty->assign('id_statut_reservation','2');
	$smarty->assign('libelle_statut','Validé');
	$smarty->assign('date_creation',date("d-m-Y"));
	$smarty->assign('date_modification',date("d-m-Y"));
	$smarty->assign('id_membre_auteur',$_SESSION["id_utilisateur"]);
	$smarty->assign('modifie_par',$_SESSION["nom_utilisateur"]." ".$_SESSION["prenom_utilisateur"]);
	$smarty->assign('action','ajouter-valider');

	$message_formulaire="Formulaire d'ajout";
}
// CAS COPIER
elseif (isset($action_selectionne) AND $action_selectionne=="copier")
{
	$row = ReservationLire($connexion, $id_reservation_selectionne);
	if($row===false) echo "MODIFIER - DONNEES : Pb d'accès à la table reservations";
	elseif($row!==null)
	{
			$smarty->assign('id_reservation',$row["id_reservation"]);
			$smarty->assign('id_client',$row["id_client"]);
			$row["libelle"] = "";
			if($row["nom_client"]!=""){$row["libelle"] .= $row["nom_client"];}
			if($row["prenom_client"]!=""){$row["libelle"] .= " ".$row["prenom_client"];}
			if($row["association"]!=""){$row["libelle"] .= " - ".$row["association"];}
			if($row["ville_client"]!=""){$row["libelle"] .= " - ".$row["ville_client"];}

			$smarty->assign('libelle',$row["libelle"]);
			$smarty->assign('association',$row["association"]." - ");
			$smarty->assign('nom_client',$row["nom_client"]);
			$smarty->assign('prenom_client',$row["prenom_client"]);
			$smarty->assign('ville_client',$row["ville_client"]);
			$smarty->assign('association_client',$row["association"]);
			$smarty->assign('adresse1_client',$row["adresse1_client"]);
			$smarty->assign('adresse2_client',$row["adresse2_client"]);
			$smarty->assign('adresse3_client',$row["adresse3_client"]);
			$smarty->assign('libelle_statut_client',$row["libelle_statut_client"]);
			$smarty->assign('commentaire_client',$row["commentaire_client"]);
			$smarty->assign('telephone_client',$row["telephone_client"]);
			$smarty->assign('email_client',$row["email_client"]);

			// Calcul de la date de départ par defaut => 0 = dimanche
			$aujourdhui = new DateTime(date("Y-m-d"));
			$date_depart = new DateTime(date("Y-m-d"));
			$date_retour = new DateTime(date("Y-m-d"));

			if ($aujourdhui->format('w')==0){$date_depart->add(new DateInterval('P1D')); $date_retour->add(new DateInterval('P5D'));}
			if ($aujourdhui->format('w')==1){$date_depart->add(new DateInterval('P0D')); $date_retour->add(new DateInterval('P4D'));}
			if ($aujourdhui->format('w')==2){$date_depart->add(new DateInterval('P3D')); $date_retour->add(new DateInterval('P6D'));}
			if ($aujourdhui->format('w')==3){$date_depart->add(new DateInterval('P2D')); $date_retour->add(new DateInterval('P5D'));}
			if ($aujourdhui->format('w')==4){$date_depart->add(new DateInterval('P1D')); $date_retour->add(new DateInterval('P4D'));}
			if ($aujourdhui->format('w')==5){$date_depart->add(new DateInterval('P0D')); $date_retour->add(new DateInterval('P3D'));}
			if ($aujourdhui->format('w')==6){$date_depart->add(new DateInterval('P2D')); $date_retour->add(new DateInterval('P6D'));}

			$smarty->assign('date_depart',$date_depart->format('d-m-Y'));
			$smarty->assign('date_retour',$date_retour->format('d-m-Y'));
			$smarty->assign('date_retour_temp',$date_retour->format('Y-m-d'));
			$smarty->assign('aujourdhui_temp',date("Y-m-d"));
			$smarty->assign('commentaire',$row["commentaire"]);
			$smarty->assign('don','0');
			$smarty->assign('date_don',$date_retour->format('d-m-Y'));
			$smarty->assign('id_etat','1');
			$smarty->assign('libelle_etat','Actif');
			$smarty->assign('id_statut_reservation',$row["id_statut_reservation"]);
			$smarty->assign('libelle_statut',$row["libelle_statut"]);
			$smarty->assign('date_creation',date("d-m-Y"));
			$smarty->assign('date_modification',GestionDate($row["date_modification"],'0'));
			$smarty->assign('id_membre_auteur',$_SESSION["id_utilisateur"]);
			$smarty->assign('modifie_par',$_SESSION["nom_utilisateur"]." ".$_SESSION["prenom_utilisateur"]);
			$smarty->assign('action','copier-valider');
			$message_formulaire="Formulaire de dupplication";

			// RECHERCHE DE L'ADHESION DE CE CLIENT POUR L'ANNEE EN COURS
			$smarty->assign('adhesion_client',0);	// valeur par défaut
			$sql_adhesions=$connexion->prepare("SELECT t1.id_client, t1.id_adhesion, t1.annee, t1.montant FROM clients_adhesions AS t1 WHERE (t1.id_client=:id_client AND t1.annee=:annee) ORDER BY t1.annee DESC");
			$sql_exec=$sql_adhesions->execute([":id_client"=>$row["id_client"], ":annee"=>date("Y")]);
			if(!$sql_exec) echo "MODIFIER 2 - DONNEES : Pb d'accès à la table clients_adhesions";
			else
			{
				foreach ($sql_adhesions->fetchAll() as $row_adhesions)
				{
					$smarty->assign('adhesion_client',$row_adhesions["montant"]);
				}
			}

			// Quantités de la réservation d'origine, articles remplacés reportés sur leur remplaçant
			$quantites_copie = ReservationQuantitesPourCopie($connexion, $id_reservation_selectionne);
			if($quantites_copie===false) { echo "COPIER : Pb d'accès à la table reservations_articles"; $quantites_copie = array(); }

			// création de la liste des articles
			$liste_articles = array();
			$sql_articles=$connexion->prepare("SELECT t3.id_article, t3.designation, t2.quantite_totale, t3.id_etat as id_etat_article FROM inventaires AS t1 LEFT JOIN inventaires_articles AS t2 ON t2.id_inventaire=t1.id_inventaire LEFT JOIN articles AS t3 ON t3.id_article=t2.id_article WHERE t1.id_inventaire=:id_inventaire ORDER BY t3.designation ASC");
			$sql_exec=$sql_articles->execute([":id_inventaire"=>$id_inventaire_selectionne]);
			if(!$sql_exec) echo "LISTE : Pb d'accès à la table articles";
			else
			{

				foreach ($sql_articles->fetchAll() as $row_articles)
				{
					// Calcul du nombre d'articles disponibles
					$sql_stock=$connexion->prepare("SELECT SUM(t1.quantite_reservee) as total_reserve FROM reservations_articles AS t1 LEFT JOIN reservations AS t2 ON t2.id_reservation=t1.id_reservation WHERE (t2.id_etat=1 AND t1.id_article=:id_article AND date_depart<'".$date_retour->format('Y-m-d')."' AND t2.date_retour>'".$date_depart->format('Y-m-d')."')");

					$sql_exec=$sql_stock->execute([":id_article"=>$row_articles["id_article"]]);
					if(!$sql_exec) echo "STOCK 1: Pb d'accès à la table reservations_articles";
					else
					{
						foreach ($sql_stock->fetchAll() as $row_stock)
						{
							// Quantité reprise de la réservation d'origine (remplacements suivis)
							$row_articles["quantite_reservee"]=$quantites_copie[(int)$row_articles["id_article"]] ?? 0;
							unset($quantites_copie[(int)$row_articles["id_article"]]);

							if($row_articles["quantite_totale"]>0)
							{
								$row_articles["quantite_actuelle"]=($row_articles["quantite_totale"] - $row_stock["total_reserve"] + $row_articles["quantite_reservee"]);
							}
							else
							{
								$row_articles["quantite_actuelle"]=0;
							}

							$row_articles["quantite_apres"]=($row_articles["quantite_actuelle"] - $row_articles["quantite_reservee"]);
						}
					}

					// Valeur par defaut si un article n'a pas de fichier rattaché
					$row_articles["id_fichier"] = '';
					$row_articles["nom_fichier"] = '';
					$row_articles["extension"] = '';

					// Liste des fichiers joints
					$sql_fichiers=$connexion->prepare("SELECT id_fichier, nom_fichier, extension, poids, largeur FROM fichiers WHERE (id_menu=3 AND id_parent=:id_parent)");
					$sql_exec=$sql_fichiers->execute([":id_parent"=>$row_articles["id_article"]]);
					if(!$sql_exec) echo "VALIDER - FICHIERS: Pb d'accès à la table fichiers";

					else
					{
						foreach ($sql_fichiers->fetchAll() as $row_fichiers)
						{
							$row_articles["id_fichier"] = $row_fichiers["id_fichier"];
							$row_articles["nom_fichier"] = $row_fichiers["nom_fichier"];
							$row_articles["extension"] = $row_fichiers["extension"];
						}
					}
					array_push($liste_articles,$row_articles);

				}
			}
			$smarty->assign('liste_articles',$liste_articles);

			// Ce qui reste n'est pas dans l'inventaire actuel et n'a pas de remplaçant : on le signale
			$articles_non_repris = array();
			foreach ($quantites_copie as $id_article_perdu => $qte_perdue)
			{
				$article_perdu = ArticleLire($connexion, $id_article_perdu);
				$articles_non_repris[] = ($article_perdu ? $article_perdu["designation"] : "Article n°".$id_article_perdu)." (".$qte_perdue.")";
			}
			$smarty->assign('articles_non_repris',$articles_non_repris);
	}
}
// CAS MODIFIER

//toute modification faite sur cette partie doit être reportée sur CAS MODIFIER-RC et sur l'affichage final après validation
elseif (isset($action_selectionne) AND $action_selectionne=="modifier")
{
	$row = ReservationLire($connexion, $id_reservation_selectionne);
	if($row===false) echo "MODIFIER TT - DONNEES : Pb d'accès à la table reservations";
	elseif($row!==null)
	{
			$smarty->assign('id_reservation',$row["id_reservation"]);
			$smarty->assign('id_client',$row["id_client"]);

			$row["libelle"] = "";
			if($row["nom_client"]!=""){$row["libelle"] .= $row["nom_client"];}
			if($row["prenom_client"]!=""){$row["libelle"] .= " ".$row["prenom_client"];}
			if($row["association"]!=""){$row["libelle"] .= " - ".$row["association"];}
			if($row["ville_client"]!=""){$row["libelle"] .= " - ".$row["ville_client"];}
			$smarty->assign('libelle',$row["libelle"]);

			$row["libelle_association"] = "";
			if($row["association"]!=""){$row["libelle_association"] .= $row["association"]." - ";}
			if($row["nom_client"]!=""){$row["libelle_association"] .= $row["nom_client"];}
			if($row["prenom_client"]!=""){$row["libelle_association"] .= " ".$row["prenom_client"];}
			if($row["ville_client"]!=""){$row["libelle_association"] .= " - ".$row["ville_client"];}
			$smarty->assign('libelle_association',$row["libelle_association"]);

			$smarty->assign('association',$row["association"]." - ");
			$smarty->assign('nom_client',$row["nom_client"]);
			$smarty->assign('prenom_client',$row["prenom_client"]);
			$smarty->assign('cp_client',$row["cp_client"]);
			$smarty->assign('ville_client',$row["ville_client"]);
			$smarty->assign('association_client',$row["association"]);
			$smarty->assign('adresse1_client',$row["adresse1_client"]);
			$smarty->assign('adresse2_client',$row["adresse2_client"]);
			$smarty->assign('adresse3_client',$row["adresse3_client"]);
			$smarty->assign('libelle_statut_client',$row["libelle_statut_client"]);
			$smarty->assign('commentaire_client',$row["commentaire_client"]);
			$smarty->assign('telephone_client',$row["telephone_client"]);
			$smarty->assign('email_client',$row["email_client"]);
			$smarty->assign('date_depart',GestionDate($row["date_depart"],'0'));
			$smarty->assign('date_retour',GestionDate($row["date_retour"],'0'));
			$smarty->assign('date_retour_temp',$row["date_retour"]);
			$smarty->assign('aujourdhui_temp',date("Y-m-d"));
			$smarty->assign('commentaire',$row["commentaire"]);
			$smarty->assign('don',$row["don"]);
			$smarty->assign('date_don',GestionDate($row["date_don"],'0'));
			$smarty->assign('id_etat',$row["id_etat"]);
			$smarty->assign('libelle_etat',$row["libelle_etat"]);
			$smarty->assign('id_statut_reservation',$row["id_statut_reservation"]);
			$smarty->assign('libelle_statut',$row["libelle_statut"]);
			$smarty->assign('date_creation',GestionDate($row["date_creation"],'0'));
			$smarty->assign('date_modification',GestionDate($row["date_modification"],'0'));
			$smarty->assign('id_membre_auteur',$row["id_membre_auteur"]);
			$smarty->assign('modifie_par',$row["nom_membre_auteur"]." ".$row["prenom_membre_auteur"]);
			$smarty->assign('action','modifier-valider');
			$message_formulaire="Formulaire de modification";

			// RECHERCHE DE L'ADHESION DE CE CLIENT POUR L'ANNEE EN COURS
			$smarty->assign('adhesion_client',0);	// valeur par défaut
			$sql_adhesions=$connexion->prepare("SELECT t1.id_client, t1.id_adhesion, t1.annee, t1.montant FROM clients_adhesions AS t1 WHERE (t1.id_client=:id_client AND t1.annee=:annee) ORDER BY t1.annee DESC");
			$sql_exec=$sql_adhesions->execute([":id_client"=>$row["id_client"], ":annee"=>$annee_courante]);
			if(!$sql_exec) echo "MODIFIER 2 - DONNEES : Pb d'accès à la table clients_adhesions";
			else
			{
				foreach ($sql_adhesions->fetchAll() as $row_adhesions)
				{
					$smarty->assign('adhesion_client',$row_adhesions["montant"]);
				}
			}

			// création de la liste des articles
			$liste_articles = array();
			$sql_articles=$connexion->prepare("SELECT t3.id_article, t3.designation, t3.id_etat as id_etat_article, t2.quantite_totale FROM inventaires AS t1 LEFT JOIN inventaires_articles AS t2 ON t2.id_inventaire=t1.id_inventaire LEFT JOIN articles AS t3 ON t3.id_article=t2.id_article WHERE t1.id_inventaire=:id_inventaire ORDER BY t3.designation ASC");
			$sql_exec=$sql_articles->execute([":id_inventaire"=>$id_inventaire_selectionne]);
			if(!$sql_exec) echo "LISTE : Pb d'accès à la table articles";
			else
			{
				foreach ($sql_articles->fetchAll() as $row_articles)
				{

					$row_articles["quantite_reservee"]=0;
					$row_articles["quantite_rendue"]=0;

					$sql_stock=$connexion->prepare("SELECT SUM(t1.quantite_reservee) as total_reserve FROM reservations_articles AS t1 LEFT JOIN reservations AS t2 ON t2.id_reservation=t1.id_reservation WHERE (t2.id_etat=1 AND t1.id_article=:id_article AND ((date_depart<='".$row["date_depart"]."' AND t2.date_retour>'".$row["date_depart"]."') OR (date_depart>='".$row["date_depart"]."' AND t2.date_retour<='".$row["date_depart"]."')) AND t1.quantite_reservee>0)");
					$sql_exec=$sql_stock->execute([":id_article"=>$row_articles["id_article"]]);

					if(!$sql_exec) echo "STOCK A1: Pb d'accès à la table reservations_articles";

					foreach ($sql_stock->fetchAll() as $row_stock)
					{
						// Récupération du nombre d'articles réservés dans cette réservation

						$sql_reservations=$connexion->prepare("SELECT t1.quantite_reservee FROM reservations_articles AS t1 WHERE (t1.id_reservation=:id_reservation AND t1.id_article=:id_article)");
						$sql_exec=$sql_reservations->execute([":id_reservation"=>$id_reservation_selectionne, ":id_article"=>$row_articles["id_article"]]);
						if(!$sql_exec) echo "STOCK B2: Pb d'accès à la table reservations_articles";
						else
						{
							foreach ($sql_reservations->fetchAll() as $row_reservations)
							{
								$row_articles["quantite_reservee"]=$row_reservations["quantite_reservee"];
							}
						}

						$sql_rendu=$connexion->prepare("SELECT t1.id_reservation, t1.quantite_reservee FROM reservations_articles AS t1 LEFT JOIN reservations AS t2 ON t2.id_reservation=t1.id_reservation WHERE (t2.id_etat=1 AND t1.id_article=:id_article AND date_depart>='".$row["date_depart"]."' AND t2.date_retour<'".$row["date_retour"]."')");
						$sql_exec=$sql_rendu->execute([":id_article"=>$row_articles["id_article"]]);
						if(!$sql_exec) echo "STOCK C3: Pb d'accès à la table reservations_articles";
						else
						{
							foreach ($sql_rendu->fetchAll() as $row_rendu)
							{
								$row_articles["quantite_rendue"]=$row_rendu["quantite_reservee"];

							}
						}

						$row_articles["quantite_actuelle"]=($row_articles["quantite_totale"] - $row_stock["total_reserve"] + $row_articles["quantite_reservee"] + ($row_rendu["quantite_rendue"] ?? 0));

						$row_articles["quantite_apres"]=($row_articles["quantite_actuelle"] - $row_articles["quantite_reservee"]);
					}

					// Valeur par defaut si un article n'a pas de fichier rattaché
					$row_articles["id_fichier"] = '';
					$row_articles["nom_fichier"] = '';
					$row_articles["extension"] = '';

					// Liste des fichiers joints
					$sql_fichiers=$connexion->prepare("SELECT id_fichier, nom_fichier, extension, poids, largeur FROM fichiers WHERE (id_menu=3 AND id_parent=:id_parent)");
					$sql_exec=$sql_fichiers->execute([":id_parent"=>$row_articles["id_article"]]);
					if(!$sql_exec) echo "VALIDER - FICHIERS: Pb d'accès à la table fichiers";

					else
					{
						foreach ($sql_fichiers->fetchAll() as $row_fichiers)
						{
							$row_articles["id_fichier"] = $row_fichiers["id_fichier"];
							$row_articles["nom_fichier"] = $row_fichiers["nom_fichier"];
							$row_articles["extension"] = $row_fichiers["extension"];
						}
					}

					array_push($liste_articles,$row_articles);
				}
			}
			$smarty->assign('liste_articles',$liste_articles);
	}
}

// CAS MODIFIER RC - Réservation Classique
elseif (isset($action_selectionne) AND $action_selectionne=="modifier-rc")
{
	$row = ReservationLire($connexion, $id_reservation_selectionne);
	if($row===false) echo "MODIFIER RC - DONNEES : Pb d'accès à la table reservations";
	elseif($row!==null)
	{
			$smarty->assign('id_reservation',$row["id_reservation"]);
			$smarty->assign('id_client',$row["id_client"]);

			$row["libelle"] = "";
			if($row["nom_client"]!=""){$row["libelle"] .= $row["nom_client"];}
			if($row["prenom_client"]!=""){$row["libelle"] .= " ".$row["prenom_client"];}
			if($row["association"]!=""){$row["libelle"] .= " - ".$row["association"];}
			if($row["ville_client"]!=""){$row["libelle"] .= " - ".$row["ville_client"];}
			$smarty->assign('libelle',$row["libelle"]);

			$row["libelle_association"] = "";
			if($row["association"]!=""){$row["libelle_association"] .= $row["association"]." - ";}
			if($row["nom_client"]!=""){$row["libelle_association"] .= $row["nom_client"];}
			if($row["prenom_client"]!=""){$row["libelle_association"] .= " ".$row["prenom_client"];}
			if($row["ville_client"]!=""){$row["libelle_association"] .= " - ".$row["ville_client"];}
			$smarty->assign('libelle_association',$row["libelle_association"]);

			$smarty->assign('association',$row["association"]." - ");
			$smarty->assign('nom_client',$row["nom_client"]);
			$smarty->assign('prenom_client',$row["prenom_client"]);
			$smarty->assign('cp_client',$row["cp_client"]);
			$smarty->assign('ville_client',$row["ville_client"]);
			$smarty->assign('association_client',$row["association"]);
			$smarty->assign('adresse1_client',$row["adresse1_client"]);
			$smarty->assign('adresse2_client',$row["adresse2_client"]);
			$smarty->assign('adresse3_client',$row["adresse3_client"]);
			$smarty->assign('libelle_statut_client',$row["libelle_statut_client"]);
			$smarty->assign('telephone_client',$row["telephone_client"]);
			$smarty->assign('email_client',$row["email_client"]);
			$smarty->assign('commentaire_client',$row["commentaire_client"]);
			$smarty->assign('date_depart',GestionDate($row["date_depart"],'0'));
			$smarty->assign('date_retour',GestionDate($row["date_retour"],'0'));
			$smarty->assign('date_retour_temp',$row["date_retour"]);
			$smarty->assign('aujourdhui_temp',date("Y-m-d"));
			$smarty->assign('commentaire',$row["commentaire"]);
			$smarty->assign('don',$row["don"]);
			$smarty->assign('date_don',GestionDate($row["date_don"],'0'));
			$smarty->assign('id_etat',$row["id_etat"]);
			$smarty->assign('libelle_etat',$row["libelle_etat"]);
			$smarty->assign('id_statut_reservation',$row["id_statut_reservation"]);
			$smarty->assign('libelle_statut',$row["libelle_statut"]);
			$smarty->assign('date_creation',GestionDate($row["date_creation"],'0'));
			$smarty->assign('date_modification',GestionDate($row["date_modification"],'0'));
			$smarty->assign('id_membre_auteur',$row["id_membre_auteur"]);
			$smarty->assign('modifie_par',$row["nom_membre_auteur"]." ".$row["prenom_membre_auteur"]);
			$smarty->assign('action','modifier-valider-rc');
			$message_formulaire="Formulaire de modification";

			// RECHERCHE DE L'ADHESION DE CE CLIENT POUR L'ANNEE EN COURS
			$smarty->assign('adhesion_client',0);	// valeur par défaut
			$sql_adhesions=$connexion->prepare("SELECT t1.id_client, t1.id_adhesion, t1.annee, t1.montant FROM clients_adhesions AS t1 WHERE (t1.id_client=:id_client AND t1.annee=:annee) ORDER BY t1.annee DESC");
			$sql_exec=$sql_adhesions->execute([":id_client"=>$row["id_client"], ":annee"=>date("Y")]);
			if(!$sql_exec) echo "MODIFIER 2 - DONNEES : Pb d'accès à la table clients_adhesions";
			else
			{
				foreach ($sql_adhesions->fetchAll() as $row_adhesions)
				{
					$smarty->assign('adhesion_client',$row_adhesions["montant"]);
				}
			}

			// création de la liste des articles
			$liste_articles = array();

			// Liste des articles Réservation Classique
			$sql_articles=$connexion->prepare("SELECT t3.id_article, t3.designation, t3.id_etat as id_etat_article, t2.quantite_totale FROM inventaires AS t1 LEFT JOIN inventaires_articles AS t2 ON t2.id_inventaire=t1.id_inventaire LEFT JOIN articles AS t3 ON t3.id_article=t2.id_article WHERE (t1.id_inventaire=:id_inventaire AND t3.ordre_article>0) ORDER BY t3.ordre_article ASC, t3.designation ASC");
			$sql_exec=$sql_articles->execute([":id_inventaire"=>$id_inventaire_selectionne]);
			if(!$sql_exec) echo "LISTE : Pb d'accès à la table articles RC 1";
			else
			{
				foreach ($sql_articles->fetchAll() as $row_articles)
				{
					// Calcul du nombre d'articles disponibles
					$sql_stock=$connexion->prepare("SELECT SUM(t1.quantite_reservee) as total_reserve FROM reservations_articles AS t1 LEFT JOIN reservations AS t2 ON t2.id_reservation=t1.id_reservation WHERE (t2.id_etat=1 AND t1.id_article=:id_article AND date_depart<'".$row["date_retour"]."' AND t2.date_retour>'".$row["date_depart"]."')");
					$sql_exec=$sql_stock->execute([":id_article"=>$row_articles["id_article"]]);
					if(!$sql_exec) echo "STOCK 1: Pb d'accès à la table reservations_articles";
					else
					{
						foreach ($sql_stock->fetchAll() as $row_stock)
						{
							// Récupération du nombre d'articles réservés dans cette réservation
							$row_articles["quantite_reservee"]=0;
							$sql_reservations=$connexion->prepare("SELECT t1.quantite_reservee FROM reservations_articles AS t1 WHERE (t1.id_reservation=:id_reservation AND t1.id_article=:id_article)");
							$sql_exec=$sql_reservations->execute([":id_reservation"=>$id_reservation_selectionne, ":id_article"=>$row_articles["id_article"]]);
							if(!$sql_exec) echo "STOCK 2: Pb d'accès à la table reservations_articles";
							else
							{
								foreach ($sql_reservations->fetchAll() as $row_reservations)
								{
									$row_articles["quantite_reservee"]=$row_reservations["quantite_reservee"];
								}
							}

							$row_articles["quantite_actuelle"]=($row_articles["quantite_totale"] - $row_stock["total_reserve"] + $row_articles["quantite_reservee"]);

							$row_articles["quantite_apres"]=($row_articles["quantite_actuelle"] - $row_articles["quantite_reservee"]);

						}
					}

					// Valeur par defaut si un article n'a pas de fichier rattaché
					$row_articles["id_fichier"] = '';
					$row_articles["nom_fichier"] = '';
					$row_articles["extension"] = '';

					// Liste des fichiers joints
					$sql_fichiers=$connexion->prepare("SELECT id_fichier, nom_fichier, extension, poids, largeur FROM fichiers WHERE (id_menu=3 AND id_parent=:id_parent)");
					$sql_exec=$sql_fichiers->execute([":id_parent"=>$row_articles["id_article"]]);
					if(!$sql_exec) echo "VALIDER - FICHIERS: Pb d'accès à la table fichiers";

					else
					{
						foreach ($sql_fichiers->fetchAll() as $row_fichiers)
						{
							$row_articles["id_fichier"] = $row_fichiers["id_fichier"];
							$row_articles["nom_fichier"] = $row_fichiers["nom_fichier"];
							$row_articles["extension"] = $row_fichiers["extension"];
						}
					}

					array_push($liste_articles,$row_articles);
				}
			}

			$premier_article_temp = 0;
			// Liste des articles de la liste à l'exclusion de ceux avec un ORDRE>0
			$sql_articles=$connexion->prepare("SELECT t3.id_article, t3.designation, t3.id_etat as id_etat_article, t2.quantite_totale FROM inventaires AS t1 LEFT JOIN inventaires_articles AS t2 ON t2.id_inventaire=t1.id_inventaire LEFT JOIN articles AS t3 ON t3.id_article=t2.id_article WHERE (t1.id_inventaire=:id_inventaire AND t3.ordre_article=0) ORDER BY t3.designation ASC");
			$sql_exec=$sql_articles->execute([":id_inventaire"=>$id_inventaire_selectionne]);
			if(!$sql_exec) echo "LISTE : Pb d'accès à la table articles  RC 2";
			else
			{
				// Cette variable est utilisée pour ajouter un espace à la fin de la liste des articles CLASSIQUES
				foreach ($sql_articles->fetchAll() as $row_articles)
				{
					$premier_article_temp ++;
					$row_articles["premier_article"] = $premier_article_temp;

					// Calcul du nombre d'articles disponibles
					$sql_stock=$connexion->prepare("SELECT SUM(t1.quantite_reservee) as total_reserve FROM reservations_articles AS t1 LEFT JOIN reservations AS t2 ON t2.id_reservation=t1.id_reservation WHERE (t2.id_etat=1 AND t1.id_article=:id_article AND date_depart<'".$row["date_retour"]."' AND t2.date_retour>'".$row["date_depart"]."')");
					$sql_exec=$sql_stock->execute([":id_article"=>$row_articles["id_article"]]);
					if(!$sql_exec) echo "STOCK 1: Pb d'accès à la table reservations_articles";
					else
					{
						foreach ($sql_stock->fetchAll() as $row_stock)
						{
							// Récupération du nombre d'articles réservés dans cette réservation
							$row_articles["quantite_reservee"]=0;
							$sql_reservations=$connexion->prepare("SELECT t1.quantite_reservee FROM reservations_articles AS t1 WHERE (t1.id_reservation=:id_reservation AND t1.id_article=:id_article)");
							$sql_exec=$sql_reservations->execute([":id_reservation"=>$id_reservation_selectionne, ":id_article"=>$row_articles["id_article"]]);
							if(!$sql_exec) echo "STOCK 2: Pb d'accès à la table reservations_articles";
							else
							{
								foreach ($sql_reservations->fetchAll() as $row_reservations)
								{
									$row_articles["quantite_reservee"]=$row_reservations["quantite_reservee"];
								}
							}

							$row_articles["quantite_actuelle"]=($row_articles["quantite_totale"] - $row_stock["total_reserve"] + $row_articles["quantite_reservee"]);

							$row_articles["quantite_apres"]=($row_articles["quantite_actuelle"] - $row_articles["quantite_reservee"]);

						}
					}

					// Valeur par defaut si un article n'a pas de fichier rattaché
					$row_articles["id_fichier"] = '';
					$row_articles["nom_fichier"] = '';
					$row_articles["extension"] = '';

					// Liste des fichiers joints
					$sql_fichiers=$connexion->prepare("SELECT id_fichier, nom_fichier, extension, poids, largeur FROM fichiers WHERE (id_menu=3 AND id_parent=:id_parent)");
					$sql_exec=$sql_fichiers->execute([":id_parent"=>$row_articles["id_article"]]);
					if(!$sql_exec) echo "VALIDER - FICHIERS: Pb d'accès à la table fichiers";

					else
					{
						foreach ($sql_fichiers->fetchAll() as $row_fichiers)
						{
							$row_articles["id_fichier"] = $row_fichiers["id_fichier"];
							$row_articles["nom_fichier"] = $row_fichiers["nom_fichier"];
							$row_articles["extension"] = $row_fichiers["extension"];
						}
					}

					array_push($liste_articles,$row_articles);
				}
			}

			$smarty->assign('liste_articles',$liste_articles);
	}
}

// CAS AJOUTER VALIDER
elseif(isset($action_selectionne) AND $action_selectionne=="ajouter-valider" AND $_SESSION["droit"]==1)
{
	$id_reservation_selectionne = ReservationAjouter($connexion, $_POST["id_client"], $_POST["commentaire"], $_POST["don"], GestionDate($_POST["date_retour"],'1'), GestionDate($_POST["date_depart"],'1'), GestionDate($_POST["date_retour"],'1'), $_POST["annee_reservation"], $_POST["id_etat"], $_POST["id_statut_reservation"], $_SESSION["id_membre_auteur"]);
	$sql_exec = ($id_reservation_selectionne !== false);

	if(!$sql_exec) echo "Ajouter-Valider : Pb d'accès à la table reservations";
	else
	{
		$id_reservation_selectionne = $connexion->lastInsertId();

		for ($i=0; $i<$nb_articles_actifs; $i++)
		{
			$sql_exec = ReservationArticleAjouter($connexion, $id_reservation_selectionne, $_POST["id_article_".$i], $_POST["qtereservee_".$i], $_SESSION["id_membre_auteur"]);
		}

		$message_formulaire="Ajout enregistré";
	}
}
// CAS COPIER VALIDER
elseif(isset($action_selectionne) AND ($action_selectionne=="copier-valider") AND $_SESSION["droit"]==1)
{
	$id_reservation_selectionne = ReservationAjouter($connexion, $_POST["id_client"], $_POST["commentaire"], $_POST["don"], GestionDate($_POST["date_don"],'1'), GestionDate($_POST["date_depart"],'1'), GestionDate($_POST["date_retour"],'1'), $_POST["annee_reservation"], $_POST["id_etat"], $_POST["id_statut_reservation"], $_SESSION["id_membre_auteur"]);
	$sql_exec = ($id_reservation_selectionne !== false);

	if(!$sql_exec) echo "Ajouter-Valider : Pb d'accès à la table reservations";
	else
	{
		$id_reservation_selectionne = $connexion->lastInsertId();

		for ($i=0; $i<$nb_articles_actifs; $i++)
		{
			$sql_exec = ReservationArticleAjouter($connexion, $id_reservation_selectionne, $_POST["id_article_".$i], $_POST["qtereservee_".$i], $_SESSION["id_membre_auteur"]);
		}

		$message_formulaire="Ajout enregistré";
	}
}
// CAS MODIFIER VALIDER
elseif(isset($action_selectionne) AND ($action_selectionne=="modifier-valider" OR $action_selectionne=="modifier-valider-rc") AND $_SESSION["droit"]==1)
{
	$sql_exec = ReservationModifier($connexion, $_POST["id_reservation"], $_POST["id_client"], $_POST["commentaire"], $_POST["don"], GestionDate($_POST["date_don"],'1'), GestionDate($_POST["date_depart"],'1'), GestionDate($_POST["date_retour"],'1'), $_POST["annee_reservation"], $_POST["id_etat"], $_POST["id_statut_reservation"], $_SESSION["id_membre_auteur"]);

	if(!$sql_exec) echo "Modifier-Valider : Pb d'accès à la table reservations";
	else
	{
		// SUPPRESSION DES SEULS ARTICLES AFFICHES AVANT D'ENREGISTRER LEURS NOUVELLES QUANTITES
		// (les lignes des articles absents du formulaire sont conservées)
		$ids_articles_affiches = array();
		for ($i=0; $i<$nb_articles_actifs; $i++)
		{
			if(isset($_POST["id_article_".$i])) $ids_articles_affiches[] = (int)$_POST["id_article_".$i];
		}
		$sql_exec = ReservationArticlesSupprimerListe($connexion, $id_reservation_selectionne, $ids_articles_affiches);
		if(!$sql_exec) echo "Supprimer : Pb d'accès à la table ITEMS";

		// AJOUT DES ARTICLES RESERVES
		for ($i=0; $i<$nb_articles_actifs; $i++)
		{
			$sql_exec = ReservationArticleAjouter($connexion, $id_reservation_selectionne, $_POST["id_article_".$i], $_POST["qtereservee_".$i], $_SESSION["id_membre_auteur"]);
		}

		$message_formulaire="Modification enregistrée";
	}
}

// AFFICHAGE DES DONNEES APRES VALIDATION
if($action_selectionne=="ajouter-valider" OR $action_selectionne=="copier-valider" OR $action_selectionne=="modifier-valider" OR $action_selectionne=="modifier-valider-rc")
{
	if($envoyer=="oui")
	{
		if($action_selectionne=="copier-valider")
		{
			$sql_derniere_resa=$connexion->prepare("SELECT t1.id_reservation FROM reservations AS t1 WHERE id_etat=1 ORDER BY t1.id_reservation DESC lIMIT 1");
			$sql_exec=$sql_derniere_resa->execute([":id_reservation"=>$_POST["id_reservation"]]);
			if(!$sql_exec) echo "Consultation: Pb d'accès à la table reservations et clients";
			else
			{
				foreach ($sql_derniere_resa->fetchAll() as $row_derniere_resa)
				{
					$_POST["id_reservation"]=$row_derniere_resa["id_reservation"];
				}
			}
		}

		$nom = "";
		$prenom = "";
		$email_temp = "";

		// Recherche de l'email de l'utilisateur pour validation
		$sql=$connexion->prepare("SELECT t1.id_reservation, t1.id_client, t1.date_depart, t1.date_retour, t2.cle_client, t2.nom, t2.prenom, t2.email FROM reservations AS t1 LEFT JOIN clients AS t2 ON t2.id_client=t1.id_client WHERE (id_reservation= :id_reservation)");
		$sql_exec=$sql->execute([":id_reservation"=>$_POST["id_reservation"]]);
		if(!$sql_exec) echo "Consultation: Pb d'accès à la table reservations et clients";
		else
		{
			foreach ($sql->fetchAll() as $row)
			{
				$lien="http://www.cdf-genay.com/fiche_reservation_client.php?action=imprimer&id_reservation=".$row["id_reservation"]."&cle_client=".$row["cle_client"];

				$nom = $row["nom"];
				$prenom = $row["prenom"];
				$email_temp = $row["email"];
				$date_depart_temp = $row["date_depart"];
				$date_retour_temp = $row["date_retour"];
			}
		}

		$mail_subject = $prenom." ".$nom." : Confirmation de votre réservation auprès du Comité des Fêtes de Genay";
		$mail_to = $email_temp;
		$mail_message =  "Bonjour ".$prenom." ".$nom.",
			<br /><br /> Nous vous confirmons votre réservation réalisée auprès du Comité des Fêtes de Genay.
			<br /><br /> Le matériel est réservé du ".GestionDate($date_depart_temp,'0')." jusqu'au ".GestionDate($date_retour_temp,'0').".
			<br /><br /> Vous pouvez consulter le détail du matériel réservé en téléchargeant votre confirmation sur le lien suivant : ".$lien." .
			<br /><br /> Cordialement,
			<br /><br /> Comité des Fêtes de Genay
			<br /><br /> http://www.cdf-genay.com";

		GestionEnvoiMail($mail_to, $mail_subject, $mail_message);

		if($email_temp!="")
		{

			header("Location:reservations_liste.php?id_admin_menu=1&envoi=ok");
			exit();
		}
	}
	else if($action_selectionne!="ajouter-valider")
	{
		header("Location:reservations_liste.php?id_admin_menu=1");
		exit();
	}
	else
	{
		$row = ReservationLire($connexion, $id_reservation_selectionne);
		if($row===false) echo "MODIFIER TT - DONNEES : Pb d'accès à la table reservations";
		elseif($row!==null)
		{
				$smarty->assign('id_reservation',$row["id_reservation"]);
				$smarty->assign('id_client',$row["id_client"]);

				$row["libelle"] = "";
				if($row["nom_client"]!=""){$row["libelle"] .= $row["nom_client"];}
				if($row["prenom_client"]!=""){$row["libelle"] .= " ".$row["prenom_client"];}
				if($row["association"]!=""){$row["libelle"] .= " - ".$row["association"];}
				if($row["ville_client"]!=""){$row["libelle"] .= " - ".$row["ville_client"];}
				$smarty->assign('libelle',$row["libelle"]);

				$row["libelle_association"] = "";
				if($row["association"]!=""){$row["libelle_association"] .= $row["association"]." - ";}
				if($row["nom_client"]!=""){$row["libelle_association"] .= $row["nom_client"];}
				if($row["prenom_client"]!=""){$row["libelle_association"] .= " ".$row["prenom_client"];}
				if($row["ville_client"]!=""){$row["libelle_association"] .= " - ".$row["ville_client"];}
				$smarty->assign('libelle_association',$row["libelle_association"]);

				$smarty->assign('association',$row["association"]." - ");
				$smarty->assign('nom_client',$row["nom_client"]);
				$smarty->assign('prenom_client',$row["prenom_client"]);
				$smarty->assign('cp_client',$row["cp_client"]);
				$smarty->assign('ville_client',$row["ville_client"]);
				$smarty->assign('association_client',$row["association"]);
				$smarty->assign('adresse1_client',$row["adresse1_client"]);
				$smarty->assign('adresse2_client',$row["adresse2_client"]);
				$smarty->assign('adresse3_client',$row["adresse3_client"]);
				$smarty->assign('libelle_statut_client',$row["libelle_statut_client"]);
				$smarty->assign('commentaire_client',$row["commentaire_client"]);
				$smarty->assign('telephone_client',$row["telephone_client"]);
				$smarty->assign('email_client',$row["email_client"]);
				$smarty->assign('date_depart',GestionDate($row["date_depart"],'0'));
				$smarty->assign('date_retour',GestionDate($row["date_retour"],'0'));
				$smarty->assign('date_retour_temp',$row["date_retour"]);
				$smarty->assign('aujourdhui_temp',date("Y-m-d"));
				$smarty->assign('commentaire',$row["commentaire"]);
				$smarty->assign('don',$row["don"]);
				$smarty->assign('date_don',GestionDate($row["date_don"],'0'));
				$smarty->assign('id_etat',$row["id_etat"]);
				$smarty->assign('libelle_etat',$row["libelle_etat"]);
				$smarty->assign('id_statut_reservation',$row["id_statut_reservation"]);
				$smarty->assign('libelle_statut',$row["libelle_statut"]);
				$smarty->assign('date_creation',GestionDate($row["date_creation"],'0'));
				$smarty->assign('date_modification',GestionDate($row["date_modification"],'0'));
				$smarty->assign('id_membre_auteur',$row["id_membre_auteur"]);
				$smarty->assign('modifie_par',$row["nom_membre_auteur"]." ".$row["prenom_membre_auteur"]);
				$smarty->assign('action','modifier-valider');
				$message_formulaire="Formulaire de modification";

				// création de la liste des articles
				$liste_articles = array();
				$sql_articles=$connexion->prepare("SELECT t3.id_article, t3.designation, t3.id_etat as id_etat_article, t2.quantite_totale FROM inventaires AS t1 LEFT JOIN inventaires_articles AS t2 ON t2.id_inventaire=t1.id_inventaire LEFT JOIN articles AS t3 ON t3.id_article=t2.id_article WHERE t1.id_inventaire=:id_inventaire ORDER BY t3.designation ASC");
				$sql_exec=$sql_articles->execute([":id_inventaire"=>$id_inventaire_selectionne]);
				if(!$sql_exec) echo "LISTE : Pb d'accès à la table articles";
				else
				{
					foreach ($sql_articles->fetchAll() as $row_articles)
					{
						// Calcul du nombre d'articles disponibles
						$sql_stock=$connexion->prepare("SELECT SUM(t1.quantite_reservee) as total_reserve FROM reservations_articles AS t1 LEFT JOIN reservations AS t2 ON t2.id_reservation=t1.id_reservation WHERE (t2.id_etat=1 AND t1.id_article=:id_article AND date_depart<'".$row["date_retour"]."' AND t2.date_retour>'".$row["date_depart"]."')");
						$sql_exec=$sql_stock->execute([":id_article"=>$row_articles["id_article"]]);
						if(!$sql_exec) echo "STOCK 1: Pb d'accès à la table reservations_articles";
						else
						{
							foreach ($sql_stock->fetchAll() as $row_stock)
							{
								// Récupération du nombre d'articles réservés dans cette réservation
								$row_articles["quantite_reservee"]=0;
								$sql_reservations=$connexion->prepare("SELECT t1.quantite_reservee FROM reservations_articles AS t1 WHERE (t1.id_reservation=:id_reservation AND t1.id_article=:id_article)");
								$sql_exec=$sql_reservations->execute([":id_reservation"=>$id_reservation_selectionne, ":id_article"=>$row_articles["id_article"]]);
								if(!$sql_exec) echo "STOCK 2: Pb d'accès à la table reservations_articles";
								else
								{
									foreach ($sql_reservations->fetchAll() as $row_reservations)
									{
										$row_articles["quantite_reservee"]=$row_reservations["quantite_reservee"];
									}
								}

								$row_articles["quantite_actuelle"]=($row_articles["quantite_totale"] - $row_stock["total_reserve"] + $row_articles["quantite_reservee"]);

								$row_articles["quantite_apres"]=($row_articles["quantite_actuelle"] - $row_articles["quantite_reservee"]);

							}
						}

						// Valeur par defaut si un article n'a pas de fichier rattaché
						$row_articles["id_fichier"] = '';
						$row_articles["nom_fichier"] = '';
						$row_articles["extension"] = '';

						// Liste des fichiers joints
						$sql_fichiers=$connexion->prepare("SELECT id_fichier, nom_fichier, extension, poids, largeur FROM fichiers WHERE (id_menu=3 AND id_parent=:id_parent)");
						$sql_exec=$sql_fichiers->execute([":id_parent"=>$row_articles["id_article"]]);
						if(!$sql_exec) echo "VALIDER - FICHIERS: Pb d'accès à la table fichiers";

						else
						{
							foreach ($sql_fichiers->fetchAll() as $row_fichiers)
							{
								$row_articles["id_fichier"] = $row_fichiers["id_fichier"];
								$row_articles["nom_fichier"] = $row_fichiers["nom_fichier"];
								$row_articles["extension"] = $row_fichiers["extension"];
							}
						}

						array_push($liste_articles,$row_articles);
					}
				}
				$smarty->assign('liste_articles',$liste_articles);
		}
	}
}

// REAFFICHAGE APRES REFUS : on remet les valeurs saisies par l'utilisateur
if($reaffichage_post)
{
	foreach (array("date_depart","date_retour","commentaire","don","date_don","id_statut_reservation") as $champ)
	{
		if(isset($_POST[$champ])) $smarty->assign($champ,$_POST[$champ]);
	}
	if(isset($_POST["id_client"]) AND $smarty->getTemplateVars('id_client')==0) $smarty->assign('id_client',$_POST["id_client"]);

	$liste_a_remettre = $smarty->getTemplateVars('liste_articles');
	if(is_array($liste_a_remettre))
	{
		foreach ($liste_a_remettre as &$article_remis)
		{
			if(isset($quantites_demandees[(int)$article_remis["id_article"]])) $article_remis["quantite_reservee"] = $quantites_demandees[(int)$article_remis["id_article"]];
		}
		unset($article_remis);
		$smarty->assign('liste_articles',$liste_a_remettre);
	}
}

// DISPONIBILITES PAR PERIODE : le stock disponible d'un article est le plus faible de toutes
// les périodes de la réservation (hors la réservation elle-même). Réservation classique exclue.
$liste_a_calculer = $smarty->getTemplateVars('liste_articles');
if(is_array($liste_a_calculer) AND $action_selectionne!="modifier-rc")
{
	$depart_affiche = PeriodeDateIso($smarty->getTemplateVars('date_depart'));
	$retour_affiche = PeriodeDateIso($smarty->getTemplateVars('date_retour'));
	if($depart_affiche!==null AND $retour_affiche!==null)
	{
		$id_exclue_affichage = ($action_selectionne=="copier" OR $action_selectionne=="copier-valider") ? 0 : (int)$id_reservation_selectionne;
		if(ReservationDisponibilitesAppliquer($connexion,$liste_a_calculer,$depart_affiche,$retour_affiche,$id_exclue_affichage)) $smarty->assign('liste_articles',$liste_a_calculer);
	}
}

// MODIFICATION : lignes réservées que le formulaire n'affiche pas (article absent du dernier
// inventaire, ou hors réservation classique) ; elles sont conservées à l'enregistrement
$articles_conserves = array();
if(($action_selectionne=="modifier" OR $action_selectionne=="modifier-rc") AND is_array($smarty->getTemplateVars('liste_articles')))
{
	$ids_affiches = array_map(function($a){ return (int)$a["id_article"]; }, $smarty->getTemplateVars('liste_articles'));
	$hors_liste = ReservationArticlesHorsListe($connexion, (int)$id_reservation_selectionne, $ids_affiches);
	if($hors_liste!==false)
	{
		foreach ($hors_liste as $ligne) $articles_conserves[] = ($ligne["designation"] ?? "Article n°".$ligne["id_article"])." (".$ligne["quantite_reservee"].")";
	}
}
$smarty->assign('articles_conserves',$articles_conserves);

// PERIODES de la réservation affichée (nombre et libellés)
$periodes_affichees = array();
$nb_periodes = 1;
$decoupe_affichee = PeriodesDecouper(PeriodeDateIso($smarty->getTemplateVars('date_depart')), PeriodeDateIso($smarty->getTemplateVars('date_retour')));
if($decoupe_affichee["erreur"]===null)
{
	$nb_periodes = count($decoupe_affichee["periodes"]);
	foreach ($decoupe_affichee["periodes"] as $p) $periodes_affichees[] = PeriodeLibelleCourt($p);
}
$smarty->assign('nb_periodes',$nb_periodes);
$smarty->assign('periodes_affichees',$periodes_affichees);
$smarty->assign('nb_periodes_max',PERIODES_MAX);
$smarty->assign('erreurs_reservation',$erreurs_reservation);
$smarty->assign('conflits_reservation',$conflits_reservation);

// création de la liste des etats
$liste_etats = EtatsLister($connexion);
if($liste_etats===false) echo "LISTE : Pb d'accès à la table etats";
else $smarty->assign('liste_etats',$liste_etats);

// création de la liste des statuts des reservations
$liste_statuts = StatutsReservationsLister($connexion);
if($liste_statuts===false) echo "LISTE : Pb d'accès à la table reservations_statuts";
else $smarty->assign('liste_statuts',$liste_statuts);

// création de la liste des clients
$liste_clients = array();
$sql_clients_a="SELECT * FROM clients WHERE (id_etat='1') ORDER BY nom ASC, prenom ASC, association ASC";
if(!$connexion->query($sql_clients_a)) echo "LISTE : Pb d'accès à la table clients 1";
else
{
	foreach ($connexion->query($sql_clients_a) as $row_clients)
	{
		$row_clients["libelle"] = "";
		if($row_clients["nom"]!=""){$row_clients["libelle"] .= $row_clients["nom"];}
		if($row_clients["prenom"]!=""){$row_clients["libelle"] .= " ".$row_clients["prenom"];}
		if($row_clients["association"]!=""){$row_clients["libelle"] .= " - ".$row_clients["association"];}
		if($row_clients["ville"]!=""){$row_clients["libelle"] .= " - ".$row_clients["ville"];}

		array_push($liste_clients,$row_clients);
	}
}

$smarty->assign('liste_clients',$liste_clients);

// création de la liste des association
$liste_associations = array();
$sql_associations_a="SELECT * FROM clients WHERE (id_etat='1' AND id_statut_client=3 OR id_statut_client=4 OR id_statut_client=5) ORDER BY association ASC, nom ASC, prenom ASC";
if(!$connexion->query($sql_associations_a)) echo "LISTE : Pb d'accès à la table clients 2";
else
{
	foreach ($connexion->query($sql_associations_a) as $row_associations)
	{
		$row_associations["libelle"] = "";
		if($row_associations["association"]!=""){$row_associations["libelle"] .= $row_associations["association"]." - ";}
		if($row_associations["nom"]!=""){$row_associations["libelle"] .= $row_associations["nom"];}
		if($row_associations["prenom"]!=""){$row_associations["libelle"] .= " ".$row_associations["prenom"];}
		if($row_associations["ville"]!=""){$row_associations["libelle"] .= " - ".$row_associations["ville"];}

		array_push($liste_associations,$row_associations);
	}
}

$sql_associations_b="SELECT * FROM clients WHERE (id_etat='1' AND id_statut_client=1 OR id_statut_client=2) ORDER BY nom ASC, prenom ASC";
if(!$connexion->query($sql_associations_b)) echo "LISTE : Pb d'accès à la table clients 2";
else
{
	foreach ($connexion->query($sql_associations_b) as $row_associations)
	{
		$row_associations["libelle"] = "";
		if($row_associations["association"]!=""){$row_associations["libelle"] .= $row_associations["association"]." - ";}
		if($row_associations["nom"]!=""){$row_associations["libelle"] .= $row_associations["nom"];}
		if($row_associations["prenom"]!=""){$row_associations["libelle"] .= " ".$row_associations["prenom"];}
		if($row_associations["ville"]!=""){$row_associations["libelle"] .= " - ".$row_associations["ville"];}

		array_push($liste_associations,$row_associations);
	}
}
$smarty->assign('liste_associations',$liste_associations);

$smarty->assign('message_formulaire',$message_formulaire);
$smarty->display('reservations_formulaire.tpl');
?>
