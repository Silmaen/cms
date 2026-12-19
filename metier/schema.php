<?php
//
// Mise à jour du schéma de la base « à chaud ».
//
// La base peut être restaurée depuis une sauvegarde d'une version antérieure : le
// code la remet alors à niveau tout seul, à la requête suivante, sans script manuel.
//
//   - la table `admin_schema` mémorise la version du schéma de la base ;
//   - chaque évolution est une migration numérotée (SchemaMigrations()) ;
//   - à chaque requête, les migrations de numéro > version de la base sont appliquées.
//
// Une base sans `admin_schema` (sauvegarde antérieure à ce mécanisme) est en version 0 :
// tout est rejoué. Chaque migration doit donc être REJOUABLE : vérifier l'état réel
// (CREATE TABLE IF NOT EXISTS, information_schema…) avant d'agir.
//
// Pour faire évoluer le schéma : AJOUTER une migration en fin de liste, ne jamais
// modifier une migration existante.
//

/**
 * Liste ordonnée des migrations : numéro → nom de la fonction à appeler.
 *
 * @return array<int,string>
 */
function SchemaMigrations()
{
	return array(
		1 => 'SchemaMigration1PreferencesUtilisateurs',
		2 => 'SchemaMigration2JetonMotDePasse',
		3 => 'SchemaMigration3MenuAdministration',
	);
}

/**
 * Version du schéma attendue par le code (numéro de la dernière migration).
 *
 * @return int
 */
function SchemaVersionCode()
{
	return max(array_keys(SchemaMigrations()));
}

/**
 * Version du schéma de la base (0 si la table `admin_schema` n'existe pas encore).
 *
 * @return int
 */
function SchemaVersionBase($connexion)
{
	// Table absente : false en mode silencieux (production), exception sinon (tests).
	try {
		$resultat = $connexion->query("SELECT version FROM admin_schema WHERE id_schema=1");
	} catch (PDOException $e) {
		$resultat = false;
	}
	if (!$resultat) {
		return 0;
	}
	$version = $resultat->fetchColumn();
	return ($version === false) ? 0 : intval($version);
}

/**
 * Enregistre la version du schéma de la base (crée `admin_schema` au besoin).
 *
 * @return bool
 */
function SchemaVersionEnregistrer($connexion, $version)
{
	$creation = $connexion->exec("CREATE TABLE IF NOT EXISTS admin_schema (
		id_schema mediumint NOT NULL,
		version mediumint NOT NULL,
		date_modification datetime DEFAULT NULL,
		PRIMARY KEY (id_schema)
	) ENGINE=MyISAM DEFAULT CHARSET=utf8");
	if ($creation === false) {
		return false;
	}
	$sql = $connexion->prepare("REPLACE INTO admin_schema (id_schema, version, date_modification) VALUES (1, :version, NOW())");
	return $sql->execute([":version" => $version]);
}

/**
 * Met la base à niveau : applique, dans l'ordre, les migrations qu'elle n'a pas encore.
 *
 * Coût en régime normal : une seule lecture de `admin_schema`. Un verrou MySQL évite
 * que deux requêtes simultanées migrent en même temps.
 *
 * @return bool false si une migration a échoué (la base reste à la dernière version réussie).
 */
function SchemaMettreAJour($connexion)
{
	$versionCode = SchemaVersionCode();
	if (SchemaVersionBase($connexion) >= $versionCode) {
		return true;
	}

	$connexion->query("SELECT GET_LOCK('cdf_schema', 10)");
	// Relue sous verrou : une autre requête a pu migrer entre-temps.
	$versionBase = SchemaVersionBase($connexion);
	$ok = true;
	foreach (SchemaMigrations() as $numero => $migration) {
		if ($numero <= $versionBase) {
			continue;
		}
		if (!$migration($connexion) || !SchemaVersionEnregistrer($connexion, $numero)) {
			echo "Schéma : échec de la migration ".$numero." (".$migration.")";
			$ok = false;
			break;
		}
	}
	$connexion->query("SELECT RELEASE_LOCK('cdf_schema')");
	return $ok;
}

/////////////////
// Migrations //
/////////////////

/**
 * 1 — Préférences utilisateur (clé/valeur), une ligne par utilisateur et par préférence.
 */
function SchemaMigration1PreferencesUtilisateurs($connexion)
{
	return $connexion->exec("CREATE TABLE IF NOT EXISTS admin_utilisateurs_preferences (
		id_utilisateur mediumint NOT NULL,
		cle varchar(50) NOT NULL,
		valeur varchar(200) DEFAULT NULL,
		date_modification datetime DEFAULT NULL,
		PRIMARY KEY (id_utilisateur, cle)
	) ENGINE=MyISAM DEFAULT CHARSET=utf8") !== false;
}

/**
 * 2 — Jeton de réinitialisation du mot de passe : empreinte du jeton et date d'émission
 * (sert à l'expiration du lien et à limiter le nombre de demandes).
 */
function SchemaMigration2JetonMotDePasse($connexion)
{
	$colonnes = array(
		'jeton_mdp' => "ALTER TABLE admin_utilisateurs ADD COLUMN jeton_mdp varchar(64) DEFAULT NULL",
		'date_jeton_mdp' => "ALTER TABLE admin_utilisateurs ADD COLUMN date_jeton_mdp datetime DEFAULT NULL",
	);
	foreach ($colonnes as $colonne => $ajout) {
		$sql = $connexion->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='admin_utilisateurs' AND COLUMN_NAME=:colonne");
		if (!$sql->execute([":colonne" => $colonne])) {
			return false;
		}
		if (intval($sql->fetchColumn()) === 0 && $connexion->exec($ajout) === false) {
			return false;
		}
	}
	return true;
}

/**
 * 3 — Onglet « Administration » (menu 6), réservé au groupe 1 : entrée de menu et droits.
 * Le filtrage par groupe est fait dans l'en-tête et dans la page elle-même.
 */
function SchemaMigration3MenuAdministration($connexion)
{
	$sql = $connexion->prepare("SELECT COUNT(*) FROM admin_menu WHERE id_admin_menu=6");
	if (!$sql->execute()) {
		return false;
	}
	if (intval($sql->fetchColumn()) === 0) {
		$ajout = $connexion->prepare("INSERT INTO admin_menu (id_admin_menu, titre_fr, titre_page_fr, url, niveau, id_parent, ordre, nom_table, id_table) VALUES (6, 'Administration', 'Administration', 'administration.php', 0, 0, 6, NULL, NULL)");
		if (!$ajout->execute()) {
			return false;
		}
	}
	foreach (array(1 => 1, 2 => 0, 3 => 0) as $groupe => $droit) {
		$sql = $connexion->prepare("SELECT COUNT(*) FROM admin_menus_groupes WHERE id_admin_menu=6 AND id_utilisateur_groupe=:groupe");
		if (!$sql->execute([":groupe" => $groupe])) {
			return false;
		}
		if (intval($sql->fetchColumn()) === 0) {
			$ajout = $connexion->prepare("INSERT INTO admin_menus_groupes (id_admin_menu, id_utilisateur_groupe, droit, id_membre_auteur) VALUES (6, :groupe, :droit, 1)");
			if (!$ajout->execute([":groupe" => $groupe, ":droit" => $droit])) {
				return false;
			}
		}
	}
	return true;
}
