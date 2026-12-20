<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../metier/periodes.php';

/**
 * Périodes de réservation (metier/periodes.php) : lundi→vendredi et vendredi→lundi,
 * une réservation couvre une ou plusieurs périodes consécutives.
 */
final class PeriodesTest extends TestCase
{
	public function testUnePeriodeLundiVendredi(): void
	{
		$r = PeriodesDecouper('2027-01-04', '2027-01-08');
		$this->assertNull($r['erreur']);
		$this->assertSame([['2027-01-04', '2027-01-08']], $r['periodes']);
	}

	public function testPlusieursPeriodesConsecutives(): void
	{
		$r = PeriodesDecouper('2027-01-08', '2027-01-18');
		$this->assertNull($r['erreur']);
		$this->assertSame([
			['2027-01-08', '2027-01-11'],
			['2027-01-11', '2027-01-15'],
			['2027-01-15', '2027-01-18'],
		], $r['periodes']);
	}

	/** @dataProvider casInvalides */
	public function testDatesInvalides(string $depart, string $retour): void
	{
		$this->assertNotNull(PeriodesDecouper($depart, $retour)['erreur']);
	}

	public static function casInvalides(): array
	{
		return [
			'départ un mardi'      => ['2027-01-05', '2027-01-08'],
			'retour hors période'  => ['2027-01-04', '2027-01-09'],
			'retour = départ'      => ['2027-01-04', '2027-01-04'],
			'retour avant départ'  => ['2027-01-08', '2027-01-04'],
			'trop de périodes'     => ['2027-01-04', '2027-06-01'],
			'date vide'            => ['', '2027-01-08'],
		];
	}

	public function testDateFormulaire(): void
	{
		$this->assertSame('2027-01-04', PeriodeDateIso('04-01-2027'));
		$this->assertNull(PeriodeDateIso('31-02-2027'));
		$this->assertNull(PeriodeDateIso(''));
	}

	public function testLibelle(): void
	{
		$this->assertSame('lun. 04-01-2027 → ven. 08-01-2027', PeriodeLibelle(['2027-01-04', '2027-01-08']));
	}
}
