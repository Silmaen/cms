<?php
//
// Logique métier : articles.
//

/**
 * Liste les articles visibles (id_etat <= $etatMax), triés puis paginés.
 *
 * SQL repris À L'IDENTIQUE du contrôleur `articles_liste.php`, y compris la
 * concaténation de $colonne / $sens : la sécurisation par liste blanche relève
 * du chantier ultérieur « sécurité SQL » (ce serait un changement de comportement).
 *
 * @return array liste de lignes (tableaux associatifs)
 */
function ArticlesLister($connexion, $etatMax, $colonne, $sens, $offset, $itemsParPage)
{
	$liste = array();
	$sql = "SELECT * FROM articles WHERE id_etat<=".$etatMax." ORDER BY ".$colonne." ".$sens." LIMIT ".$offset.", ".$itemsParPage;

	$resultat = $connexion->query($sql);
	if (!$resultat) {
		echo "LISTE : Pb d'accès à la table ITEMS";
		return $liste;
	}
	foreach ($resultat as $row) {
		array_push($liste, $row);
	}
	return $liste;
}

/**
 * Quantité totale d'un article dans un inventaire donné (table inventaires_articles).
 * SQL repris à l'identique du contrôleur.
 *
 * @return mixed  false si la requête échoue ; null si l'article n'est pas dans
 *                l'inventaire ; sinon la quantité totale (dernière ligne trouvée).
 */
function ArticleQuantiteTotale($connexion, $idInventaire, $idArticle)
{
	$sql = "SELECT t1.quantite_totale FROM inventaires_articles AS t1 LEFT JOIN inventaires AS t2 ON t2.id_inventaire=t1.id_inventaire WHERE t2.id_inventaire=".$idInventaire." AND t1.id_article=".$idArticle;
	$resultat = $connexion->query($sql);
	if (!$resultat) {
		echo "LISTE 2: Pb d'accès à la table ITEMS";
		return false;
	}
	$quantite = null;
	foreach ($resultat as $row) {
		$quantite = $row["quantite_totale"];
	}
	return $quantite;
}

/**
 * Quantité d'un article réservée à une date donnée (SUM sur reservations_articles).
 * SQL repris à l'identique du contrôleur.
 *
 * @return mixed  false si la requête échoue ; sinon la somme réservée (peut être null
 *                s'il n'y a aucune réservation sur la période).
 */
function ArticleQuantiteReservee($connexion, $idArticle, $date)
{
	$sql = $connexion->prepare("SELECT SUM(t1.quantite_reservee) as total_reserve FROM reservations_articles AS t1 LEFT JOIN reservations AS t2 ON t2.id_reservation=t1.id_reservation WHERE (t1.id_article=:id_article AND date_depart<'".$date."' AND t2.date_retour>'".$date."')");
	$ok = $sql->execute([":id_article" => $idArticle]);
	if (!$ok) {
		echo "STOCK : Pb d'accès à la table articles";
		return false;
	}
	$reserve = null;
	foreach ($sql->fetchAll() as $row) {
		$reserve = $row["total_reserve"];
	}
	return $reserve;
}

/**
 * Lit un article et ses informations jointes (auteur, état) pour l'affichage du
 * formulaire (cas « copier » et « modifier »). SQL repris à l'identique.
 *
 * @return mixed  false si la requête échoue ; null si l'article n'existe pas ;
 *                sinon la ligne (tableau associatif).
 */
function ArticleLire($connexion, $idArticle)
{
	$sql = $connexion->prepare("SELECT t1.id_article, t1.designation, t1.commentaire,  t1.date_creation, t1.date_modification, t1.ordre_article, t1.id_membre_auteur, t2.nom_utilisateur AS nom_membre_auteur, t2.prenom_utilisateur AS prenom_membre_auteur, t3.id_etat, t3.libelle_etat FROM articles AS t1 LEFT JOIN admin_utilisateurs AS t2 ON t2.id_utilisateur=t1.id_membre_auteur LEFT JOIN etats AS t3 ON t3.id_etat=t1.id_etat WHERE (t1.id_article= :id_article)");
	$ok = $sql->execute([":id_article" => $idArticle]);
	if (!$ok) {
		return false;
	}
	foreach ($sql->fetchAll() as $row) {
		return $row; // clé primaire → au plus une ligne
	}
	return null;
}

/**
 * Priorité saisie (« 1,3 » ou « 1.3 ») → nombre décimal pour la base ; 0 si non numérique.
 */
function ArticleOrdreVersBase($saisie)
{
	$t = str_replace(',', '.', trim((string)$saisie));
	return is_numeric($t) ? round((float)$t, 2) : 0;
}

/**
 * Priorité de la base → texte à virgule sans zéros inutiles (1.30 → « 1,3 », 2.00 → « 2 »).
 */
function ArticleOrdreAffiche($valeur)
{
	if ($valeur === null || $valeur === '') {
		return '';
	}
	return str_replace('.', ',', rtrim(rtrim(number_format((float)$valeur, 2, '.', ''), '0'), '.'));
}

/**
 * Insère un nouvel article (cas « ajouter-valider »). Fixe id_etat='1' et les dates
 * du jour. SQL et paramètres repris à l'identique du contrôleur.
 *
 * @return string|false l'identifiant inséré (lastInsertId) ou false si échec.
 */
function ArticleAjouter($connexion, $designation, $commentaire, $ordreArticle, $idMembreAuteur)
{
	$sql = $connexion->prepare("INSERT INTO articles (designation,commentaire, date_creation, date_modification, id_etat, ordre_article, id_membre_auteur) VALUES (:designation, :commentaire, :date_creation, :date_modification, :id_etat, :ordre_article, :id_membre_auteur)");
	$ok = $sql->execute([":designation" => $designation, ":commentaire" => $commentaire, ":date_creation" => date("Y-m-d"), ":date_modification" => date("Y-m-d"), ":id_etat" => '1', ":ordre_article" => ArticleOrdreVersBase($ordreArticle), ":id_membre_auteur" => $idMembreAuteur]);
	if (!$ok) {
		return false;
	}
	return $connexion->lastInsertId();
}

/**
 * Duplique un article (cas « copier-valider »). Comme le contrôleur d'origine,
 * n'écrit PAS id_etat (colonne omise → valeur par défaut de la table).
 *
 * @return string|false l'identifiant inséré (lastInsertId) ou false si échec.
 */
function ArticleCopier($connexion, $designation, $commentaire, $ordreArticle, $idMembreAuteur)
{
	$sql = $connexion->prepare("INSERT INTO articles (designation, commentaire, date_creation, date_modification, ordre_article, id_membre_auteur) VALUES (:designation, :commentaire, :date_creation, :date_modification, :ordre_article, :id_membre_auteur)");
	$ok = $sql->execute([":designation" => $designation, ":commentaire" => $commentaire, ":date_creation" => date("Y-m-d"), ":date_modification" => date("Y-m-d"), ":ordre_article" => ArticleOrdreVersBase($ordreArticle), ":id_membre_auteur" => $idMembreAuteur]);
	if (!$ok) {
		return false;
	}
	return $connexion->lastInsertId();
}

/**
 * Met à jour un article (cas « modifier-valider »). Ne touche pas à id_etat ni à
 * date_creation, comme le contrôleur d'origine. SQL repris à l'identique.
 *
 * @return bool résultat de l'exécution de la requête.
 */
function ArticleModifier($connexion, $idArticle, $designation, $commentaire, $ordreArticle, $idMembreAuteur)
{
	$sql = $connexion->prepare("UPDATE articles SET designation=:designation, commentaire=:commentaire, date_modification=:date_modification, ordre_article=:ordre_article, id_membre_auteur=:id_membre_auteur WHERE (id_article=:id_article)");
	return $sql->execute([":id_article" => $idArticle, ":designation" => $designation, ":commentaire" => $commentaire, ":date_modification" => date("Y-m-d"), ":ordre_article" => ArticleOrdreVersBase($ordreArticle), ":id_membre_auteur" => $idMembreAuteur]);
}

/////////////////////////////
// Remplacement d'articles //
/////////////////////////////
// Un article remplacé (ex. six « Barnum 5x5 n°1…6 » regroupés en un « Barnum 5x5 n°___ »
// de quantité 6) garde son identifiant et son historique ; articles.id_article_remplacant
// pointe vers l'article qui le remplace. La copie d'une réservation reporte ses quantités
// sur le remplaçant. Pas d'état dédié : l'article remplacé est archivé (2).

/**
 * Table des remplacements déclarés : id_article → id_article_remplacant.
 *
 * @return array<int,int>|false false si la requête échoue.
 */
function ArticlesRemplacementsLire($connexion)
{
	$resultat = $connexion->query("SELECT id_article, id_article_remplacant FROM articles WHERE id_article_remplacant IS NOT NULL AND id_article_remplacant<>0");
	if (!$resultat) {
		return false;
	}
	$remplacements = array();
	foreach ($resultat as $row) {
		$remplacements[(int)$row["id_article"]] = (int)$row["id_article_remplacant"];
	}
	return $remplacements;
}

/**
 * Article qui remplace finalement $idArticle, en suivant la chaîne (A→B→C donne C).
 * Renvoie $idArticle s'il n'est pas remplacé. Une boucle (donnée corrompue) arrête la
 * chaîne au dernier article avant de revenir sur ses pas.
 *
 * @param array<int,int> $remplacements  issu de ArticlesRemplacementsLire()
 * @return int
 */
function ArticleRemplacantFinal($remplacements, $idArticle)
{
	$courant = (int)$idArticle;
	$vus = array($courant => true);
	while (isset($remplacements[$courant]) && !isset($vus[$remplacements[$courant]])) {
		$courant = $remplacements[$courant];
		$vus[$courant] = true;
	}
	return $courant;
}

/**
 * Remplaçant déclaré d'un article (null si aucun).
 *
 * @return int|null|false false si la requête échoue.
 */
function ArticleRemplacantLire($connexion, $idArticle)
{
	$sql = $connexion->prepare("SELECT id_article_remplacant FROM articles WHERE id_article=:id_article");
	if (!$sql->execute([":id_article" => $idArticle])) {
		return false;
	}
	$valeur = $sql->fetchColumn();
	return ($valeur === false || $valeur === null || (int)$valeur === 0) ? null : (int)$valeur;
}

/**
 * Articles pouvant remplacer $idArticle : actifs, eux-mêmes non remplacés, autres que lui.
 * Exclure les articles déjà remplacés rend toute boucle impossible.
 *
 * @return array|false liste de ['id_article','designation'] triée par désignation.
 */
function ArticlesRemplacantsPossibles($connexion, $idArticle)
{
	$sql = $connexion->prepare("SELECT id_article, designation FROM articles WHERE id_etat=1 AND (id_article_remplacant IS NULL OR id_article_remplacant=0) AND id_article<>:id_article ORDER BY designation ASC");
	if (!$sql->execute([":id_article" => $idArticle])) {
		return false;
	}
	return $sql->fetchAll();
}

/**
 * Déclare (ou retire, si $idRemplacant est vide) le remplaçant d'un article. Un article
 * actif déclaré remplacé est archivé. Un remplaçant hors de ArticlesRemplacantsPossibles()
 * est refusé.
 *
 * @return bool false si refusé ou en cas d'échec.
 */
function ArticleRemplacantEnregistrer($connexion, $idArticle, $idRemplacant, $idMembreAuteur)
{
	$idRemplacant = (int)$idRemplacant;
	if ($idRemplacant === 0) {
		$sql = $connexion->prepare("UPDATE articles SET id_article_remplacant=NULL WHERE id_article=:id_article");
		return $sql->execute([":id_article" => $idArticle]);
	}

	if (ArticleRemplacantLire($connexion, $idArticle) === $idRemplacant) {
		return true; // inchangé (le remplaçant a pu être archivé depuis : on le garde)
	}
	$possibles = ArticlesRemplacantsPossibles($connexion, $idArticle);
	if ($possibles === false || !in_array($idRemplacant, array_map('intval', array_column($possibles, 'id_article')), true)) {
		return false;
	}
	$sql = $connexion->prepare("UPDATE articles SET id_article_remplacant=:remplacant, id_etat=IF(id_etat=1, 2, id_etat), date_modification=:date_modification, id_membre_auteur=:id_membre_auteur WHERE id_article=:id_article");
	return $sql->execute([":remplacant" => $idRemplacant, ":date_modification" => date("Y-m-d"), ":id_membre_auteur" => $idMembreAuteur, ":id_article" => $idArticle]);
}

