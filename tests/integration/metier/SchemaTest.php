<?php

/**
 * Mise à jour du schéma à chaud (metier/schema.php).
 *
 * La fixture représente une base antérieure aux migrations (version 0). PDO est mis en
 * mode d'erreur silencieux, comme en production : le mécanisme s'appuie sur l'échec
 * (false) d'une lecture de `admin_schema` absente.
 */
final class SchemaTest extends DatabaseTestCase
{
	protected function setUp(): void
	{
		parent::setUp();
		$this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);
	}

	private function tableExiste(string $table): bool
	{
		return $this->pdo->query("SHOW TABLES LIKE '{$table}'")->rowCount() === 1;
	}

	public function testBaseAncienneEstEnVersionZero(): void
	{
		$this->assertFalse($this->tableExiste('admin_schema'));
		$this->assertSame(0, SchemaVersionBase($this->pdo));
	}

	public function testMiseAJourAppliqueToutesLesMigrations(): void
	{
		$this->assertTrue(SchemaMettreAJour($this->pdo));
		$this->assertSame(SchemaVersionCode(), SchemaVersionBase($this->pdo));
		$this->assertTrue($this->tableExiste('admin_utilisateurs_preferences'));
		$this->assertSame(1, $this->pdo->query("SHOW COLUMNS FROM admin_utilisateurs LIKE 'jeton_mdp'")->rowCount());
		$this->assertSame(1, $this->pdo->query("SHOW COLUMNS FROM admin_utilisateurs LIKE 'date_jeton_mdp'")->rowCount());
	}

	public function testMiseAJourEstIdempotente(): void
	{
		$this->assertTrue(SchemaMettreAJour($this->pdo));
		$this->assertTrue(SchemaMettreAJour($this->pdo));
		$this->assertSame(1, $this->compter('admin_schema'));
		$this->assertSame(SchemaVersionCode(), SchemaVersionBase($this->pdo));
	}

	public function testMigrationsRejouablesSurBaseDejaMigree(): void
	{
		// Sauvegarde dans un état intermédiaire : tables présentes, version perdue.
		SchemaMettreAJour($this->pdo);
		$this->pdo->exec("INSERT INTO admin_utilisateurs_preferences (id_utilisateur, cle, valeur) VALUES (1, 'theme', 'sombre')");
		$this->pdo->exec("DROP TABLE admin_schema");

		$this->assertTrue(SchemaMettreAJour($this->pdo));
		$this->assertSame(SchemaVersionCode(), SchemaVersionBase($this->pdo));
		// Les données existantes sont conservées.
		$this->assertSame(1, $this->compter('admin_utilisateurs_preferences'));
	}

	public function testMigration6AjouteLaColonneEtRepareLesEtatsNull(): void
	{
		$this->pdo->exec("INSERT INTO articles (id_article, designation, id_etat, ordre_article) VALUES (1, 'A', NULL, 0), (2, 'B', 1, 0)");
		$this->pdo->exec("INSERT INTO reservations (id_reservation, id_etat) VALUES (10, NULL), (11, NULL), (12, 1)");
		$this->pdo->exec("INSERT INTO reservations_articles (id_reservation, id_article, quantite_reservee) VALUES (10, 2, 0), (11, 2, 3)");

		$this->assertTrue(SchemaMigration6RemplacementEtEtatsNull($this->pdo));
		$this->assertTrue(SchemaMigration6RemplacementEtEtatsNull($this->pdo)); // rejouable

		$this->assertSame(1, $this->pdo->query("SHOW COLUMNS FROM articles LIKE 'id_article_remplacant'")->rowCount());
		$etats = $this->pdo->query("SELECT id_article, id_etat FROM articles ORDER BY id_article")->fetchAll(PDO::FETCH_KEY_PAIR);
		$this->assertEquals([1 => 3, 2 => 1], $etats);
		$etats = $this->pdo->query("SELECT id_reservation, id_etat FROM reservations ORDER BY id_reservation")->fetchAll(PDO::FETCH_KEY_PAIR);
		$this->assertEquals([10 => 3, 11 => 2, 12 => 1], $etats); // vide → supprimée ; avec articles → archivée
	}
}
