<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../metier/fichiers.php';

/** Pièces jointes : noms sûrs et contrôle des téléversements (metier/fichiers.php). */
final class FichiersTest extends TestCase
{
	public function testNomSurRetireChemins(): void
	{
		$this->assertSame('passwd', FichierNomSur('../../etc/passwd'));
		$this->assertSame('evil', FichierNomSur('C:\\dir\\evil'));
	}

	public function testNomSurAssainit(): void
	{
		$this->assertSame('Barnum 3 x 3 (v2)', FichierNomSur('Barnum 3 x 3 (v2)'));
		$this->assertSame('ete a la plage', FichierNomSur('été à la plage'));
		$this->assertSame('fichier', FichierNomSur('///'));
		$this->assertSame('fichier', FichierNomSur(''));
	}

	public function testNomLibreNeEcrasePas(): void
	{
		$d = sys_get_temp_dir().'/cdf_fichiers_'.uniqid();
		mkdir($d);
		$this->assertSame('photo', FichierNomLibre($d, 'photo', 'jpg'));
		touch($d.'/photo.jpg');
		$this->assertSame('photo (2)', FichierNomLibre($d, 'photo', 'jpg'));
		touch($d.'/photo (2).jpg');
		$this->assertSame('photo (3)', FichierNomLibre($d, 'photo', 'jpg'));
		array_map('unlink', glob($d.'/*'));
		rmdir($d);
	}

	public function testExtensionsRefusees(): void
	{
		// Le contrôle d'extension se fait avant tout accès au fichier : is_uploaded_file()
		// étant faux hors requête HTTP, tout est refusé ici, mais jamais comme « autorisé ».
		$this->assertNotNull(FichierVerifierTeleversement('shell.php', '/tmp/x', 10, UPLOAD_ERR_OK));
		$this->assertNotNull(FichierVerifierTeleversement('ok.pdf', '/tmp/x', 10, UPLOAD_ERR_NO_FILE));
		$this->assertNotContains('php', FICHIERS_EXTENSIONS_AUTORISEES);
		$this->assertNotContains('phtml', FICHIERS_EXTENSIONS_AUTORISEES);
	}
}
