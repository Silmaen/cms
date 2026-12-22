<?php

/**
 * Remplacement d'articles (metier/articles.php) et reprise des quantités à la copie
 * d'une réservation (ReservationQuantitesPourCopie, metier/reservations.php).
 */
final class ArticlesRemplacementTest extends DatabaseTestCase
{
	protected function setUp(): void
	{
		parent::setUp();
		$this->assertTrue(SchemaMigration6RemplacementEtEtatsNull($this->pdo));
		// Six barnums numérotés regroupés en un seul (id 20) ; 30 = autre article actif.
		$this->pdo->exec(
			"INSERT INTO articles (id_article, designation, id_etat, ordre_article) VALUES
				(11, 'Barnum n°1', 1, 0), (12, 'Barnum n°2', 1, 0), (13, 'Barnum n°3', 3, 0),
				(20, 'Barnum n°___', 1, 0), (30, 'Chaise', 1, 0)"
		);
	}

	private function article(int $id): array
	{
		return $this->pdo->query("SELECT id_etat, id_article_remplacant FROM articles WHERE id_article={$id}")->fetch(PDO::FETCH_ASSOC);
	}

	public function testRemplacantFinalSuitLaChaineEtSArreteSurUneBoucle(): void
	{
		$this->assertSame(5, ArticleRemplacantFinal([], 5));
		$this->assertSame(3, ArticleRemplacantFinal([1 => 2, 2 => 3], 1));
		$this->assertSame(2, ArticleRemplacantFinal([1 => 2, 2 => 1], 1)); // boucle corrompue
	}

	public function testDeclarerUnRemplacantArchiveLArticleActif(): void
	{
		$this->assertTrue(ArticleRemplacantEnregistrer($this->pdo, 11, 20, 7));
		$this->assertEquals(['id_etat' => 2, 'id_article_remplacant' => 20], $this->article(11));

		// Un article déjà supprimé garde son état.
		$this->assertTrue(ArticleRemplacantEnregistrer($this->pdo, 13, 20, 7));
		$this->assertEquals(3, $this->article(13)['id_etat']);
	}

	public function testRemplacantsPossiblesExcluentLuiMemeEtLesRemplaces(): void
	{
		ArticleRemplacantEnregistrer($this->pdo, 11, 20, 7);
		$ids = array_map('intval', array_column(ArticlesRemplacantsPossibles($this->pdo, 12), 'id_article'));
		$this->assertSame([20, 30], $ids); // ni 12 (lui-même), ni 11 (remplacé), ni 13 (supprimé)
	}

	public function testRemplacantHorsListeEstRefuse(): void
	{
		$this->assertFalse(ArticleRemplacantEnregistrer($this->pdo, 11, 11, 7)); // lui-même
		ArticleRemplacantEnregistrer($this->pdo, 11, 20, 7);
		$this->assertFalse(ArticleRemplacantEnregistrer($this->pdo, 20, 11, 7)); // boucle 20→11→20
		$this->assertNull($this->article(20)['id_article_remplacant']);
	}

	public function testRemplacantInchangeEstConserveMemeSIlNEstPlusProposable(): void
	{
		ArticleRemplacantEnregistrer($this->pdo, 11, 20, 7);
		$this->pdo->exec("UPDATE articles SET id_etat=2 WHERE id_article=20");
		$this->assertTrue(ArticleRemplacantEnregistrer($this->pdo, 11, 20, 7));
		$this->assertEquals(20, $this->article(11)['id_article_remplacant']);
	}

	public function testRetirerLeRemplacant(): void
	{
		ArticleRemplacantEnregistrer($this->pdo, 11, 20, 7);
		$this->assertTrue(ArticleRemplacantEnregistrer($this->pdo, 11, '0', 7));
		$this->assertNull(ArticleRemplacantLire($this->pdo, 11));
	}

	public function testCopieReporteEtAdditionneLesQuantitesSurLeRemplacant(): void
	{
		ArticleRemplacantEnregistrer($this->pdo, 11, 20, 7);
		ArticleRemplacantEnregistrer($this->pdo, 12, 20, 7);
		$this->pdo->exec("INSERT INTO reservations (id_reservation, date_depart, date_retour, id_etat) VALUES (1, '2025-06-01', '2025-06-04', 2)");
		$this->pdo->exec("INSERT INTO reservations_articles (id_reservation, id_article, quantite_reservee) VALUES (1, 11, 1), (1, 12, 1), (1, 30, 8), (1, 13, 0)");

		$this->assertSame([20 => 2, 30 => 8], ReservationQuantitesPourCopie($this->pdo, 1));
	}
}
