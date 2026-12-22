<?php

use PHPUnit\Framework\TestCase;

/** Jeton signé des liens de PDF envoyés par e-mail (GestionJetonLienPdf). */
final class JetonLienPdfTest extends TestCase
{
	public function testJetonStableEtLieAuPageEtALaDate(): void
	{
		$a = GestionJetonLienPdf('impressions_reservations_retour.php', '2026-12-21');
		$this->assertSame($a, GestionJetonLienPdf('impressions_reservations_retour.php', '2026-12-21'));
		$this->assertNotSame($a, GestionJetonLienPdf('impressions_reservations_retour.php', '2026-12-22'));
		$this->assertNotSame($a, GestionJetonLienPdf('impressions_automatique_reservations_jour.php', '2026-12-21'));
		$this->assertSame(64, strlen($a));
	}
}
