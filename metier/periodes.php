<?php
//
// Logique métier : périodes de réservation et conflits de stock.
//
// Une période va du lundi au vendredi suivant (4 jours) ou du vendredi au lundi suivant
// (3 jours). Une réservation couvre une ou plusieurs périodes consécutives : sa date de
// départ est un lundi ou un vendredi, sa date de retour tombe en fin d'une période.
// Les dates sont au format SQL « Y-m-d » dans tout ce fichier.
//

const PERIODES_MAX = 12;

/**
 * Date « d-m-Y » (formulaire) → « Y-m-d », ou null si invalide.
 */
function PeriodeDateIso($dateFr)
{
	$d = DateTime::createFromFormat('!d-m-Y', trim((string)$dateFr));
	if (!$d || $d->format('d-m-Y') !== trim((string)$dateFr)) {
		return null;
	}
	return $d->format('Y-m-d');
}

/**
 * Découpe [départ ; retour] en périodes lundi→vendredi / vendredi→lundi.
 *
 * @return array ['periodes' => [[debut, fin], ...], 'erreur' => null|string]
 */
function PeriodesDecouper($depart, $retour)
{
	$d = DateTime::createFromFormat('!Y-m-d', (string)$depart);
	$r = DateTime::createFromFormat('!Y-m-d', (string)$retour);
	if (!$d || !$r) {
		return ['periodes' => [], 'erreur' => "Dates de départ et de retour invalides."];
	}
	$jour = (int)$d->format('N'); // 1 = lundi … 7 = dimanche
	if ($jour !== 1 && $jour !== 5) {
		return ['periodes' => [], 'erreur' => "Le départ doit avoir lieu un lundi ou un vendredi (début d'une période)."];
	}
	if ($r <= $d) {
		return ['periodes' => [], 'erreur' => "Le retour doit être postérieur au départ."];
	}
	$periodes = [];
	$courant = clone $d;
	while ($courant < $r) {
		$suivant = clone $courant;
		$suivant->modify(((int)$courant->format('N') === 1) ? '+4 days' : '+3 days');
		if ($suivant > $r) {
			return ['periodes' => [], 'erreur' => "Le retour doit tomber en fin de période (un vendredi après un lundi, un lundi après un vendredi)."];
		}
		$periodes[] = [$courant->format('Y-m-d'), $suivant->format('Y-m-d')];
		if (count($periodes) > PERIODES_MAX) {
			return ['periodes' => [], 'erreur' => "Une réservation ne peut pas dépasser ".PERIODES_MAX." périodes."];
		}
		$courant = $suivant;
	}
	return ['periodes' => $periodes, 'erreur' => null];
}

/**
 * Libellé court d'une période : « lun. 05-01 → ven. 09-01 ».
 */
function PeriodeLibelle($periode)
{
	$jours = [1 => 'lun.', 2 => 'mar.', 3 => 'mer.', 4 => 'jeu.', 5 => 'ven.', 6 => 'sam.', 7 => 'dim.'];
	$a = new DateTime($periode[0]);
	$b = new DateTime($periode[1]);
	return $jours[(int)$a->format('N')].' '.$a->format('d-m-Y').' → '.$jours[(int)$b->format('N')].' '.$b->format('d-m-Y');
}

/**
 * Libellé compact (sans année) pour le formulaire : « lun. 05-01 → ven. 09-01 ».
 */
function PeriodeLibelleCourt($periode)
{
	$jours = [1 => 'lun.', 2 => 'mar.', 3 => 'mer.', 4 => 'jeu.', 5 => 'ven.', 6 => 'sam.', 7 => 'dim.'];
	$a = new DateTime($periode[0]);
	$b = new DateTime($periode[1]);
	return $jours[(int)$a->format('N')].' '.$a->format('d-m').' → '.$jours[(int)$b->format('N')].' '.$b->format('d-m');
}

/**
 * Quantité déjà réservée d'un article sur une période, par les réservations actives qui
 * la chevauchent (chevauchement strict : un retour le jour d'un départ ne gêne pas).
 */
function PeriodeQuantiteReservee($connexion, $idArticle, $debut, $fin, $idReservationExclue = 0)
{
	$sql = $connexion->prepare("SELECT COALESCE(SUM(t1.quantite_reservee),0) AS total FROM reservations_articles AS t1 INNER JOIN reservations AS t2 ON t2.id_reservation=t1.id_reservation WHERE t2.id_etat=1 AND t1.id_article=:id_article AND t2.id_reservation<>:exclue AND t2.date_depart<:fin AND t2.date_retour>:debut");
	if (!$sql->execute([":id_article" => $idArticle, ":exclue" => $idReservationExclue, ":fin" => $fin, ":debut" => $debut])) {
		return 0;
	}
	return (int)$sql->fetchColumn();
}

/**
 * Pour un article : stock disponible sur chaque période (hors la réservation exclue) et
 * plus petit stock sur l'ensemble des périodes.
 *
 * @return array ['min' => int, 'periode_limitante' => null|array, 'detail' => [[periode, reserve, disponible]]]
 */
function PeriodesDisponibiliteArticle($connexion, $idArticle, $quantiteTotale, $periodes, $idReservationExclue = 0)
{
	$min = null;
	$limitante = null;
	$detail = [];
	foreach ($periodes as $p) {
		$reserve = PeriodeQuantiteReservee($connexion, $idArticle, $p[0], $p[1], $idReservationExclue);
		$dispo = (int)$quantiteTotale - $reserve;
		$detail[] = ['periode' => $p, 'reserve' => $reserve, 'disponible' => $dispo];
		if ($min === null || $dispo < $min) {
			$min = $dispo;
			$limitante = $p;
		}
	}
	return ['min' => ($min === null ? (int)$quantiteTotale : $min), 'periode_limitante' => $limitante, 'detail' => $detail];
}

/**
 * Met à jour les disponibilités d'une liste d'articles du formulaire
 * (quantite_actuelle = disponible pour cette réservation sur la pire période,
 * quantite_apres = après la quantité réservée) selon les dates et les périodes données.
 * Sans effet si les dates ne forment pas des périodes valides.
 */
function ReservationDisponibilitesAppliquer($connexion, array &$listeArticles, $depart, $retour, $idReservationExclue = 0)
{
	$decoupe = PeriodesDecouper($depart, $retour);
	if ($decoupe['erreur'] !== null) {
		return false;
	}
	foreach ($listeArticles as &$article) {
		$total = (int)($article['quantite_totale'] ?? 0);
		if ($total <= 0) {
			$article['quantite_actuelle'] = 0;
		} else {
			$dispo = PeriodesDisponibiliteArticle($connexion, $article['id_article'], $total, $decoupe['periodes'], $idReservationExclue);
			$article['quantite_actuelle'] = $dispo['min'];
			$article['periode_limitante'] = (count($decoupe['periodes']) > 1 && $dispo['periode_limitante']) ? PeriodeLibelle($dispo['periode_limitante']) : '';
		}
		$article['quantite_apres'] = $article['quantite_actuelle'] - ($article['quantite_reservee'] ?? 0);
	}
	unset($article);
	return true;
}

/**
 * Liste les conflits de stock d'une réservation : pour chaque article demandé et chaque
 * période où (déjà réservé par d'autres + demandé) dépasse la quantité totale.
 *
 * @param array $quantites  [id_article => quantité demandée]
 * @param array $totaux     [id_article => quantité totale du dernier inventaire]
 * @param array $noms       [id_article => désignation]
 * @return array lignes ['article','periode','total','deja_reserve','demande','manque']
 */
function ReservationConflits($connexion, $depart, $retour, array $quantites, array $totaux, array $noms, $idReservationExclue = 0)
{
	$decoupe = PeriodesDecouper($depart, $retour);
	if ($decoupe['erreur'] !== null) {
		return [];
	}
	$conflits = [];
	foreach ($quantites as $idArticle => $demande) {
		if ($demande <= 0) {
			continue;
		}
		$total = (int)($totaux[$idArticle] ?? 0);
		foreach ($decoupe['periodes'] as $p) {
			$reserve = PeriodeQuantiteReservee($connexion, $idArticle, $p[0], $p[1], $idReservationExclue);
			if ($reserve + $demande > $total) {
				$conflits[] = [
					'article' => $noms[$idArticle] ?? ('article '.$idArticle),
					'periode' => PeriodeLibelle($p),
					'total' => $total,
					'deja_reserve' => $reserve,
					'demande' => (int)$demande,
					'manque' => $reserve + $demande - $total,
				];
			}
		}
	}
	return $conflits;
}

/**
 * Contrôle complet d'une réservation avant enregistrement : dates puis stock.
 *
 * @param array $ancien  null (création/copie) ou ['date_depart','date_retour'] enregistrés
 *                       (modification) : des dates inchangées ne sont pas re-contrôlées
 *                       et une réservation déjà passée n'est pas contrôlée en stock.
 * @return array ['erreurs' => [string], 'conflits' => [ligne]]
 */
function ReservationVerifier($connexion, $depart, $retour, array $quantites, array $totaux, array $noms, $idReservationExclue = 0, $ancien = null)
{
	$inchange = $ancien !== null && $ancien['date_depart'] === $depart && $ancien['date_retour'] === $retour;
	if (!$inchange) {
		$decoupe = PeriodesDecouper($depart, $retour);
		if ($decoupe['erreur'] !== null) {
			return ['erreurs' => [$decoupe['erreur']], 'conflits' => []];
		}
	}
	if ($inchange && $retour < date('Y-m-d')) {
		return ['erreurs' => [], 'conflits' => []];
	}
	$conflits = ReservationConflits($connexion, $depart, $retour, $quantites, $totaux, $noms, $idReservationExclue);
	$erreurs = [];
	if ($conflits) {
		$erreurs[] = "Stock insuffisant sur au moins une période : la réservation n'a pas été enregistrée.";
	}
	return ['erreurs' => $erreurs, 'conflits' => $conflits];
}
