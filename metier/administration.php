<?php
// Couche métier de l'écran « Administration » : dons d'une période et mise à niveau
// des cotisations (table clients_adhesions).

// Dispensés de cotisation (adhérents de fait) : les administrateurs du comité, les annonceurs
// et les associations de la commune (statuts de la table clients_statuts).
const ADMINISTRATION_STATUT_DISPENSE = 2;   // Administrateur CDF
const ADMINISTRATION_STATUT_ASSOCIATION = 3; // Association (dispensée seulement si de la commune)
const ADMINISTRATION_STATUT_ANNONCEUR = 5;  // Annonceur
const ADMINISTRATION_VILLE_COMITE = 'genay';

/**
 * Motif de dispense de cotisation d'un client, ou '' s'il doit cotiser.
 */
function AdministrationMotifDispense($idStatutClient, $ville)
{
	switch (intval($idStatutClient)) {
		case ADMINISTRATION_STATUT_DISPENSE:
			return "administrateur du comité";
		case ADMINISTRATION_STATUT_ANNONCEUR:
			return "annonceur";
		case ADMINISTRATION_STATUT_ASSOCIATION:
			return (mb_strtolower(trim((string)$ville), 'UTF-8') === ADMINISTRATION_VILLE_COMITE) ? "association du village" : "";
	}
	return "";
}

/**
 * Convertit « jj-mm-aaaa » en « aaaa-mm-jj ». Renvoie false si la date est invalide.
 */
function AdministrationDateIso($texte)
{
	$date = DateTime::createFromFormat('!d-m-Y', (string)$texte);
	if ($date === false || $date->format('d-m-Y') !== $texte) {
		return false;
	}
	return $date->format('Y-m-d');
}

/**
 * Exercice fiscal (octobre → septembre) d'une date « aaaa-mm-jj » : il porte l'année
 * de son début, comme l'année des adhésions et des réservations.
 */
function AdministrationExercice($dateIso)
{
	$annee = intval(substr($dateIso, 0, 4));
	return intval(substr($dateIso, 5, 2)) > 9 ? $annee : $annee - 1;
}

/**
 * Clients ayant au moins une réservation avec don dont le retour tombe dans la période,
 * avec leur cotisation de l'année demandée et l'écart à la cotisation attendue.
 * Les clients dispensés (administrateurs, annonceurs, associations de la commune) ne sont jamais à corriger.
 *
 * @return array|false false si une requête échoue ; sinon une ligne par client.
 */
function AdministrationDonsPeriode($connexion, $debutIso, $finIso, $annee, $montantAttendu)
{
	$sql = $connexion->prepare("SELECT t1.id_client, t1.association, t1.nom, t1.prenom, t1.ville, t1.id_statut_client, COUNT(*) AS nb_reservations, SUM(t2.don) AS total_don
		FROM clients AS t1
		INNER JOIN reservations AS t2 ON t2.id_client=t1.id_client
		WHERE (t1.id_etat<>3 AND t2.don>0 AND (t2.id_etat=1 OR t2.id_etat=2) AND t2.date_retour>=:debut AND t2.date_retour<=:fin)
		GROUP BY t1.id_client, t1.association, t1.nom, t1.prenom, t1.ville, t1.id_statut_client
		ORDER BY t1.association ASC, t1.nom ASC, t1.prenom ASC");
	if (!$sql->execute([":debut" => $debutIso, ":fin" => $finIso])) {
		return false;
	}
	$clients = $sql->fetchAll();

	$adhesions = array();
	$sql = $connexion->prepare("SELECT id_adhesion, id_client, montant FROM clients_adhesions WHERE annee=:annee ORDER BY id_adhesion ASC");
	if (!$sql->execute([":annee" => $annee])) {
		return false;
	}
	foreach ($sql->fetchAll() as $row) {
		$adhesions[$row["id_client"]] = $row; // la plus récente l'emporte
	}

	foreach ($clients as $cle => $client) {
		$adhesion = $adhesions[$client["id_client"]] ?? null;
		$clients[$cle]["id_adhesion"] = $adhesion ? $adhesion["id_adhesion"] : 0;
		$clients[$cle]["montant_adhesion"] = $adhesion ? $adhesion["montant"] : null;
		$motif = AdministrationMotifDispense($client["id_statut_client"], $client["ville"]);
		$clients[$cle]["motif_dispense"] = $motif;
		if ($motif !== '') {
			$clients[$cle]["statut"] = 'dispense';
		} elseif ($adhesion === null OR floatval($adhesion["montant"]) == 0) {
			// Aucune ligne ou ligne à 0 € : même situation, cotisation non payée.
			$clients[$cle]["statut"] = 'absente';
		} elseif (abs(floatval($adhesion["montant"]) - $montantAttendu) < 0.005) {
			$clients[$cle]["statut"] = 'conforme';
		} else {
			$clients[$cle]["statut"] = 'differente';
		}
	}
	return $clients;
}

/**
 * Fixe la cotisation d'un client pour une année : crée la ligne ou met à jour son montant.
 *
 * @return bool
 */
function AdministrationCotisationAppliquer($connexion, $idClient, $annee, $montant, $idMembreAuteur)
{
	$sql = $connexion->prepare("SELECT id_adhesion FROM clients_adhesions WHERE id_client=:id_client AND annee=:annee ORDER BY id_adhesion DESC LIMIT 1");
	if (!$sql->execute([":id_client" => $idClient, ":annee" => $annee])) {
		return false;
	}
	$idAdhesion = $sql->fetchColumn();
	if ($idAdhesion !== false) {
		return ClientAdhesionModifier($connexion, $idAdhesion, $montant, $idMembreAuteur);
	}
	return ClientAdhesionAjouter($connexion, $idClient, $annee, $montant, $idMembreAuteur);
}
