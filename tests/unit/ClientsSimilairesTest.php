<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../metier/clients.php';

/** Clé de comparaison utilisée pour détecter les doublons d'adhérents. */
final class ClientsSimilairesTest extends TestCase
{
	public function testCleIgnoreAccentsCasseEtPonctuation(): void
	{
		$this->assertSame('lotheoebruno', ClientCleComparaison("  Lothé-Œ Bruno "));
		$this->assertSame('lotheoebruno', ClientCleComparaison('LOTHEŒ bruno'));
	}

	public function testCleVide(): void
	{
		$this->assertSame('', ClientCleComparaison(null));
		$this->assertSame('', ClientCleComparaison(' - '));
	}
}
